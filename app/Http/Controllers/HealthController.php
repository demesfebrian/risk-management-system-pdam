<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Health\HealthChecker;
use Illuminate\Http\JsonResponse;

// NFR-12: endpoint kesiapan untuk monitoring; /up bawaan Laravel hanya memeriksa bahwa aplikasi menyala.
class HealthController extends Controller
{
    public function __invoke(HealthChecker $checker): JsonResponse
    {
        $report = $checker->run();

        return response()->json($report->toArray(), $report->httpStatus(), ['Cache-Control' => 'no-store']);
    }
}
