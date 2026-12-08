<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

class PlasticDetectorClient
{
    public function detect(string $absoluteFilePath, string $originalFilename): array
    {
        $baseUrl = rtrim((string) config('services.django_ml.url', 'http://127.0.0.1:8001'), '/');
        $timeout = max(1, (int) config('services.django_ml.timeout', 15));
        $stream = @fopen($absoluteFilePath, 'r');

        if ($stream === false) {
            return [
                'ok' => false,
                'status' => 500,
                'error' => 'Could not open the stored image file for analysis.',
            ];
        }

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->attach('image', $stream, $originalFilename)
                ->post("{$baseUrl}/api/v1/detect/");

            if (! $response->successful()) {
                $detail = $response->json('error') ?? 'The detection service returned an error.';
                return [
                    'ok' => false,
                    'status' => $response->status(),
                    'error' => $detail,
                ];
            }

            $payload = $response->json();
            if (! is_array($payload) || ! ($payload['success'] ?? false)) {
                return [
                    'ok' => false,
                    'status' => 502,
                    'error' => 'Unexpected response from the detection service.',
                ];
            }

            return [
                'ok' => true,
                'detections' => is_array($payload['detections'] ?? null) ? $payload['detections'] : [],
                'image_width' => $payload['image_width'] ?? null,
                'image_height' => $payload['image_height'] ?? null,
            ];
        } catch (ConnectionException) {
            return [
                'ok' => false,
                'status' => 503,
                'error' => 'Could not reach the Django ML API endpoint. Check that the backend service is running and try again.',
            ];
        } catch (Throwable) {
            return [
                'ok' => false,
                'status' => 503,
                'error' => 'Analysis failed before receiving a valid response from the ML service.',
            ];
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }
}
