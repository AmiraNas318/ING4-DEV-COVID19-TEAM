<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ImagePredictionService
{
    protected string $mlServiceUrl;

    public function __construct()
    {
        // Reuse same base URL as MLPredictionService (config('services.ml.url'))
        $this->mlServiceUrl = rtrim(config('services.ml.url', 'https://ml-service-775410532918.europe-west1.run.app'), '/');
    }

    public function analyzeImageUrl(string $imageUrl): array
    {
        try {
            $response = Http::timeout(30)
                ->asJson()
                ->post($this->mlServiceUrl . '/image/predict-url', [
                    'url' => $imageUrl,
                ]);

            if (! $response->successful()) {
                throw new \Exception('ML image service returned error: ' . $response->body());
            }

            $data = $response->json() ?? [];

            if (isset($data['error'])) {
                throw new \Exception($data['error']);
            }

            return [
                'success'      => true,
                'prediction'   => $data['prediction'] ?? null,
                'probability'  => $data['probability'] ?? null,
                'raw_response' => $data,
                'timestamp'    => now()->toIso8601String(),
            ];
        } catch (\Throwable $e) {
            Log::error('ML Image Prediction Error', [
                'message'   => $e->getMessage(),
                'image_url' => $imageUrl,
            ]);

            return [
                'success'   => false,
                'error'     => $e->getMessage(),
                'timestamp' => now()->toIso8601String(),
            ];
        }
    }
}
