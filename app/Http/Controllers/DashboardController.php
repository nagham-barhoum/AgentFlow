<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(DashboardService $service): Response
    {
        return Inertia::render('dashboard', [
            'summary' => $service->summary(CarbonImmutable::now('UTC')->startOfSecond()),
        ]);
    }
}
