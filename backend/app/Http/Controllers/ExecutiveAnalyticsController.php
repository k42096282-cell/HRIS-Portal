<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Services\Analytics\ExecutiveDashboardService;
class ExecutiveAnalyticsController extends Controller {
    public function dashboard(ExecutiveDashboardService $service) {
        return response()->json($service->getMetrics());
    }
}