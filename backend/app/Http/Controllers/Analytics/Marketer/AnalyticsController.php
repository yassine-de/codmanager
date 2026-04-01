<?php

namespace App\Http\Controllers\Analytics\Marketer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\Analytics\MarketerAnalyticsService;

class AnalyticsController extends Controller
{
    public $marketerAnalyticsService;

    public function __construct(Request $request)
    {
        $this->marketerAnalyticsService = new MarketerAnalyticsService();        
    }

    public function __invoke(Request $request)
    {
        $total_leads = $this->marketerAnalyticsService->getTotalLeads($request->all());
        $total_spend = $this->marketerAnalyticsService->getTotalSpend($request->all());
        $cost_per_lead = $total_leads > 0 ? $total_spend / $total_leads : 0;
        $total_commission = $this->marketerAnalyticsService->getTotalCommission($request->all());

        return response()->json([
            'total_leads' => $total_leads,
            'total_spend' => $total_spend,
            'cost_per_lead' => $cost_per_lead,
            'total_commission' => $total_commission
        ]);
    }

    public function dailyLeads(Request $request)
    {
        $results = $this->marketerAnalyticsService->dailyLeads($request->all());
        return response()->json($results);
    }

    public function dailySpend(Request $request)
    {
        $results = $this->marketerAnalyticsService->dailySpend($request->all());
        return response()->json($results);
    }

    public function dailyCostPerLead(Request $request)
    {
        $results = $this->marketerAnalyticsService->dailyCostPerLead($request->all());
        return response()->json($results);
    }

    public function usersRanking(Request $request)
    {
        $results = $this->marketerAnalyticsService->usersRanking();
        return response()->json($results);
    }
}
