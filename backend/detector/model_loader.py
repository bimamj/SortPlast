import os
import pickle
import threading
from pathlib import Path
from typing import Any

from django.conf import settings

_LOCK = threading.Lock()
_BUNDLE_CACHE: dict[str, Any] | None = None


def get_model_bundle(force_reload: bool = False) -> dict[str, Any]:
    """Load and cache the pickled 2-stage plastic cascade SVM bundle once per process."""
    global _BUNDLE_CACHE
    if _BUNDLE_CACHE is not None and not force_reload:
        return _BUNDLE_CACHE

    with _LOCK:
        if _BUNDLE_CACHE is not None and not force_reload:
            return _BUNDLE_CACHE

        model_path = Path(settings.ML_MODEL_PATH)
        if not model_path.is_file():
            raise FileNotFoundError(f'Model bundle not found at {model_path}')

        with model_path.open('rb') as handle:
            bundle = pickle.load(handle)

        required_keys = {
            'detector_model',
            'resin_model',
            'label_encoder',
            'resin_classes',
            'roi_cfg',
            'best_operating_thresh',
            'stage2a_thresh',
            'nms_iou_threshold',
            'patch_size',
            'img_max_dim',
        }
        missing = required_keys - set(bundle.keys())
        if missing:
            raise ValueError(f'Model bundle is missing required keys: {sorted(missing)}')

        _BUNDLE_CACHE = bundle
        return _BUNDLE_CACHE


def preload_model_if_enabled() -> None:
    if os.environ.get('ML_SKIP_PRELOAD', '0') == '1':
        return
    get_model_bundle()
