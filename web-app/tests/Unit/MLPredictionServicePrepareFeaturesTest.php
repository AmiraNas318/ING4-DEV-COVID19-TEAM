<?php

namespace Tests\Unit;

use App\Services\MLPredictionService;
use Tests\TestCase;

class MLPredictionServicePrepareFeaturesTest extends TestCase
{
    public function test_prepare_features_maps_all_fields_and_casts_to_int(): void
    {
        $service = new MLPredictionService();

        $record = [
            'usmer' => 1,
            'medical_unit' => 2,
            'sex' => 2,
            'patient_type' => 2,
            'date_died' => '2020-01-01',
            'intubed' => 1,
            'pneumonia' => 1,
            'age' => 45,
            'pregnant' => 2,
            'diabetes' => 1,
            'copd' => 1,
            'asthma' => 2,
            'inmsupr' => 2,
            'hipertension' => 1,
            'other_disease' => 2,
            'cardiovascular' => 1,
            'obesity' => 1,
            'renal_chronic' => 2,
            'tobacco' => 1,
            'icu' => 2,
        ];

        $features = $service->prepareFeaturesFromRecord($record);

        $this->assertCount(20, $features);
        $this->assertSame(1, $features[0]); // usmer
        $this->assertSame(2, $features[1]); // medical_unit
        $this->assertSame(2, $features[2]); // sex
        $this->assertSame(2, $features[3]); // patient_type
        $this->assertSame(1, $features[4]); // date_died flag
        $this->assertSame(1, $features[5]); // intubed
        $this->assertSame(1, $features[6]); // pneumonia
        $this->assertSame(45, $features[7]); // age
        $this->assertSame(2, $features[8]); // pregnant
        $this->assertSame(1, $features[9]); // diabetes
        $this->assertSame(1, $features[10]); // copd
        $this->assertSame(2, $features[11]); // asthma
        $this->assertSame(2, $features[12]); // inmsupr
        $this->assertSame(1, $features[13]); // hipertension
        $this->assertSame(2, $features[14]); // other_disease
        $this->assertSame(1, $features[15]); // cardiovascular
        $this->assertSame(1, $features[16]); // obesity
        $this->assertSame(2, $features[17]); // renal_chronic
        $this->assertSame(1, $features[18]); // tobacco
        $this->assertSame(2, $features[19]); // icu
    }

    public function test_prepare_features_uses_defaults_when_values_missing(): void
    {
        $service = new MLPredictionService();

        $features = $service->prepareFeaturesFromRecord([]);

        $this->assertCount(20, $features);
        $this->assertSame(2, $features[0]); // default usmer
        $this->assertSame(1, $features[1]); // default medical_unit
        $this->assertSame(1, $features[2]); // default sex
        $this->assertSame(1, $features[3]); // default patient_type
        $this->assertSame(2, $features[4]); // default date_died flag (not dead)
        $this->assertSame(97, $features[5]); // default intubed
        $this->assertSame(2, $features[6]); // default pneumonia
        $this->assertSame(0, $features[7]); // default age
        $this->assertSame(97, $features[8]); // default pregnant
        $this->assertSame(2, $features[9]); // default diabetes
        $this->assertSame(2, $features[10]); // default copd
        $this->assertSame(2, $features[11]); // default asthma
        $this->assertSame(2, $features[12]); // default inmsupr
        $this->assertSame(2, $features[13]); // default hipertension
        $this->assertSame(2, $features[14]); // default other_disease
        $this->assertSame(2, $features[15]); // default cardiovascular
        $this->assertSame(2, $features[16]); // default obesity
        $this->assertSame(2, $features[17]); // default renal_chronic
        $this->assertSame(2, $features[18]); // default tobacco
        $this->assertSame(97, $features[19]); // default icu

        foreach ($features as $value) {
            $this->assertIsInt($value);
        }
    }
}
