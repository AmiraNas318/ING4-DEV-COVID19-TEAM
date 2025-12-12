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
        $dateDiedFlag = 2;
        if (!empty($recordData['date_died']) && $recordData['date_died'] !== '9999-99-99') {
            $dateDiedFlag = 1;
        }

        $features = [
            $recordData['usmer'] ?? 2,               // USMER
            $recordData['medical_unit'] ?? 1,        // MEDICAL_UNIT
            $recordData['sex'] ?? 1,                 // SEX
            $recordData['patient_type'] ?? 1,        // PATIENT_TYPE
            $dateDiedFlag,                           // DATE_DIED (flag)
            $recordData['intubed'] ?? 97,            // INTUBED
            $recordData['pneumonia'] ?? 2,           // PNEUMONIA
            $recordData['age'] ?? 0,                 // AGE
            $recordData['pregnant'] ?? 97,           // PREGNANT
            $recordData['diabetes'] ?? 2,            // DIABETES
            $recordData['copd'] ?? 2,                // COPD
            $recordData['asthma'] ?? 2,              // ASTHMA
            $recordData['inmsupr'] ?? 2,             // INMSUPR
            $recordData['hipertension'] ?? 2,        // HIPERTENSION
            $recordData['other_disease'] ?? 2,       // OTHER_DISEASE
            $recordData['cardiovascular'] ?? 2,      // CARDIOVASCULAR
            $recordData['obesity'] ?? 2,             // OBESITY
            $recordData['renal_chronic'] ?? 2,       // RENAL_CHRONIC
            $recordData['tobacco'] ?? 2,             // TOBACCO
            $recordData['icu'] ?? 97,                // ICU
        ];

        return array_map('intval', $features);
    }
}
