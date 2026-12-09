from typing import Any

import cv2
import numpy as np
from skimage.feature import hog, local_binary_pattern


def resize_with_scale(img: np.ndarray, max_dim: int = 640) -> tuple[np.ndarray, float]:
    h, w = img.shape[:2]
    scale = min(max_dim / max(h, w), 1.0)
    if scale < 1.0:
        img = cv2.resize(img, (int(w * scale), int(h * scale)), interpolation=cv2.INTER_AREA)
    return img, scale


def preprocess_image(bgr_img: np.ndarray) -> tuple[np.ndarray, np.ndarray]:
    """Preserve inner digits and embossed edges via LAB-L, bilateral denoise, CLAHE, and Canny."""
    lab = cv2.cvtColor(bgr_img, cv2.COLOR_BGR2LAB)
    l_ch, _, _ = cv2.split(lab)

    smooth = cv2.bilateralFilter(l_ch, d=5, sigmaColor=35, sigmaSpace=35)
    clahe = cv2.createCLAHE(clipLimit=2.5, tileGridSize=(8, 8))
    enhanced_gray = clahe.apply(smooth)

    v = np.median(enhanced_gray)
    lo = int(max(15, 0.55 * v))
    hi = int(min(220, 1.35 * v))
    edges = cv2.Canny(enhanced_gray, lo, hi)
    return enhanced_gray, edges


def _l2_norm(vec: np.ndarray) -> np.ndarray:
    return vec / (np.linalg.norm(vec) + 1e-7)


def extract_features(
    patch_64x64: np.ndarray,
    patch_size: tuple[int, int] = (64, 64),
) -> np.ndarray:
    """Extract the 3,933-dim weighted multi-region HOG, Uniform LBP, and Sobel feature vector."""
    if patch_64x64.shape != patch_size:
        patch_64x64 = cv2.resize(patch_64x64, patch_size, interpolation=cv2.INTER_AREA)

    hog_full = hog(
        patch_64x64,
        orientations=9,
        pixels_per_cell=(8, 8),
        cells_per_block=(2, 2),
        block_norm='L2-Hys',
        feature_vector=True,
    )

    center = cv2.resize(patch_64x64[14:50, 14:50], (32, 32), interpolation=cv2.INTER_AREA)
    hog_center = hog(
        center,
        orientations=9,
        pixels_per_cell=(4, 4),
        cells_per_block=(2, 2),
        block_norm='L2-Hys',
        feature_vector=True,
    )

    bottom = cv2.resize(patch_64x64[40:64, 4:60], (48, 24), interpolation=cv2.INTER_AREA)
    hog_bottom = hog(
        bottom,
        orientations=9,
        pixels_per_cell=(8, 8),
        cells_per_block=(2, 2),
        block_norm='L2-Hys',
        feature_vector=True,
    )

    p_points, radius = 8, 1
    lbp = local_binary_pattern(patch_64x64, P=p_points, R=radius, method='uniform')
    n_bins = p_points + 2
    lbp_hists = []
    for r0 in (0, 32):
        for c0 in (0, 32):
            sub = lbp[r0:r0 + 32, c0:c0 + 32]
            h_sub, _ = np.histogram(sub.ravel(), bins=np.arange(0, n_bins + 1), range=(0, n_bins))
            h_sub = h_sub.astype(np.float32)
            lbp_hists.append(h_sub / (h_sub.sum() + 1e-7))
    lbp_feat = np.concatenate(lbp_hists)

    gx = cv2.Sobel(patch_64x64, cv2.CV_32F, 1, 0, ksize=3)
    gy = cv2.Sobel(patch_64x64, cv2.CV_32F, 0, 1, ksize=3)
    mag = np.hypot(gx, gy)
    inner_mag = mag[14:50, 14:50]
    edge_stats = np.array(
        [
            mag.mean(),
            mag.std(),
            inner_mag.mean(),
            inner_mag.std(),
            inner_mag.mean() / (mag.mean() + 1e-5),
        ],
        dtype=np.float32,
    )

    feat = np.concatenate(
        [
            1.0 * _l2_norm(hog_full.astype(np.float32)),
            1.3 * _l2_norm(hog_center.astype(np.float32)),
            0.8 * _l2_norm(hog_bottom.astype(np.float32)),
            0.5 * _l2_norm(lbp_feat.astype(np.float32)),
            0.3 * _l2_norm(edge_stats),
        ]
    )
    return feat.astype(np.float32)


