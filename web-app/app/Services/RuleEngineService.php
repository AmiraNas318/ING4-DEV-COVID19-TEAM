<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class RuleEngineService
{
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.ml.url', 'https://ml-service-775410532918.europe-west1.run.app'), '/');
    }

    public function evaluate(array $patientPayload): array
    {
        $payload = ['patient' => $patientPayload];

        $response = Http::timeout(5)->post("{$this->baseUrl}/rules/evaluate", $payload);

        if (! $response->successful()) {
            throw new \RuntimeException($response->json('error', 'Rule service error'));
        }

        return $response->json();
    }
}
