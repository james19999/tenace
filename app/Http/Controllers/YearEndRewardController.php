<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\YearEndReward;
use App\Services\YearEndRewardService;
use App\Support\YearEndRewardCatalog as Catalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class YearEndRewardController extends Controller
{
    public function __construct(private YearEndRewardService $rewards)
    {
    }

    public function index(Request $request): View
    {
        $viewer = $request->user();
        abort_unless($this->rewards->canView($viewer), 403);
        $canManage = $this->rewards->canManage($viewer);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'category' => ['nullable', Rule::in(array_keys(Catalog::categories()))],
            'status' => ['nullable', Rule::in(['missing', 'pending', 'validated', 'to_deliver', 'done'])],
        ]);

        $rewards = YearEndReward::query()->with('employee.employeeProfile')
            ->where('campaign_year', $this->rewards->year())->get()->keyBy('employee_id');
        $eligible = $this->rewards->eligibleEmployees();
        $missing = $eligible->reject(fn (User $user) => $rewards->has($user->id));

        $rows = $rewards->values()->map(fn (YearEndReward $reward) => (object) [
            'employee' => $reward->employee,
            'reward' => $reward,
            'category' => $reward->category,
            'profile_category' => $reward->employee ? Catalog::categoryFor($reward->employee) : null,
            'elements' => $this->rewards->elements($reward),
        ]);
        if ($canManage) {
            $rows = $rows->concat($missing->map(fn (User $user) => (object) [
                'employee' => $user,
                'reward' => null,
                'category' => Catalog::categoryFor($user),
                'profile_category' => Catalog::categoryFor($user),
                'elements' => [],
            ]));
        }

        $rows = $rows->filter(function ($row) use ($filters): bool {
            if (! $row->employee) {
                return false;
            }
            if (! empty($filters['q']) && ! str_contains(mb_strtolower($row->employee->name.' '.$row->employee->phone), mb_strtolower($filters['q']))) {
                return false;
            }
            if (! empty($filters['category']) && $row->category !== $filters['category']) {
                return false;
            }

            return match ($filters['status'] ?? null) {
                'missing' => $row->reward === null,
                'pending' => $row->reward && ! $row->reward->isValidated(),
                'validated' => $row->reward && $row->reward->isValidated(),
                'to_deliver' => $row->reward && $row->reward->isValidated() && collect($row->elements)->contains(fn ($e) => in_array($e['key'], Catalog::DELIVERABLE_ELEMENTS, true) && $e['status'] !== 'done'),
                'done' => $row->reward && $row->reward->isValidated() && ! collect($row->elements)->contains(fn ($e) => in_array($e['key'], Catalog::DELIVERABLE_ELEMENTS, true) && $e['status'] !== 'done'),
                default => true,
            };
        })->sortBy(fn ($row) => sprintf('%02d-%s', array_search($row->category, array_keys(Catalog::categories()), true), mb_strtolower($row->employee->name)))->values();

        $events = collect();
        $stats = null;
        $settings = $this->rewards->settings();
        $delegateCandidates = collect();
        $manualCandidates = collect();
        if ($canManage) {
            $stats = $this->rewards->stats();
            $events = DB::table('year_end_reward_events as e')
                ->leftJoin('users as actor', 'actor.id', '=', 'e.user_id')
                ->leftJoin('users as employee', 'employee.id', '=', 'e.employee_id')
                ->where('e.campaign_year', $this->rewards->year())
                ->orderByDesc('e.id')->limit(150)
                ->get(['e.*', 'actor.name as actor_name', 'employee.name as employee_name']);
            $delegateCandidates = User::query()->where('active', true)
                ->whereNotIn('user_type', [User::ROLE_PARTNER, User::ROLE_ADMIN, User::ROLE_LIVREUR])
                ->orderBy('name')->get(['id', 'name', 'user_type']);
            $manualCandidates = User::query()->where('active', true)
                ->whereNotIn('user_type', [User::ROLE_PARTNER])
                ->whereNotIn('id', $rewards->keys())
                ->orderBy('name')->get(['id', 'name', 'user_type']);
        }

        return view('year-end-rewards.index', [
            'year' => $this->rewards->year(),
            'rows' => $rows,
            'missingCount' => $missing->count(),
            'canManage' => $canManage,
            'stats' => $stats,
            'events' => $events,
            'settings' => $settings,
            'delegateCandidates' => $delegateCandidates,
            'manualCandidates' => $manualCandidates,
            'categories' => Catalog::categories(),
            'filters' => $filters,
            'calendar' => Catalog::calendar(),
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $count = $this->rewards->generateFromScale($request->user());

        return back()->with('success', $count > 0
            ? $count.' attribution(s) créée(s) selon le barème. Vérifie-les puis valide-les.'
            : 'Tous les bénéficiaires du barème ont déjà une attribution.');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedRewardData($request, true);
        $employee = User::query()->where('active', true)->findOrFail($data['employee_id']);
        $this->rewards->attribute($request->user(), $employee, $data);

        return back()->with('success', 'Attribution enregistrée pour '.$employee->name.'. Elle reste en attente de validation.');
    }

    public function update(Request $request, YearEndReward $reward): RedirectResponse
    {
        $this->assertCampaign($reward);
        $reward = $this->rewards->update($request->user(), $reward, $this->validatedRewardData($request, false));

        return back()->with('success', 'Attribution de '.$reward->employee?->name.' mise à jour.'.($reward->isValidated() ? '' : ' Elle doit être validée à nouveau.'));
    }

    public function validateReward(Request $request, YearEndReward $reward): RedirectResponse
    {
        $this->assertCampaign($reward);
        $this->rewards->validate($request->user(), $reward);

        return back()->with('success', 'Récompense de '.$reward->employee?->name.' validée.');
    }

    public function validateAll(Request $request): RedirectResponse
    {
        $data = $request->validate(['category' => ['nullable', Rule::in(array_keys(Catalog::categories()))]]);
        $count = $this->rewards->validateAll($request->user(), $data['category'] ?? null);

        return back()->with('success', $count > 0 ? $count.' récompense(s) validée(s).' : 'Aucune récompense en attente de validation.');
    }

    public function confirm(Request $request, YearEndReward $reward, string $element): RedirectResponse
    {
        $this->assertCampaign($reward);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:500']]);
        $this->rewards->confirm($request->user(), $reward, $element, $data['note'] ?? null);

        return back()->with('success', Catalog::elementLabel($element).' enregistré(e) pour '.$reward->employee?->name.'.');
    }

    public function revert(Request $request, YearEndReward $reward, string $element): RedirectResponse
    {
        $this->assertCampaign($reward);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']], ['reason.required' => 'Indique le motif de l’annulation.']);
        $this->rewards->revertConfirmation($request->user(), $reward, $element, $data['reason']);

        return back()->with('success', 'Confirmation annulée pour '.$reward->employee?->name.'.');
    }

    public function destroy(Request $request, YearEndReward $reward): RedirectResponse
    {
        $this->assertCampaign($reward);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']], ['reason.required' => 'Indique pourquoi tu retires cette attribution.']);
        $name = $reward->employee?->name;
        $this->rewards->delete($request->user(), $reward, $data['reason']);

        return back()->with('success', 'Attribution de '.$name.' retirée.');
    }

    public function settings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'reveal_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'delegate_user_ids' => ['nullable', 'array'],
            'delegate_user_ids.*' => ['integer', 'exists:users,id'],
            'practical_info' => ['nullable', 'string', 'max:3000'],
            'unlock_next_salary' => ['nullable', 'boolean'],
        ]);
        $this->rewards->saveSettings($request->user(), $data);

        return back()->with('success', 'Paramètres du programme enregistrés.');
    }

    private function validatedRewardData(Request $request, bool $creating): array
    {
        $data = $request->validate([
            'employee_id' => [$creating ? 'required' : 'prohibited', 'integer', 'exists:users,id'],
            'category' => ['required', Rule::in(array_keys(Catalog::categories()))],
            'envelope_amount' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'has_food_package' => ['nullable', 'boolean'],
            'has_retreat' => ['nullable', 'boolean'],
            'has_leave' => ['nullable', 'boolean'],
            'other_benefits' => ['nullable', 'string', 'max:500'],
            'note' => ['nullable', 'string', 'max:2000'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        foreach (['has_food_package', 'has_retreat', 'has_leave'] as $flag) {
            $data[$flag] = $request->boolean($flag);
        }
        $data['envelope_amount'] = (int) ($data['envelope_amount'] ?? 0);
        $data['other_benefits'] = $data['other_benefits'] ?? '';
        $data['note'] = $data['note'] ?? '';

        return $data;
    }

    private function assertCampaign(YearEndReward $reward): void
    {
        abort_unless($reward->campaign_year === $this->rewards->year(), 404);
    }
}
