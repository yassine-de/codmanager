<?php

namespace App\Http\Controllers\Dashboard;

use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Repositories\Eloquent\OrderRepository;
use App\Repositories\Eloquent\ProductRepository;

class AgentDashboardController extends Controller
{
    protected $orderRepository;
    protected $productRepository;

    public function __construct(OrderRepository $orderRepository, ProductRepository $productRepository)
    {
        $this->orderRepository = $orderRepository;
        $this->productRepository = $productRepository;
    }

    public function performance(Request $request)
    {

        $results = $this->orderRepository->getOrderStatusForAgent(auth()->user()->id);

        return response()->json([
            'data' => $results,
            'code' => 'SUCCESS',
        ]);
    }

    public function getDailyDroppedOrders(Request $request)
    {

        $data = cache()->remember('daily_dropped_orders_' . auth()->id(), 3600, function () {
            $start = now()->subDays(7)->startOfDay();
            $end = now()->endOfDay();

            $results = DB::table('history')
                ->join('orders', 'orders.id', '=', 'history.trackable_id')
                ->selectRaw('DATE(history.created_at) as date, COUNT(*) as count')
                ->whereBetween('history.created_at', [$start, $end])
                ->where('fields', 'LIKE', '%"old_value":"new"%')
                ->where('orders.agent_id', auth()->user()->id)
                ->groupBy('date')
                ->orderBy('date')
                ->pluck('count', 'date');

            return $this->generateDateRangeData($start, $end, $results);
        });

        return response()->json(['data' => $data, 'code' => 'SUCCESS']);
    }

    public function getDailyTreatedOrders(Request $request)
    {

        $data = cache()->remember('daily_treated_orders_' . auth()->id(), 3600, function () {
            $start = now()->subDays(7)->startOfDay();
            $end = now()->endOfDay();

            $results = DB::table('history')
                ->join('orders', 'orders.id', '=', 'history.trackable_id')
                ->selectRaw('DATE(history.created_at) as date, COUNT(*) as count')
                ->whereBetween('history.created_at', [$start, $end])
                ->where('fields', 'LIKE', '%field":"agent_status"%')
                ->where('orders.agent_id', auth()->user()->id)
                ->groupBy('date')
                ->orderBy('date')
                ->pluck('count', 'date');

            return $this->generateDateRangeData($start, $end, $results);
        });

        return response()->json(['data' => $data, 'code' => 'SUCCESS']);
    }

    public function getDailyConfirmedOrders(Request $request)
    {

        $data = cache()->remember('daily_confirmed_orders_' . auth()->id(), 3600, function () {
            $start = now()->subDays(7)->startOfDay();
            $end = now()->endOfDay();

            $results = DB::table('history')
                ->join('orders', 'orders.id', '=', 'history.trackable_id')
                ->selectRaw('DATE(history.created_at) as date, COUNT(*) as count')
                ->whereBetween('history.created_at', [$start, $end])
                ->where('fields', 'LIKE', '%field":"agent_status","new_value":"confirmed"%')
                ->where('orders.agent_id', auth()->user()->id)
                ->groupBy('date')
                ->orderBy('date')
                ->pluck('count', 'date');

            return $this->generateDateRangeData($start, $end, $results);
        });

        return response()->json(['data' => $data, 'code' => 'SUCCESS']);
    }

    public function getDailyDeliveredOrders(Request $request)
    {

        $results = [];

        return response()->json([
            'data' => $results,
            'code' => 'SUCCESS',
        ]);
    }

    public function topProductConfirmation(Request $request)
    {
        // Use the common topProducts method with agent filter
        $params = array_merge($request->all(), [
            'agent_id' => auth()->id(),
            'per_page' => 10,
            'page' => 1
        ]);
        
        $results = $this->productRepository->topProducts($params);

        return response()->json([
            'data' => $results,
            'code' => 'SUCCESS',
        ]);
    }

    protected function generateDateRangeData($start, $end, $results)
    {
        $period = CarbonPeriod::create($start, '1 day', $end);

        return collect($period)->map(function ($date) use ($results) {
            $dateStr = $date->format('Y-m-d');
            return [
                'date' => $dateStr,
                'count' => $results->get($dateStr, 0)
            ];
        })->values();
    }
}
