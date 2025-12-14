<?php

namespace Tests\Unit;

use App\Services\ImagePredictionService;
use App\Services\MLPredictionService;
use App\Services\RuleEngineService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class MLHttpServicesTest extends TestCase
{
    public function test_ml_prediction_service_success_response(): void
    {
        Http::fake([
            '*/predict' => Http::response([
                'prediction' => 1,
                'probability' => [
                    'class_0' => 0.1,
                    'class_1' => 0.9,
                ],
            ], 200),
        ]);

        $service = new MLPredictionService();
        $result = $service->predict([1, 2, 3]);

        $this->assertTrue($result['success']);
        $this->assertSame(1, $result['prediction']);
        $this->assertSame(0.9, $result['confidence']);
        $this->assertArrayHasKey('timestamp', $result);
    }

    public function test_ml_prediction_service_error_is_logged_and_returns_failure(): void
    {
        Http::fake([
            '*/predict' => Http::response('Internal error', 500),
        ]);

        Log::shouldReceive('error')->once();

        $service = new MLPredictionService();
        $result = $service->predict([1, 2, 3]);

        $this->assertFalse($result['success']);
        $this->assertArrayHasKey('error', $result);
        $this->assertArrayHasKey('timestamp', $result);
    }

    public function test_image_prediction_service_success(): void
    {
        Http::fake([
            '*/image/predict-url' => Http::response([
                'prediction' => 0,
                'probability' => 0.8,
            ], 200),
        ]);

        $service = new ImagePredictionService();
        $result = $service->analyzeImageUrl('https://example.com/image.png');

        $this->assertTrue($result['success']);
        $this->assertSame(0, $result['prediction']);
        $this->assertSame(0.8, $result['probability']);
        $this->assertArrayHasKey('timestamp', $result);
    }

    public function test_image_prediction_service_handles_error_response(): void
    {
        Http::fake([
            '*/image/predict-url' => Http::response([
                'error' => 'Bad image'], 400),
        ]);

        $service = new ImagePredictionService();
        $result = $service->analyzeImageUrl('https://example.com/bad-image.png');

        $this->assertFalse($result['success']);
        $this->assertArrayHasKey('error', $result);
        $this->assertArrayHasKey('timestamp', $result);
    }

    public function test_rule_engine_service_success(): void
    {
        Http::fake([
            '*/rules/evaluate' => Http::response([
                'rule_id' => 'VERY_ELDERLY',
                'decision' => 'AUTO_CLASSIFY',
            ], 200),
        ]);

        $service = new RuleEngineService();
        $result = $service->evaluate(['age' => 80]);

        $this->assertSame('VERY_ELDERLY', $result['rule_id']);
        $this->assertSame('AUTO_CLASSIFY', $result['decision']);
    }

    public function test_rule_engine_service_throws_on_error_response(): void
    {
        Http::fake([
            '*/rules/evaluate' => Http::response([
                'error' => 'Something went wrong'], 500),
        ]);

        $service = new RuleEngineService();

        $this->expectException(\RuntimeException::class);
        $service->evaluate(['age' => 50]);
    }
}
