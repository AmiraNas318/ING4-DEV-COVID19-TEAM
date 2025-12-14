<?php

namespace App\Services;

class CovidClassificationService
{
    // Simplified binary classification
    public const HAS_COVID = 1;
    public const NO_COVID = 2;

    /**
     * Classify COVID status based on medical record data
     * Simple binary classification: Has COVID or No COVID
     */
    public function classify(array $data): array
    {
        $reasons = [];
        $classification = self::NO_COVID; // Default to no COVID

        // Strong indicators for COVID positive
        if (isset($data['pneumonia']) && $data['pneumonia'] === 1) {
            $classification = self::HAS_COVID;
            $reasons[] = "✓ Pneumonia confirmed";
        }

        if (isset($data['icu']) && $data['icu'] === 1) {
            $classification = self::HAS_COVID;
            $reasons[] = "✓ ICU admission";
        }

        if (isset($data['intubed']) && $data['intubed'] === 1) {
            $classification = self::HAS_COVID;
            $reasons[] = "✓ Patient intubated";
        }

        if (isset($data['date_died']) && $data['date_died'] !== null && $data['date_died'] !== '9999-99-99') {
            $classification = self::HAS_COVID;
            $reasons[] = "✓ Patient deceased";
        }

        // Hospitalization suggests COVID
        if (isset($data['patient_type']) && $data['patient_type'] === 2) {
            if ($classification === self::NO_COVID) {
                $classification = self::HAS_COVID;
            }
            $reasons[] = "⚠ Patient hospitalized";
        }

        // Multiple comorbidities increase likelihood
        $comorbidityCount = 0;
        $comorbidities = ['diabetes', 'copd', 'asthma', 'inmsupr', 'hipertension', 
                         'cardiovascular', 'obesity', 'renal_chronic'];
        
        foreach ($comorbidities as $condition) {
            if (isset($data[$condition]) && $data[$condition] === 1) {
                $comorbidityCount++;
            }
        }

        if ($comorbidityCount >= 2 && $classification === self::NO_COVID) {
            $classification = self::HAS_COVID;
            $reasons[] = "⚠ Multiple comorbidities present ({$comorbidityCount})";
        }

        // Age risk factor (informational only)
        if (isset($data['age']) && $data['age'] >= 60) {
            $reasons[] = "ℹ Age ≥ 60 (high risk group)";
        }

        if (empty($reasons)) {
            $reasons[] = $classification === self::HAS_COVID 
                ? "✓ COVID-19 positive" 
                : "✓ No COVID-19 detected";
        }

        return [
            'classification' => $classification,
            'reasons' => $reasons,
            'is_covid_positive' => $classification === self::HAS_COVID,
            'confidence' => count($reasons) >= 2 ? 'high' : 'medium',
        ];
    }

    public function classifySimple(array $data): int
    {
        $result = $this->classify($data);
        return $result['classification'];
    }

    public static function getClassificationOptions(): array
    {
        return [
            self::HAS_COVID => 'Has COVID-19',
            self::NO_COVID => 'No COVID-19',
        ];
    }

    public static function getClassificationColor(int $classification): string
    {
        return match ($classification) {
            self::HAS_COVID => 'danger',
            self::NO_COVID => 'success',
            default => 'gray',
        };
    }

    public static function getClassificationIcon(int $classification): string
    {
        return match ($classification) {
            self::HAS_COVID => '🦠',
            self::NO_COVID => '✓',
            default => '?',
        };
    }

    public static function getClassificationLabel(int $classification): string
    {
        $options = self::getClassificationOptions();
        return $options[$classification] ?? 'Unknown';
    }

    /**
     * Map raw ML model prediction (0/1) to domain classification codes.
     * 0 => NO_COVID, 1 => HAS_COVID
     */
    public static function mapModelPrediction(int $prediction): int
    {
        return $prediction === 1 ? self::HAS_COVID : self::NO_COVID;
    }
}
