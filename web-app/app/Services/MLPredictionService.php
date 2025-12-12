<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MLPredictionService
{
    protected string $mlServiceUrl;

    public function __construct()
    {
        $this->mlServiceUrl = config('services.ml.url', 'https://ml-service-775410532918.europe-west1.run.app');
    }

    /**
     * Predict COVID classification using ML model
     */
    public function predict(array $features): array
    {
        try {
            $response = Http::timeout(30)->post($this->mlServiceUrl . '/predict', [
                'features' => $features,
            ]);

            if (!$response->successful()) {
                throw new \Exception('ML service returned error: ' . $response->body());
            }

            $result = $response->json();

            return [
                'success' => true,
                'prediction' => $result['prediction'] ?? null,
                'probability' => $result['probability'] ?? null,
                'confidence' => max($result['probability']['class_0'] ?? 0, $result['probability']['class_1'] ?? 0),
                'raw_response' => $result,
                'timestamp' => now()->toIso8601String(),
            ];
        } catch (\Exception $e) {
            Log::error('ML Prediction Error', [
                'message' => $e->getMessage(),
                'features' => $features,
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'timestamp' => now()->toIso8601String(),
            ];
        }
    }

    /**
     * Convert medical record data to ML features
     */
    public function prepareFeaturesFromRecord(array $recordData): array
    {
        return [
            $recordData['usmer'] ?? 2,
            $recordData['medical_unit'] ?? 1,
            $recordData['sex'] ?? 1,
            $recordData['patient_type'] ?? 1,
            $recordData['intubed'] ?? 97,
            $recordData['pneumonia'] ?? 2,
            $recordData['age'] ?? 0,
            $recordData['pregnant'] ?? 97,
            $recordData['diabetes'] ?? 2,
            $recordData['copd'] ?? 2,
            $recordData['asthma'] ?? 2,
            $recordData['inmsupr'] ?? 2,
            $recordData['hipertension'] ?? 2,
            $recordData['other_disease'] ?? 2,
            $recordData['cardiovascular'] ?? 2,
            $recordData['obesity'] ?? 2,
            $recordData['renal_chronic'] ?? 2,
            $recordData['tobacco'] ?? 2,
            $recordData['icu'] ?? 97,
        ];
    }
}
