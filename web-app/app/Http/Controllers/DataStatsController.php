<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;

class DataStatsController extends Controller
{
    /**
     * Proxy for the ML /data-stats endpoint.
     *
     * Expected ML JSON:
     *  - success: bool
     *  - stats:  array (only when success = true)
     *  - error:  string (only when success = false)
     */
    public function __invoke(): JsonResponse
    {
        $baseUrl = rtrim(config('services.ml.base_url', 'http://ml-service:5000'), '/');
        $url = $baseUrl . '/data-stats';

        try {
            $response = Http::timeout(20)->get($url);

            $data = $response->json() ?? [];

            if (! $response->successful()) {
                // Prefer ML service error payload if available
                $errorMessage = $data['error'] ?? ('ML service error: HTTP ' . $response->status());

                return response()->json([
                    'success' => $data['success'] ?? false,
                    'error' => $errorMessage,
                ], 502);
            }

            // Normalize shape: always expose a `success` flag
            if (! array_key_exists('success', $data)) {
                $data = [
                    'success' => true,
                    'stats' => $data,
                ];
            }

            return response()->json($data, 200);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
