import cv2
import numpy as np
from django.conf import settings
from rest_framework import status
from rest_framework.decorators import api_view
from rest_framework.response import Response

from .model_loader import get_model_bundle
from .pipeline import run_detection


@api_view(['GET'])
def health(request):
    try:
        bundle = get_model_bundle()
        n_features = int(getattr(bundle['detector_model'].named_steps['pca'], 'n_features_in_', 3933))
        return Response(
            {
                'status': 'ok',
                'model_loaded': True,
                'classes': list(bundle['resin_classes']),
                'best_operating_thresh': float(bundle['best_operating_thresh']),
                'active_threshold': float(settings.ML_CONF_THRESHOLD),
                'n_features': n_features,
            },
            status=status.HTTP_200_OK,
        )
    except Exception as exc:
        return Response(
            {'status': 'error', 'model_loaded': False, 'error': str(exc)},
            status=status.HTTP_503_SERVICE_UNAVAILABLE,
        )


@api_view(['POST'])
def detect(request):
    uploaded = request.FILES.get('image')
    if uploaded is None:
        return Response(
            {'success': False, 'error': 'Image file field "image" is required.'},
            status=status.HTTP_400_BAD_REQUEST,
        )

    if uploaded.size > settings.ML_MAX_IMAGE_BYTES:
        return Response(
            {'success': False, 'error': 'Image exceeds the 5 MB limit.'},
            status=status.HTTP_400_BAD_REQUEST,
        )

    raw_bytes = uploaded.read()
    arr = np.frombuffer(raw_bytes, dtype=np.uint8)
    bgr_img = cv2.imdecode(arr, cv2.IMREAD_COLOR)
    if bgr_img is None:
        return Response(
            {'success': False, 'error': 'Uploaded file is not a valid readable image.'},
            status=status.HTTP_400_BAD_REQUEST,
        )

    bundle = get_model_bundle()
    result = run_detection(bgr_img, bundle, conf_thresh=settings.ML_CONF_THRESHOLD)

    return Response(
        {
            'success': True,
            'image_width': result['image_width'],
            'image_height': result['image_height'],
            'threshold_used': result['threshold_used'],
            'detections': result['detections'],
        },
        status=status.HTTP_200_OK,
    )
