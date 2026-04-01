<?php

namespace App\Http\Controllers\Dashboard;

use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Repositories\Eloquent\OrderRepository;
use App\Repositories\Eloquent\ProductRepository;

class FollowupManagerDashboardController extends Controller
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
        $followupIds = $request->input('followup_id', []);
        $reconfirmedAt = data_get($request->all(), 'reconfirmed_at', ['from' => null, 'to' => null]);
        
        $query = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', 'oi.order_id')
            ->whereNotNull('o.followup_id')
            ->when($reconfirmedAt['from'], function ($query) use ($reconfirmedAt) {
                return $query->where('o.reconfirmed_at', '>=', $reconfirmedAt['from']);
            })
            ->when($reconfirmedAt['to'], function ($query) use ($reconfirmedAt) {
                return $query->where('o.reconfirmed_at', '<=', $reconfirmedAt['to']);
            })
            ->whereNull('oi.deleted_at')
            ->whereNull('o.deleted_at');

        // Filter by specific followup IDs if provided
        if (!empty($followupIds) && is_array($followupIds)) {
            $query->whereIn('o.followup_id', $followupIds);
        }

        $results = $query->select(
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

    public function dailyTreatedFollowups(Request $request)
    {
        $followupIds = $request->input('followup_id', []);
        $cacheKey = $this->generateCacheKey('daily_treated_followups_manager', $followupIds);

        $data = cache()->remember($cacheKey, 3600, function () use ($followupIds) {
            $start = now()->subDays(7)->startOfDay();
            $end = now()->endOfDay();

            $query = DB::table('history')
                ->join('orders', 'orders.id', '=', 'history.trackable_id')
                ->selectRaw('DATE(history.created_at) as date, COUNT(*) as count')
                ->whereBetween('history.created_at', [$start, $end])
                ->where('fields', 'LIKE', '%field":"followup_status"%')
                ->whereNotNull('orders.followup_id');

            // Filter by specific followup IDs if provided
            if (!empty($followupIds) && is_array($followupIds)) {
                $query->whereIn('orders.followup_id', $followupIds);
            }

            $results = $query->groupBy('date')
                ->orderBy('date')
                ->pluck('count', 'date');

            return $this->generateDateRangeData($start, $end, $results);
        });

        return response()->json(['data' => $data, 'code' => 'SUCCESS']);
    }

    public function dailyReconfirmedFollowups(Request $request)
    {
        $followupIds = $request->input('followup_id', []);
        $cacheKey = $this->generateCacheKey('daily_reconfirmed_followups_manager', $followupIds);

        $data = cache()->remember($cacheKey, 3600, function () use ($followupIds) {
            $start = now()->subDays(7)->startOfDay();
            $end = now()->endOfDay();

            $query = DB::table('history')
                ->join('orders', 'orders.id', '=', 'history.trackable_id')
                ->selectRaw('DATE(history.created_at) as date, COUNT(*) as count')
                ->whereBetween('history.created_at', [$start, $end])
                ->where('fields', 'LIKE', '%field":"followup_status","new_value":"reconfirmed"%')
                ->whereNotNull('orders.followup_id');

            // Filter by specific followup IDs if provided
            if (!empty($followupIds) && is_array($followupIds)) {
                $query->whereIn('orders.followup_id', $followupIds);
            }

            $results = $query->groupBy('date')
                ->orderBy('date')
                ->pluck('count', 'date');

            return $this->generateDateRangeData($start, $end, $results);
        });

        return response()->json(['data' => $data, 'code' => 'SUCCESS']);
    }

    public function dailyFollowupCalls(Request $request)
    {
        $followupIds = $request->input('followup_id', []);
        $cacheKey = $this->generateCacheKey('daily_followup_calls_manager', $followupIds);

        $data = cache()->remember($cacheKey, 3600, function () use ($followupIds) {
            $start = now()->subDays(7)->startOfDay();
            $end = now()->endOfDay();

            $query = DB::table('history')
                ->join('orders', 'orders.id', '=', 'history.trackable_id')
                ->selectRaw('DATE(history.created_at) as date, COUNT(*) as count')
                ->whereBetween('history.created_at', [$start, $end])
                ->where('fields', 'LIKE', '%field":"followup_calls"%')
                ->whereNotNull('orders.followup_id');

            // Filter by specific followup IDs if provided
            if (!empty($followupIds) && is_array($followupIds)) {
                $query->whereIn('orders.followup_id', $followupIds);
            }

            $results = $query->groupBy('date')
                ->orderBy('date')
                ->pluck('count', 'date');

            return $this->generateDateRangeData($start, $end, $results);
        });

        return response()->json(['data' => $data, 'code' => 'SUCCESS']);
    }

    public function dailyAssignedFollowups(Request $request)
    {
        $followupIds = $request->input('followup_id', []);
        $cacheKey = $this->generateCacheKey('daily_assigned_followups_manager', $followupIds);

        $data = cache()->remember($cacheKey, 3600, function () use ($followupIds) {
            $start = now()->subDays(7)->startOfDay();
            $end = now()->endOfDay();

            $query = DB::table('history')
                ->join('orders', 'orders.id', '=', 'history.trackable_id')
                ->selectRaw('DATE(history.created_at) as date, COUNT(*) as count')
                ->whereBetween('history.created_at', [$start, $end])
                ->where('fields', 'LIKE', '%field":"followup_id"%')
                ->whereNotNull('orders.followup_id');

            // Filter by specific followup IDs if provided
            if (!empty($followupIds) && is_array($followupIds)) {
                $query->whereIn('orders.followup_id', $followupIds);
            }

            $results = $query->groupBy('date')
                ->orderBy('date')
                ->pluck('count', 'date');

            return $this->generateDateRangeData($start, $end, $results);
        });

        return response()->json(['data' => $data, 'code' => 'SUCCESS']);
    }

    public function topProducts(Request $request)
    {
        $followupIds = $request->input('followup_id', []);
        
        // Use the dedicated reconfirmation rate method for followup analytics
        $params = array_merge($request->all(), [
            'followup_id' => $followupIds, // Pass through the followup_id array (empty = all)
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

    protected function generateCacheKey($prefix, $followupIds)
    {
        if (empty($followupIds) || !is_array($followupIds)) {
            return $prefix . '_all';
        }
        
        sort($followupIds); // Ensure consistent cache key regardless of array order
        $followupIdsHash = md5(implode(',', $followupIds));
        return $prefix . '_' . $followupIdsHash;
    }

    public function reconfirmations(Request $request) {
        $params = $request->all();

        $followupId = $request->input('followup_id', null);
        $reconfirmedAt = data_get($params, 'reconfirmed_at', ['from' => null, 'to' => null]);

        $reconfirmations = DB::table('orders')
            ->select('followup_status as reconfirmation', DB::raw('COUNT(*) as reconfirmation_count'))
            ->when($followupId, function ($query) use ($followupId) {
                $query->where('followup_id', $followupId);
            })
            ->whereNotNull('followup_id')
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
        $followupId = $request->input('followup_id', null);
        $reconfirmedAt = data_get($params, 'reconfirmed_at', ['from' => null, 'to' => null]);

        $delivery = DB::table('orders')
            ->select('delivery_status', DB::raw('COUNT(*) as count'))
            ->when($followupId, function ($query) use ($followupId) {
                $query->where('followup_id', $followupId);
            })
            ->whereNotNull('followup_id')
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
} 