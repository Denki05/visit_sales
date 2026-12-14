<?php

namespace App\Http\Controllers;

use App\Models\VlVisit;
use App\Models\VlVisitPlan;
use Carbon\Carbon;

class HomeController extends Controller
{
    public function index()
    {
        $base = VlVisit::query()->visible()->owned();

        $today = (clone $base)->whereDate('visit_date', Carbon::today('Asia/Jakarta'))->count();
        $month = (clone $base)->whereYear('visit_date', Carbon::now('Asia/Jakarta')->year)
            ->whereMonth('visit_date', Carbon::now('Asia/Jakarta')->month)
            ->count();

        $recent = (clone $base)->with(['photos', 'prospect'])
            ->orderByDesc('visit_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $plan = VlVisitPlan::with('items')
            ->where('username', (string) session('username'))
            ->where('plan_date', Carbon::today('Asia/Jakarta')->toDateString())
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();

        $noGeo = 0;
        $totalCust = 0;

        return view('home', [
            'today' => $today,
            'month' => $month,
            'recent' => $recent,
            'plan' => $plan,
            'planDone' => $plan ? $plan->items->where('status', 'visited')->count() : 0,
            'planTotal' => $plan ? $plan->items->count() : 0,
            'planNext' => $plan ? $plan->items->firstWhere('status', 'pending') : null,
        ]);
    }
}
