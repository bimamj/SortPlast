from django.urls import path

from . import views

urlpatterns = [
    path('health/', views.health, name='detector-health'),
    path('detect/', views.detect, name='detector-detect'),
]
