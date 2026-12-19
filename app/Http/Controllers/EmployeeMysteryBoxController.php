<?php

namespace App\Http\Controllers;

use App\Services\YearEndRewardService;
use App\Support\YearEndRewardCatalog as Catalog;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EmployeeMysteryBoxController extends Controller
{
    public function __construct(private YearEndRewardService $rewards)
    {
    }

    public function index(Request $request): View
    {
        $employee = $request->user();
        $releaseAt = $this->rewards->revealAt();
        $now = CarbonImmutable::now(Catalog::TIMEZONE);
        $openedAt = DB::table('employee_mystery_box_opens')
            ->where('employee_id', $employee->id)
            ->where('campaign_year', Catalog::YEAR)
            ->value('opened_at');

        // Each member only ever sees their own reward, read-only.
        $reward = $openedAt ? $this->rewards->rewardFor($employee) : null;

        return view('employees.mystery-box', [
            'employee' => $employee,
            'campaignYear' => Catalog::YEAR,
            'releaseAt' => $releaseAt,
            'isOpen' => $now->greaterThanOrEqualTo($releaseAt),
            'openedAt' => $openedAt,
            'reward' => $reward,
            'rewardElements' => $reward ? $this->rewards->elements($reward) : [],
            'bonusSummary' => $reward ? $this->rewards->bonusSummary($employee, $reward) : null,
            'foodItems' => Catalog::foodItems(),
            'categoryLabel' => $reward ? Catalog::label($reward->category) : null,
            'calendar' => Catalog::calendar(),
            'retreatProgram' => Catalog::retreatProgram(),
            'practicalInfo' => $this->rewards->settings()->practical_info,
        ]);
    }

    public function open(Request $request): RedirectResponse
    {
        if (CarbonImmutable::now(Catalog::TIMEZONE)->lessThan($this->rewards->revealAt())) {
            return back()->with('error', 'La boîte mystère est encore scellée. Elle pourra être ouverte le '.$this->rewards->revealAt()->format('d/m/Y à H:i').'.');
        }

        $now = now();
        $inserted = DB::table('employee_mystery_box_opens')->insertOrIgnore([
            'employee_id' => $request->user()->id,
            'campaign_year' => Catalog::YEAR,
            'opened_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if ($inserted) {
            return redirect()->route('employee-mystery-box.index')->with('mystery_box_just_opened', true);
        }

        return redirect()->route('employee-mystery-box.index')->with('info', 'Tu as déjà ouvert ta boîte mystère pour '.Catalog::YEAR.'.');
    }
}
