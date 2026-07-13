<?php

namespace App\Http\Controllers;

use App\Models\Statistic;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $stats = Statistic::firstOrCreate([], [
            'total_requests' => 125430,
            'daily_requests' => 1204,
            'total_endpoints' => 48,
        ]);

        return view('welcome', compact('stats'));
    }
}
