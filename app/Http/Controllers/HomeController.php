<?php

namespace App\Http\Controllers;

use App\Models\VlVisit;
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

        return view('home', [
            'today' => $today,
            'month' => $month,
            'recent' => $recent,
        ]);
    }
}
