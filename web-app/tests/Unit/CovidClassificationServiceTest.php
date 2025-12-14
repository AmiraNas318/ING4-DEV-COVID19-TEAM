<?php

namespace Tests\Unit;

use App\Services\CovidClassificationService;
use PHPUnit\Framework\TestCase;

class CovidClassificationServiceTest extends TestCase
{
    public function test_classifies_covid_when_strong_indicators_present(): void
    {
        $service = new CovidClassificationService();

        $result = $service->classify([
            'pneumonia' => 1,
            'icu' => 1,
            'intubed' => 1,
            'patient_type' => 2,
            'date_died' => '2020-01-01',
        ]);

        $this->assertSame(CovidClassificationService::HAS_COVID, $result['classification']);
        $this->assertTrue($result['is_covid_positive']);
        $this->assertNotEmpty($result['reasons']);
        $this->assertSame('high', $result['confidence']);
    }

    public function test_defaults_to_no_covid_when_no_risk_factors(): void
    {
        $service = new CovidClassificationService();

        $result = $service->classify([
            'age' => 25,
            'pneumonia' => 2,
            'icu' => 2,
            'intubed' => 2,
            'patient_type' => 1,
        ]);

        $this->assertSame(CovidClassificationService::NO_COVID, $result['classification']);
        $this->assertFalse($result['is_covid_positive']);
        $this->assertNotEmpty($result['reasons']);
        $this->assertIsArray($result['reasons']);
    }

    public function test_multiple_comorbidities_flip_to_covid(): void
    {
        $service = new CovidClassificationService();

        $result = $service->classify([
            'diabetes' => 1,
            'copd' => 1,
            'asthma' => 1,
        ]);

        $this->assertSame(CovidClassificationService::HAS_COVID, $result['classification']);
        $this->assertTrue($result['is_covid_positive']);
    }

    public function test_classify_simple_returns_classification_int(): void
    {
        $service = new CovidClassificationService();

        $classification = $service->classifySimple([
            'pneumonia' => 1,
        ]);

        $this->assertIsInt($classification);
        $this->assertSame(CovidClassificationService::HAS_COVID, $classification);
    }

    public function test_helper_methods_return_expected_metadata(): void
    {
        $this->assertSame([
            CovidClassificationService::HAS_COVID => 'Has COVID-19',
            CovidClassificationService::NO_COVID => 'No COVID-19',
        ], CovidClassificationService::getClassificationOptions());

        $this->assertSame('danger', CovidClassificationService::getClassificationColor(CovidClassificationService::HAS_COVID));
        $this->assertSame('success', CovidClassificationService::getClassificationColor(CovidClassificationService::NO_COVID));

        $this->assertSame('🦠', CovidClassificationService::getClassificationIcon(CovidClassificationService::HAS_COVID));
        $this->assertSame('✓', CovidClassificationService::getClassificationIcon(CovidClassificationService::NO_COVID));

        $this->assertSame('Has COVID-19', CovidClassificationService::getClassificationLabel(CovidClassificationService::HAS_COVID));
        $this->assertSame('No COVID-19', CovidClassificationService::getClassificationLabel(CovidClassificationService::NO_COVID));
        $this->assertSame('Unknown', CovidClassificationService::getClassificationLabel(999));
    }
}
