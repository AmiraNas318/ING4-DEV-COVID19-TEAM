<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class RuleEngineService
{
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.ml.url', 'http://ml-service:5000'), '/');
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
