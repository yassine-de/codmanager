<?php

namespace App\Http\Controllers\Dashboard;

use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Repositories\Eloquent\OrderRepository;
use App\Repositories\Eloquent\ProductRepository;

class FollowupDashboardController extends Controller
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
        $params = $request->all();
        $reconfirmedAt = data_get($params, 'reconfirmed_at', ['from' => null, 'to' => null]);

        // Get followup performance data similar to agent performance
        $results = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', 'oi.order_id')
            ->where('o.followup_id', auth()->user()->id)
            ->whereNull('oi.deleted_at')
            ->whereNull('o.deleted_at')
            ->when($reconfirmedAt['from'], function ($query) use ($reconfirmedAt) {
                return $query->where('o.reconfirmed_at', '>=', $reconfirmedAt['from']);
            })
            ->when($reconfirmedAt['to'], function ($query) use ($reconfirmedAt) {
                return $query->where('o.reconfirmed_at', '<=', $reconfirmedAt['to']);
            })
            ->select(
                'o.followup_status',
                'o.delivery_status',
                DB::raw('SUM(oi.price) as total'),
                DB::raw('COUNT(DISTINCT o.id) as total_orders'),
            )
            ->groupBy('o.followup_status', 'o.delivery_status')
            ->get();

        return response()->json([
            'data' => $results,
            'code' => 'SUCCESS',
        ]);
    }

    public function getDailyTreatedFollowups(Request $request)
    {
        $data = cache()->remember('daily_treated_followups_' . auth()->id(), 3600, function () {
            $start = now()->subDays(7)->startOfDay();
            $end = now()->endOfDay();

            $results = DB::table('history')
                ->join('orders', 'orders.id', '=', 'history.trackable_id')
                ->selectRaw('DATE(history.created_at) as date, COUNT(*) as count')
                ->whereBetween('history.created_at', [$start, $end])
                ->where('fields', 'LIKE', '%field":"followup_status"%')
                ->where('orders.followup_id', auth()->user()->id)
                ->groupBy('date')
                ->orderBy('date')
                ->pluck('count', 'date');

            return $this->generateDateRangeData($start, $end, $results);
        });

        return response()->json(['data' => $data, 'code' => 'SUCCESS']);
    }

    public function getDailyReconfirmedFollowups(Request $request)
    {
        $data = cache()->remember('daily_reconfirmed_followups_' . auth()->id(), 3600, function () {
            $start = now()->subDays(7)->startOfDay();
            $end = now()->endOfDay();

            $results = DB::table('history')
                ->join('orders', 'orders.id', '=', 'history.trackable_id')
                ->selectRaw('DATE(history.created_at) as date, COUNT(*) as count')
                ->whereBetween('history.created_at', [$start, $end])
                ->where('fields', 'LIKE', '%field":"followup_status","new_value":"reconfirmed"%')
                ->where('orders.followup_id', auth()->user()->id)
                ->groupBy('date')
                ->orderBy('date')
                ->pluck('count', 'date');

            return $this->generateDateRangeData($start, $end, $results);
        });

        return response()->json(['data' => $data, 'code' => 'SUCCESS']);
    }

    public function getDailyFollowupCalls(Request $request)
    {
        $data = cache()->remember('daily_followup_calls_' . auth()->id(), 3600, function () {
            $start = now()->subDays(7)->startOfDay();
            $end = now()->endOfDay();

            $results = DB::table('history')
                ->join('orders', 'orders.id', '=', 'history.trackable_id')
                ->selectRaw('DATE(history.created_at) as date, COUNT(*) as count')
                ->whereBetween('history.created_at', [$start, $end])
                ->where('fields', 'LIKE', '%field":"followup_calls"%')
                ->where('orders.followup_id', auth()->user()->id)
                ->groupBy('date')
                ->orderBy('date')
                ->pluck('count', 'date');

            return $this->generateDateRangeData($start, $end, $results);
        });

        return response()->json(['data' => $data, 'code' => 'SUCCESS']);
    }

    public function getDailyAssignedFollowups(Request $request)
    {
        $data = cache()->remember('daily_assigned_followups_' . auth()->id(), 3600, function () {
            $start = now()->subDays(7)->startOfDay();
            $end = now()->endOfDay();

            $results = DB::table('history')
                ->join('orders', 'orders.id', '=', 'history.trackable_id')
                ->selectRaw('DATE(history.created_at) as date, COUNT(*) as count')
                ->whereBetween('history.created_at', [$start, $end])
                ->where('fields', 'LIKE', '%field":"followup_id"%')
                ->where('orders.followup_id', auth()->user()->id)
                ->groupBy('date')
                ->orderBy('date')
                ->pluck('count', 'date');

            return $this->generateDateRangeData($start, $end, $results);
        });

        return response()->json(['data' => $data, 'code' => 'SUCCESS']);
    }

    public function topProductReconfirmation(Request $request)
    {
        // Get followup_id from request (for managers) or default to current user (for followup users)
        $followupIds = $request->input('followup_id', []);
        
        // If no followup_id specified and user is a regular followup (not followup-manager), restrict to their own data
        if (empty($followupIds) && auth()->user()->hasRole('followup') && !auth()->user()->hasRole('followup-manager')) {
            $followupIds = [auth()->id()];
        }
        
        // Use the dedicated reconfirmation rate method for followup analytics
        $params = array_merge($request->all(), [
            'followup_id' => $followupIds,
            'per_page' => $request->input('per_page', 10),
            'page' => $request->input('page', 1)
        ]);
        
        $results = $this->productRepository->topProductsReconfirmationRate($params);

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

    public function reconfirmations(Request $request) {
        $params = $request->all();

        $followupId = $request->input('followup_id', auth()->id());
        $reconfirmedAt = data_get($params, 'reconfirmed_at', ['from' => null, 'to' => null]);
        $reconfirmations = DB::table('orders')
            ->select('followup_status as reconfirmation', DB::raw('COUNT(*) as reconfirmation_count'))
            ->where('followup_id', $followupId)
            ->when($reconfirmedAt['from'], function ($query) use ($reconfirmedAt) {
                return $query->where('reconfirmed_at', '>=', $reconfirmedAt['from']);
            })
            ->when($reconfirmedAt['to'], function ($query) use ($reconfirmedAt) {
                return $query->where('reconfirmed_at', '<=', $reconfirmedAt['to']);
            })
            ->groupBy('reconfirmation')
            ->get();

        return response()->json([
            'data' => $reconfirmations,
            'code' => 'SUCCESS',
        ]);
    }

    public function delivery(Request $request) {
        $params = $request->all();
        $followupId = $request->input('followup_id', auth()->id());
        $reconfirmedAt = data_get($params, 'reconfirmed_at', ['from' => null, 'to' => null]);

        $delivery = DB::table('orders')

            ->select('delivery_status', DB::raw('COUNT(*) as count'))
            ->where('followup_id', $followupId)
            ->where('followup_status', 'reconfirmed')
            ->when($reconfirmedAt['from'], function ($query) use ($reconfirmedAt) {
                return $query->where('reconfirmed_at', '>=', $reconfirmedAt['from']);
            })
            ->when($reconfirmedAt['to'], function ($query) use ($reconfirmedAt) {
                return $query->where('reconfirmed_at', '<=', $reconfirmedAt['to']);
            })
            ->groupBy('delivery_status')
            ->get();

        return response()->json([
            'data' => $delivery,
            'code' => 'SUCCESS',
        ]);
    }


    public function orderIdsByReconfirmationRange($from = null, $to = null)
    {
        $orderIds = DB::table('history as h')
            ->select('trackable_id')
            ->distinct()
            ->where('h.fields', 'LIKE', '%followup_status%')
            ->where('h.fields', 'LIKE', '%new_value":"reconfirmed"%')
            ->when($from, function ($query) use ($from) {
                return $query->where('h.created_at', '>=', $from);
            })
            ->when($to, function ($query) use ($to) {
                return $query->where('h.created_at', '<=', $to);
            })
            ->pluck('trackable_id');

        return $orderIds;
    }
} 