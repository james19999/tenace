<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EmployeeMysteryBoxController extends Controller
{
    private const CAMPAIGN_YEAR = 2026;
    private const TIMEZONE = 'Africa/Lome';

    public function index(Request $request): View
    {
        $employee = $request->user();
        $releaseAt = CarbonImmutable::create(self::CAMPAIGN_YEAR, 12, 31, 0, 0, 0, self::TIMEZONE);
        $now = CarbonImmutable::now(self::TIMEZONE);
        $openedAt = DB::table('employee_mystery_box_opens')
            ->where('employee_id', $employee->id)
            ->where('campaign_year', self::CAMPAIGN_YEAR)
            ->value('opened_at');

        return view('employees.mystery-box', [
            'employee' => $employee,
            'campaignYear' => self::CAMPAIGN_YEAR,
            'releaseAt' => $releaseAt,
            'isOpen' => $now->greaterThanOrEqualTo($releaseAt),
            'openedAt' => $openedAt,
        ]);
    }

    public function open(Request $request): RedirectResponse
    {
        $releaseAt = CarbonImmutable::create(self::CAMPAIGN_YEAR, 12, 31, 0, 0, 0, self::TIMEZONE);
        if (CarbonImmutable::now(self::TIMEZONE)->lessThan($releaseAt)) {
            return back()->with('error', 'La boîte mystère est encore scellée. Elle pourra être ouverte le 31 décembre.');
        }

        $now = now();
        $inserted = DB::table('employee_mystery_box_opens')->insertOrIgnore([
            'employee_id' => $request->user()->id,
            'campaign_year' => self::CAMPAIGN_YEAR,
            'opened_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if ($inserted) {
            return redirect()->route('employee-mystery-box.index')->with('mystery_box_just_opened', true);
        }

        return redirect()->route('employee-mystery-box.index')->with('info', 'Tu as déjà ouvert ta boîte mystère pour 2026.');
    }
}
