from django.apps import AppConfig


class DetectorConfig(AppConfig):
    default_auto_field = 'django.db.models.BigAutoField'
    name = 'detector'

    def ready(self) -> None:
        from .model_loader import preload_model_if_enabled
        preload_model_if_enabled()