def compute_iou(box_a: list[int], box_b: list[int]) -> float:
    x_a = max(box_a[0], box_b[0])
    y_a = max(box_a[1], box_b[1])
    x_b = min(box_a[2], box_b[2])
    y_b = min(box_a[3], box_b[3])
    inter = max(0, x_b - x_a) * max(0, y_b - y_a)
    area_a = max(0, box_a[2] - box_a[0]) * max(0, box_a[3] - box_a[1])
    area_b = max(0, box_b[2] - box_b[0]) * max(0, box_b[3] - box_b[1])
    return inter / float(area_a + area_b - inter + 1e-7)


def propose_rois(
    enhanced_gray: np.ndarray,
    edges: np.ndarray,
    roi_cfg: dict[str, Any],
) -> list[list[int]]:
    """Generate candidate regions using Canny/Sobel closing contours, MSER grouping, and integral sliding windows."""
    h, w = enhanced_gray.shape[:2]
    total_area = h * w
    min_side = min(h, w)

    cfg_min_ar, cfg_max_ar = roi_cfg['aspect_ratio_range']
    min_ar = min(float(cfg_min_ar), 0.70)
    max_ar = max(float(cfg_max_ar), 1.50)
    min_area = min(float(roi_cfg['min_area_ratio']), 0.025) * total_area
    max_area = float(roi_cfg['max_area_ratio']) * total_area

    # Preserve soft embossed reliefs where Canny misses weak plastic edges while flat backgrounds remain 0.
    gx = cv2.Sobel(enhanced_gray, cv2.CV_32F, 1, 0, ksize=3)
    gy = cv2.Sobel(enhanced_gray, cv2.CV_32F, 0, 1, ksize=3)
    mag = np.hypot(gx, gy)
    sobel_thr = max(18.0, float(np.percentile(mag, 82)))
    combined_edges = np.where((edges > 0) | (mag >= sobel_thr), 255, 0).astype(np.uint8)

    candidates: list[list[int]] = []

    for edge_map in (edges, combined_edges):
        for k_size in (5, 11, 19):
            kernel = cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (k_size, k_size))
            closed = cv2.morphologyEx(edge_map, cv2.MORPH_CLOSE, kernel)
            contours, _ = cv2.findContours(closed, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)
            for cnt in contours:
                x, y, bw, bh = cv2.boundingRect(cnt)
                area = bw * bh
                if area < min_area or area > max_area:
                    continue
                ar = bw / float(bh + 1e-7)
                if min_ar <= ar <= max_ar:
                    candidates.append([x, y, x + bw, y + bh])

    try:
        mser = cv2.MSER_create()
        mser.setMinArea(max(40, int(0.001 * total_area)))
        mser.setMaxArea(max(100, int(0.45 * total_area)))
        _, bboxes = mser.detectRegions(enhanced_gray)
        if bboxes is not None and len(bboxes) > 0:
            mser_mask = np.zeros((h, w), dtype=np.uint8)
            for x, y, bw, bh in bboxes:
                area = bw * bh
                ar = bw / float(bh + 1e-7)
                if min_area <= area <= max_area and min_ar <= ar <= max_ar:
                    candidates.append([int(x), int(y), int(x + bw), int(y + bh)])
                if area <= 0.15 * total_area:
                    cv2.rectangle(mser_mask, (x, y), (x + bw, y + bh), 255, -1)
            k_mser = cv2.getStructuringElement(cv2.MORPH_RECT, (11, 11))
            grouped = cv2.morphologyEx(mser_mask, cv2.MORPH_CLOSE, k_mser)
            contours, _ = cv2.findContours(grouped, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)
            for cnt in contours:
                x, y, bw, bh = cv2.boundingRect(cnt)
                area = bw * bh
                ar = bw / float(bh + 1e-7)
                if min_area <= area <= max_area and min_ar <= ar <= max_ar:
                    candidates.append([x, y, x + bw, y + bh])
    except Exception:
        pass

    edge_bin = (combined_edges > 0).astype(np.uint8)
    edge_ii = cv2.integral(edge_bin)

    scales = sorted(set(list(roi_cfg['sliding_scales']) + [0.24, 0.32]))
    sw_boxes: list[list[int]] = []
    sw_densities: list[float] = []
    for scale in scales:
        base_win = max(24, int(min_side * scale))
        ars = roi_cfg['sliding_ars'] if scale >= 0.25 else [1.0]
        for ar in ars:
            win_w = min(w, max(20, int(base_win * np.sqrt(ar))))
            win_h = min(h, max(20, int(base_win / np.sqrt(ar))))
            stride_frac = 0.16 if scale >= 0.25 else 0.20
            step_x = max(8, int(win_w * stride_frac))
            step_y = max(8, int(win_h * stride_frac))

            ys = list(range(0, max(1, h - win_h + 1), step_y))
            if ys[-1] != max(0, h - win_h):
                ys.append(max(0, h - win_h))
            xs = list(range(0, max(1, w - win_w + 1), step_x))
            if xs[-1] != max(0, w - win_w):
                xs.append(max(0, w - win_w))

            win_area = float(win_w * win_h)
            for y in ys:
                y2 = y + win_h
                for x in xs:
                    x2 = x + win_w
                    edge_sum = (
                        edge_ii[y2, x2] - edge_ii[y, x2] - edge_ii[y2, x] + edge_ii[y, x]
                    )
                    sw_boxes.append([x, y, x2, y2])
                    sw_densities.append(edge_sum / win_area)

    if sw_boxes:
        dens_arr = np.array(sw_densities, dtype=np.float32)
        min_dens = max(0.015, float(np.percentile(dens_arr, 35)))
        kept_idx = np.where(dens_arr >= min_dens)[0]
        if len(kept_idx) > 850:
            kept_idx = kept_idx[np.argsort(dens_arr[kept_idx])[::-1][:850]]
        for idx in kept_idx:
            candidates.append(sw_boxes[int(idx)])

    seen = set()
    unique_cands: list[list[int]] = []
    for b in candidates:
        key = (b[0] // 4, b[1] // 4, b[2] // 4, b[3] // 4)
        if key not in seen:
            seen.add(key)
            unique_cands.append(b)
    return unique_cands


def apply_nms(detections: list[dict[str, Any]], iou_threshold: float = 0.45) -> list[dict[str, Any]]:
    if not detections:
        return []
    ordered = sorted(detections, key=lambda d: d['score'], reverse=True)
    kept: list[dict[str, Any]] = []
    while ordered:
        best = ordered.pop(0)
        kept.append(best)
        ordered = [d for d in ordered if compute_iou(best['bbox'], d['bbox']) < iou_threshold]
    return kept


def fuse_boxes_wbf(dets: list[dict[str, Any]], iou_threshold: float = 0.45) -> list[dict[str, Any]]:
    """Average overlapping Stage 2A candidate boxes weighted by squared score."""
    if not dets:
        return []
    ordered = sorted(dets, key=lambda d: d['score'], reverse=True)
    fused: list[dict[str, Any]] = []
    while ordered:
        seed = ordered.pop(0)
        cluster = [seed]
        remaining = []
        for det in ordered:
            if compute_iou(seed['bbox'], det['bbox']) >= iou_threshold:
                cluster.append(det)
            else:
                remaining.append(det)
        ordered = remaining

        weights = np.array([c['score'] ** 2 for c in cluster], dtype=np.float32)
        boxes = np.array([c['bbox'] for c in cluster], dtype=np.float32)
        avg_box = (boxes * weights[:, None]).sum(axis=0) / (weights.sum() + 1e-7)
        fused.append(
            {
                'bbox': [int(round(v)) for v in avg_box],
                'score': float(seed['score']),
                'cluster_size': len(cluster),
            }
        )
    return fused


def run_detection(
    bgr_img: np.ndarray,
    bundle: dict[str, Any],
    conf_thresh: float | None = None,
    max_stage2b_cands: int = 25,
) -> dict[str, Any]:
    """Run the 2-stage cascade detector and rescale surviving boxes to original pixels."""
    orig_h, orig_w = bgr_img.shape[:2]
    patch_size = tuple(bundle['patch_size'])
    img_max_dim = int(bundle['img_max_dim'])
    stage2a_thresh = float(bundle['stage2a_thresh'])
    nms_iou = float(bundle['nms_iou_threshold'])
    final_thresh = float(bundle['best_operating_thresh'] if conf_thresh is None else conf_thresh)

    resized_bgr, scale = resize_with_scale(bgr_img, max_dim=img_max_dim)
    enhanced_gray, edges = preprocess_image(resized_bgr)
    h, w = enhanced_gray.shape[:2]
    rois = propose_rois(enhanced_gray, edges, bundle['roi_cfg'])

    feats = []
    valid_boxes = []
    for x1, y1, x2, y2 in rois:
        crop = enhanced_gray[y1:y2, x1:x2]
        if crop.size == 0:
            continue
        feats.append(extract_features(cv2.resize(crop, patch_size, interpolation=cv2.INTER_AREA), patch_size))
        valid_boxes.append([x1, y1, x2, y2])

    if not feats:
        return {
            'image_width': orig_w,
            'image_height': orig_h,
            'threshold_used': final_thresh,
            'detections': [],
        }

    feats_arr = np.array(feats, dtype=np.float32)
    sym_probs = bundle['detector_model'].predict_proba(feats_arr)[:, 1]
    keep_idx = np.where(sym_probs >= stage2a_thresh)[0]
    if len(keep_idx) == 0:
        return {
            'image_width': orig_w,
            'image_height': orig_h,
            'threshold_used': final_thresh,
            'detections': [],
        }

    cand_2a = [{'bbox': valid_boxes[i], 'score': float(sym_probs[i])} for i in keep_idx]
    cand_2a = fuse_boxes_wbf(cand_2a, iou_threshold=nms_iou)[:max_stage2b_cands]

    sel_feats = []
    kept_cands = []
    for cand in cand_2a:
        x1, y1, x2, y2 = cand['bbox']
        x1 = max(0, min(w - 1, x1))
        y1 = max(0, min(h - 1, y1))
        x2 = max(x1 + 1, min(w, x2))
        y2 = max(y1 + 1, min(h, y2))
        crop = enhanced_gray[y1:y2, x1:x2]
        if crop.size == 0:
            continue
        cand['bbox'] = [x1, y1, x2, y2]
        sel_feats.append(extract_features(cv2.resize(crop, patch_size, interpolation=cv2.INTER_AREA), patch_size))
        kept_cands.append(cand)

    if not sel_feats:
        return {
            'image_width': orig_w,
            'image_height': orig_h,
            'threshold_used': final_thresh,
            'detections': [],
        }

    res_probs_all = bundle['resin_model'].predict_proba(np.array(sel_feats, dtype=np.float32))
    pred_indices = np.argmax(res_probs_all, axis=1)
    pred_labels = bundle['label_encoder'].inverse_transform(pred_indices)

    raw_dets = []
    for cand, r_probs, r_idx, label in zip(kept_cands, res_probs_all, pred_indices, pred_labels):
        p_sym = cand['score']
        p_res = float(r_probs[r_idx])
        combined_score = float(np.sqrt(p_sym * p_res))
        if combined_score >= final_thresh:
            raw_dets.append(
                {
                    'bbox': cand['bbox'],
                    'label': str(label),
                    'score': combined_score,
                    'p_sym': p_sym,
                    'p_res': p_res,
                }
            )

    surviving = apply_nms(raw_dets, nms_iou)

    inv_scale = 1.0 / scale if scale > 0 else 1.0
    detections = []
    for det in surviving:
        rx1, ry1, rx2, ry2 = det['bbox']
        ox1 = max(0, min(orig_w - 1, int(round(rx1 * inv_scale))))
        oy1 = max(0, min(orig_h - 1, int(round(ry1 * inv_scale))))
        ox2 = max(ox1 + 1, min(orig_w, int(round(rx2 * inv_scale))))
        oy2 = max(oy1 + 1, min(orig_h, int(round(ry2 * inv_scale))))
        detections.append(
            {
                'label': det['label'],
                'confidence': round(float(det['score']), 4),
                'p_sym': round(float(det['p_sym']), 4),
                'p_res': round(float(det['p_res']), 4),
                'bbox': [ox1, oy1, ox2, oy2],
            }
        )

    return {
        'image_width': orig_w,
        'image_height': orig_h,
        'threshold_used': final_thresh,
        'detections': detections,
    }
