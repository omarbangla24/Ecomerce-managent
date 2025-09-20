<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function geo()
    {
        return view('analytics.geo');
    }

    public function geoData()
    {
        $rows = Order::select('district', DB::raw('COUNT(*) as c'), DB::raw('SUM(total) as amt'))
            ->whereNotNull('district')
            ->groupBy('district')
            ->orderByDesc('c')->get();

        return response()->json($rows);
    }
}
