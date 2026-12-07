<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Services\DirectorDailySummaryService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DirectorDailySummaryController extends Controller
{
    public function index(Request $request, DirectorDailySummaryService $summary): View
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate(['date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today']]);
        $date = Carbon::parse($data['date'] ?? now()->toDateString());

        return view('finance.daily-summary', $summary->build($date));
    }
}
