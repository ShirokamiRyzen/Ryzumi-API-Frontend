<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Statistic;
use Illuminate\Http\Request;

class StatsController extends Controller
{
    /**
     * Get the current statistics.
     */
    public function index()
    {
        $stats = Statistic::firstOrCreate([], [
            'total_requests' => 0,
            'daily_requests' => 0,
            'total_endpoints' => 0,
        ]);

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Increment the total and daily request count.
     */
    public function increment(Request $request)
    {
        $amount = $request->input('amount', 1);

        $stats = Statistic::firstOrCreate([], [
            'total_requests' => 0,
            'daily_requests' => 0,
            'total_endpoints' => 0,
        ]);

        $stats->increment('total_requests', $amount);
        $stats->increment('daily_requests', $amount);

        return response()->json([
            'success' => true,
            'message' => 'Requests incremented successfully',
            'data' => $stats->fresh()
        ]);
    }

    /**
     * Set explicit statistics (e.g. total_endpoints, total_requests, daily_requests).
     */
    public function update(Request $request)
    {
        $stats = Statistic::firstOrCreate([], [
            'total_requests' => 0,
            'daily_requests' => 0,
            'total_endpoints' => 0,
        ]);

        $data = $request->only(['total_requests', 'daily_requests', 'total_endpoints']);
        
        $stats->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Statistics updated successfully',
            'data' => $stats
        ]);
    }

    /**
     * Reset daily requests.
     */
    public function resetDaily()
    {
        $stats = Statistic::firstOrCreate([], [
            'total_requests' => 0,
            'daily_requests' => 0,
            'total_endpoints' => 0,
        ]);

        $stats->update(['daily_requests' => 0]);

        return response()->json([
            'success' => true,
            'message' => 'Daily requests reset successfully',
            'data' => $stats
        ]);
    }
}
