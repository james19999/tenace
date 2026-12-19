<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinanceCashClosure;
use App\Models\FinanceCashMovement;
use App\Models\User;
use App\Services\FinanceCashClosureService;
use App\Services\FinanceCashLedgerService;
use App\Services\FinanceDisbursementCashService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FinanceDisbursementCashController extends Controller
{
    public function __construct(
        private readonly FinanceDisbursementCashService $service,
        private readonly FinanceCashLedgerService $ledger,
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($this->service->canView($user), 403);
        $sub = FinanceCashLedgerService::DISBURSEMENT;
        $todayStart = now()->startOfDay();

        $movements = FinanceCashMovement::query()->with('creator')
            ->where(fn ($query) => $query->where('from_custody', $sub)->orWhere('to_custody', $sub))
            ->latest('occurred_at')->latest('id')
            ->paginate(25)->withQueryString();
        $today = FinanceCashMovement::query()->where('occurred_at', '>=', $todayStart)
            ->selectRaw('COALESCE(SUM(CASE WHEN to_custody = ? THEN amount ELSE 0 END), 0) as cash_in, COALESCE(SUM(CASE WHEN from_custody = ? THEN amount ELSE 0 END), 0) as cash_out', [$sub, $sub])
            ->first();

        $requests = DB::table('finance_disbursement_requests as r')
            ->leftJoin('users as a', 'a.id', '=', 'r.requested_by')
            ->leftJoin('users as d', 'd.id', '=', 'r.decided_by')
            ->when(! $user->isAdmin() && ! $user->isAccountant(), fn ($query) => $query->where('r.requested_by', $user->id))
            ->orderByRaw("CASE WHEN r.status = 'pending' THEN 0 ELSE 1 END")->orderByDesc('r.id')
            ->limit(30)
            ->get(['r.*', 'a.name as requester_name', 'd.name as decider_name']);

        $closures = FinanceCashClosure::query()->with(['counter', 'reviewer'])->forCustody($sub)
            ->latest('closing_date')->limit(10)->get();
        $cashierId = $this->service->cashierId();

        return view('finance.disbursement.index', [
            'isDirector' => $user->isAdmin(),
            'isCashier' => $this->service->isCashier($user),
            'canCount' => app(FinanceCashClosureService::class)->canCount($user, $sub),
            'cashier' => $cashierId ? User::query()->find($cashierId) : null,
            'generalBalance' => $user->isAdmin() ? $this->ledger->balance(FinanceCashLedgerService::GENERAL) : null,
            'subBalance' => $this->ledger->balance($sub),
            'todayIn' => (int) $today->cash_in,
            'todayOut' => (int) $today->cash_out,
            'movements' => $movements,
            'requests' => $requests,
            'pendingCount' => $requests->where('status', 'pending')->count(),
            'closures' => $closures,
            'todayClosure' => $closures->first(fn ($closure) => $closure->closing_date->isToday()),
        ]);
    }

    public function fund(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $this->service->fund($request->user(), (int) $data['amount'], $data['note'] ?? null);

        return back()->with('success', number_format((int) $data['amount'], 0, ',', ' ').' F transférés de la caisse générale vers la sous-caisse générale.');
    }

    public function takeBack(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);
        $this->service->takeBack($request->user(), (int) $data['amount'], $data['reason']);

        return back()->with('success', number_format((int) $data['amount'], 0, ',', ' ').' F repris vers la caisse générale.');
    }

    public function storeRequest(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'reason' => ['required', 'string', 'min:3', 'max:2000'],
        ]);
        $created = $this->service->requestFunding($request->user(), (int) $data['amount'], $data['reason']);

        return back()->with('success', 'Demande '.$created->reference.' envoyée au DG.');
    }

    public function approve(Request $request, int $fundingRequest): RedirectResponse
    {
        $data = $request->validate([
            'approved_amount' => ['nullable', 'integer', 'min:1', 'max:1000000000'],
            'decision_note' => ['nullable', 'string', 'max:500'],
        ]);
        $approved = $this->service->approve($request->user(), $fundingRequest, isset($data['approved_amount']) ? (int) $data['approved_amount'] : null, $data['decision_note'] ?? null);

        return back()->with('success', 'Demande '.$approved->reference.' acceptée : '.number_format((int) $approved->approved_amount, 0, ',', ' ').' F transférés dans la sous-caisse.');
    }

    public function reject(Request $request, int $fundingRequest): RedirectResponse
    {
        $data = $request->validate(['decision_note' => ['required', 'string', 'min:3', 'max:500']]);
        $this->service->reject($request->user(), $fundingRequest, $data['decision_note']);

        return back()->with('success', 'Demande refusée.');
    }

    public function cancel(Request $request, int $fundingRequest): RedirectResponse
    {
        $this->service->cancel($request->user(), $fundingRequest);

        return back()->with('success', 'Demande annulée.');
    }

    public function count(Request $request, FinanceCashClosureService $closures): RedirectResponse
    {
        $data = $request->validate([
            'closing_date' => ['required', 'date', 'before_or_equal:today'],
            'counted_amount' => ['required', 'integer', 'min:0'],
            'count_note' => ['nullable', 'string', 'max:2000'],
        ]);
        $closure = $closures->count($data['closing_date'], (int) $data['counted_amount'], $request->user(), null, $data['count_note'] ?? null, FinanceCashLedgerService::DISBURSEMENT);

        return back()->with('success', $closure->status === 'awaiting_review'
            ? 'Comptage enregistré avec un écart de '.number_format((int) $closure->variance_amount, 0, ',', ' ').' F : le DG doit le valider.'
            : 'Comptage de la sous-caisse validé'.((int) $closure->variance_amount !== 0 ? ' ; l’écart a été enregistré.' : ' : aucun écart.'));
    }
}
