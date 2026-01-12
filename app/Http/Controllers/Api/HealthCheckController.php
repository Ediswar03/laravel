<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class HealthCheckController extends Controller
{
    /**
     * API Health Check
     * Endpoint: GET /api/health
     */
    public function check()
    {
        $status = [
            'status' => 'healthy',
            'timestamp' => now()->toIso8601String(),
            'services' => []
        ];

        // Check Database Connection
        try {
            DB::connection()->getPdo();
            $status['services']['database'] = [
                'status' => 'connected',
                'driver' => config('database.default')
            ];
        } catch (\Exception $e) {
            $status['status'] = 'unhealthy';
            $status['services']['database'] = [
                'status' => 'disconnected',
                'error' => $e->getMessage()
            ];
        }

        // Check API Version
        $status['services']['api'] = [
            'version' => '1.0.0',
            'name' => 'Basidut E-Commerce API'
        ];

        $httpCode = $status['status'] === 'healthy' ? 200 : 503;

        return response()->json($status, $httpCode);
    }
}
