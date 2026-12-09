import io

import cv2
import numpy as np
from django.core.files.uploadedfile import SimpleUploadedFile
from django.test import TestCase
from rest_framework.test import APIClient

from .model_loader import get_model_bundle
from .pipeline import apply_nms, compute_iou, extract_features, fuse_boxes_wbf, preprocess_image, propose_rois, run_detection


class CascadeModelTests(TestCase):
    def test_bundle_loads_and_matches_3933_feature_dimensions(self):
        bundle = get_model_bundle()
        dummy_patch = np.zeros((64, 64), dtype=np.uint8)
        feat = extract_features(dummy_patch, tuple(bundle['patch_size']))

        self.assertEqual(feat.shape, (3933,))
        self.assertEqual(bundle['detector_model'].named_steps['pca'].n_features_in_, 3933)
        self.assertEqual(bundle['resin_model'].named_steps['pca'].n_features_in_, 3933)
        self.assertEqual(
            list(bundle['resin_classes']),
            ['HDPE', 'LDPE', 'OTHER', 'PET', 'PP', 'PS', 'PVC'],
        )
        self.assertAlmostEqual(float(bundle['best_operating_thresh']), 0.78, places=2)

    def test_wbf_and_nms_merge_overlapping_boxes(self):
        boxes = [
            {'bbox': [10, 10, 100, 100], 'score': 0.9, 'label': 'PET'},
            {'bbox': [14, 12, 102, 102], 'score': 0.7, 'label': 'PET'},
            {'bbox': [250, 250, 350, 350], 'score': 0.8, 'label': 'PP'},
        ]
        fused = fuse_boxes_wbf(boxes, iou_threshold=0.45)
        self.assertEqual(len(fused), 2)

        kept = apply_nms(boxes, iou_threshold=0.45)
        self.assertEqual(len(kept), 2)
        self.assertEqual(kept[0]['score'], 0.9)

    def test_health_and_detect_endpoints(self):
        client = APIClient()

        health_resp = client.get('/api/v1/health/')
        self.assertEqual(health_resp.status_code, 200)
        self.assertTrue(health_resp.data['model_loaded'])
        self.assertEqual(health_resp.data['n_features'], 3933)
        self.assertAlmostEqual(health_resp.data['active_threshold'], 0.78, places=2)

        missing_resp = client.post('/api/v1/detect/', {}, format='multipart')
        self.assertEqual(missing_resp.status_code, 400)
        self.assertFalse(missing_resp.data['success'])

        bad_file = SimpleUploadedFile('not_image.txt', b'not-an-image', content_type='text/plain')
        invalid_resp = client.post('/api/v1/detect/', {'image': bad_file}, format='multipart')
        self.assertEqual(invalid_resp.status_code, 400)

        canvas = np.full((720, 960, 3), 235, dtype=np.uint8)
        ok, encoded = cv2.imencode('.png', canvas)
        self.assertTrue(ok)
        valid_file = SimpleUploadedFile(
            'blank.png',
            io.BytesIO(encoded.tobytes()).read(),
            content_type='image/png',
        )
        detect_resp = client.post('/api/v1/detect/', {'image': valid_file}, format='multipart')
        self.assertEqual(detect_resp.status_code, 200)
        self.assertTrue(detect_resp.data['success'])
        self.assertEqual(detect_resp.data['image_width'], 960)
        self.assertEqual(detect_resp.data['image_height'], 720)
        self.assertIsInstance(detect_resp.data['detections'], list)
        self.assertEqual(detect_resp.data['detections'], [])

    def test_rescaling_back_to_original_resolution(self):
        bundle = get_model_bundle()
        large_img = np.full((1280, 960, 3), 240, dtype=np.uint8)
        res = run_detection(large_img, bundle, conf_thresh=0.78)
        self.assertEqual(res['image_width'], 960)
        self.assertEqual(res['image_height'], 1280)

    def test_low_contrast_embossed_region_generates_proposals(self):
        bundle = get_model_bundle()

        # Uniform canvas produces zero ROI candidates.
        flat_bgr = np.full((640, 480, 3), 130, dtype=np.uint8)
        flat_gray, flat_edges = preprocess_image(flat_bgr)
        self.assertEqual(propose_rois(flat_gray, flat_edges, bundle['roi_cfg']), [])

        # Subtle embossed triangle (~28% frame width) is still proposed.
        embossed_bgr = np.full((640, 480, 3), 130, dtype=np.uint8)
        tri = np.array([[240, 225], [175, 345], [305, 345]], dtype=np.int32)
        cv2.polylines(embossed_bgr, [tri], isClosed=True, color=(148, 148, 148), thickness=6)
        cv2.putText(embossed_bgr, '5', (224, 322), cv2.FONT_HERSHEY_SIMPLEX, 1.4, (148, 148, 148), 4)

        emb_gray, emb_edges = preprocess_image(embossed_bgr)
        rois = propose_rois(emb_gray, emb_edges, bundle['roi_cfg'])
        gt_box = [170, 220, 310, 355]
        self.assertTrue(any(compute_iou(roi, gt_box) >= 0.35 for roi in rois))
