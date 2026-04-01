<?php

namespace App\Services\Analytics;

use Carbon\Carbon;
use DB;
use Illuminate\Http\Request;

class MarketerAnalyticsService
{

    public function index(Request $request)
    {
    }

    public function getTotalLeads($params = [])
    {
        // $dateRange = self::parseDateRange('date');

        $results = DB::table('ads')
            ->where('user_id', auth()->user()->id)
            ->sum('leads');

        return $results;
    }

    public function getTotalSpend($params = [])
    {
        $results = DB::table('ads')
            ->where('user_id', auth()->user()->id)
            ->sum('spend');

        return $results;
    }

    public function getTotalCommission($params = [])
    {
        $results = 0;

        return $results;
    }

    public function dailyLeads($params = [])
    {
        $startDate = Carbon::now()->subDays(8)->startOfDay();
        $endDate = Carbon::now()->endOfDay();

        // Step 1: Generate all dates in the range
        $allDates = collect();
        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            $allDates->push($date->format('Y-m-d'));
        }

        // Step 2: Fetch actual leads per day from DB
        $dbResults = DB::table('ads')
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(leads) as leads')
            )
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('user_id', auth()->user()->id)
            ->groupBy(DB::raw('DATE(created_at)'))
            ->pluck('leads', 'date');

        // Step 3: Combine with all dates, defaulting to 0
        $results = $allDates->map(function ($date) use ($dbResults) {
            return [
                'date' => $date,
                'leads' => (int) ($dbResults[$date] ?? 0)
            ];
        });

        return $results;
    }

    public function dailySpend($params = [])
    {
        $startDate = Carbon::now()->subDays(8)->startOfDay();
        $endDate = Carbon::now()->endOfDay();

        // Step 1: Generate all dates in the range
        $allDates = collect();
        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            $allDates->push($date->format('Y-m-d'));
        }

        // Step 2: Fetch actual spend per day from DB
        $dbResults = DB::table('ads')
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(spend) as spend')
            )
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('user_id', auth()->user()->id)
            ->groupBy(DB::raw('DATE(created_at)'))
            ->pluck('spend', 'date');

        // Step 3: Combine with all dates, defaulting to 0
        $results = $allDates->map(function ($date) use ($dbResults) {
            return [
                'date' => $date,
                'spend' => (float) ($dbResults[$date] ?? 0)
            ];
        });

        return $results;
    }

    public function dailyCostPerLead($params = [])
    {
        $startDate = Carbon::now()->subDays(8)->startOfDay();
        $endDate = Carbon::now()->endOfDay();

        // Step 1: Generate all dates in the range
        $allDates = collect();
        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            $allDates->push($date->format('Y-m-d'));
        }

        // Step 2: Fetch actual aggregated data
        $dbResults = DB::table('ads')
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(spend) as spend'),
                DB::raw('SUM(leads) as leads')
            )
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('user_id', auth()->user()->id)
            ->groupBy(DB::raw('DATE(created_at)'))
            ->pluck('spend', 'date')
            ->union(
                DB::table('ads')
                    ->select(
                        DB::raw('DATE(created_at) as date'),
                        DB::raw('SUM(leads) as leads')
                    )
                    ->whereBetween('created_at', [$startDate, $endDate])
                    ->where('user_id', auth()->user()->id)
                    ->groupBy(DB::raw('DATE(created_at)'))
                    ->pluck('leads', 'date')
            );

        // Step 3: Map dates to results (defaulting to 0)
        $results = $allDates->map(function ($date) use ($dbResults) {
            $spend = $dbResults[$date]['spend'] ?? 0;
            $leads = $dbResults[$date]['leads'] ?? 0;

            return [
                'date' => $date,
                'cost_per_lead' => $leads > 0 ? $spend / $leads : 0
            ];
        });

        return $results;
    }

    public function usersRanking($params = [])
    {
        $results = DB::table('ads')
            ->join('users', 'ads.user_id', '=', 'users.id')
            ->select(
                'users.id',
                'users.name',
                DB::raw('SUM(ads.leads) as leads')
            )
            ->whereNull('ads.deleted_at')
            ->whereNull('users.deleted_at')
            ->groupBy('users.id', 'users.name')
            ->orderBy('leads', 'desc')
            ->get();

        return $results;
    }

    public static function parseDateRange($key)
    {
        $fromDate = data_get(request()->all(), $key . '.from', null);
        $toDate = data_get(request()->all(), $key . '.to', null);

        $from = $fromDate ? Carbon::parse($fromDate)->startOfDay() : null;
        $to = $toDate ? Carbon::parse($toDate)->endOfDay() : null;

        return [
            'from' => $from,
            'to' => $to,
        ];
    }

}
