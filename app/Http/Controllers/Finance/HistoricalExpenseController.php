<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Reports\ExpenseReportService;
use App\Services\Reports\HistoricalExpenseImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Registry of the expenses paid before the finance module (Excel history).
 * Imported lines feed the reports only and never move the general cash.
 */
class HistoricalExpenseController extends Controller
{
    private const TEMP_DIR = 'historical-expense-imports';

    public function __construct(private readonly HistoricalExpenseImportService $imports)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $this->authorizeViewer($user);

        $imports = DB::table('finance_historical_expense_imports as i')
            ->leftJoin('users as u', 'u.id', '=', 'i.imported_by')
            ->leftJoin('users as c', 'c.id', '=', 'i.cancelled_by')
            ->orderByDesc('i.id')
            ->get(['i.*', 'u.name as imported_by_name', 'c.name as cancelled_by_name']);

        $months = DB::table('finance_historical_expenses as e')
            ->join('finance_historical_expense_imports as i', 'i.id', '=', 'e.import_id')
            ->whereNull('i.cancelled_at')->where('e.is_heading', false)
            ->groupBy('e.month_key')->orderBy('e.month_key')
            ->selectRaw('e.month_key, COUNT(*) as line_total, SUM(e.amount) as amount_total')
            ->get()
            ->map(fn ($month) => (object) [
                'key' => $month->month_key,
                'label' => ExpenseReportService::MONTHS[(int) substr($month->month_key, 5, 2)].' '.substr($month->month_key, 0, 4),
                'lines' => (int) $month->line_total,
                'amount' => (int) $month->amount_total,
            ]);

        $selectedMonth = $request->string('mois')->toString();
        if (! $months->contains('key', $selectedMonth)) {
            $selectedMonth = (string) $months->first()?->key;
        }
        $search = Str::limit(trim($request->string('q')->toString()), 80, '');
        $category = $request->string('nature')->toString();

        $lines = $selectedMonth === '' ? collect() : DB::table('finance_historical_expenses as e')
            ->join('finance_historical_expense_imports as i', 'i.id', '=', 'e.import_id')
            ->whereNull('i.cancelled_at')
            ->where('e.month_key', $selectedMonth)
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner->where('e.designation', 'like', '%'.$search.'%')->orWhere('e.details', 'like', '%'.$search.'%')))
            ->when($category !== '', fn ($query) => $query->where('e.category', $category))
            ->orderBy('e.spent_on')->orderBy('e.source_row')
            ->get(['e.*', 'i.reference as import_reference']);

        return view('finance.management-reports.historical', [
            'imports' => $imports,
            'months' => $months,
            'selectedMonth' => $selectedMonth,
            'lines' => $lines,
            'search' => $search,
            'category' => $category,
            'categories' => HistoricalExpenseImportService::categories(),
            'canManage' => $this->imports->canManage($user),
            'totalAmount' => (int) $months->sum('amount'),
            'totalLines' => (int) $months->sum('lines'),
        ]);
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->imports->canManage($user), 403);
        $data = $request->validate([
            // Hosts detect .xlsx under several MIME types: check the extension here, the content when reading it.
            'file' => ['required', 'file', 'max:10240', function (string $attribute, $value, $fail): void {
                if (! $value instanceof \Illuminate\Http\UploadedFile || strtolower($value->getClientOriginalExtension()) !== 'xlsx') {
                    $fail('Envoie le fichier au format Excel .xlsx (dans Excel : Fichier → Enregistrer sous → Classeur Excel).');
                }
            }],
            'year' => ['required', 'integer', 'between:2015,2100'],
        ], [
            'file.max' => 'Le fichier dépasse 10 Mo.',
            'file.uploaded' => 'Le fichier n’a pas pu être envoyé (taille maximale du serveur dépassée ?).',
        ]);

        $this->purgeOldPreviews();
        $token = (string) Str::uuid();
        $stored = $data['file']->storeAs(self::TEMP_DIR, $token.'.xlsx', 'local');
        $parsed = $this->imports->parse(Storage::disk('local')->path($stored), (int) $data['year']);
        $fileName = Str::limit($data['file']->getClientOriginalName(), 180, '');
        Storage::disk('local')->put(self::TEMP_DIR.'/'.$token.'.json', json_encode([
            'user_id' => $user->id,
            'file_name' => $fileName,
            'parsed' => $parsed,
        ], JSON_UNESCAPED_UNICODE));
        Storage::disk('local')->delete($stored);

        $already = $this->imports->importedMonths();
        $byMonthCategories = collect($parsed['lines'])->where('is_heading', false)->groupBy('category')
            ->map(fn ($group, $label) => (object) ['label' => $label, 'count' => $group->count(), 'amount' => (int) $group->sum('amount')])
            ->sortByDesc('amount')->values();

        return view('finance.management-reports.historical-preview', [
            'token' => $token,
            'fileName' => $fileName,
            'parsed' => $parsed,
            'conflicts' => collect($parsed['months'])->filter(fn ($month) => $already->contains($month['key']))->values(),
            'categoriesSummary' => $byMonthCategories,
            'linesByMonth' => collect($parsed['lines'])->groupBy('month_key'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->imports->canManage($user), 403);
        $data = $request->validate(['token' => ['required', 'uuid']]);
        $path = self::TEMP_DIR.'/'.$data['token'].'.json';
        $payload = Storage::disk('local')->exists($path) ? json_decode((string) Storage::disk('local')->get($path), true) : null;
        if (! $payload || (int) ($payload['user_id'] ?? 0) !== (int) $user->id) {
            return redirect()->route('finance.historical-expenses.index')->withErrors(['file' => 'Cet aperçu a expiré. Envoie à nouveau le fichier.']);
        }

        $import = $this->imports->import($user, $payload['parsed'], (string) $payload['file_name']);
        Storage::disk('local')->delete($path);

        return redirect()->route('finance.historical-expenses.index')->with('success', 'Import '.$import->reference.' enregistré : '.$import->line_count.' dépenses pour '.number_format((int) $import->total_amount, 0, ',', ' ').' F. La caisse générale n’a pas été modifiée.');
    }

    public function cancel(Request $request, int $import): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        $this->imports->cancel($request->user(), $import, $data['reason']);

        return back()->with('success', 'Import annulé : ses dépenses ne figurent plus dans les rapports.');
    }

    public function updateCategory(Request $request, int $line): RedirectResponse
    {
        $data = $request->validate(['category' => ['required', 'string', Rule::in(HistoricalExpenseImportService::categories())]]);
        $this->imports->updateCategory($request->user(), $line, $data['category']);

        return back()->with('success', 'Nature mise à jour.');
    }

    private function authorizeViewer(?User $user): void
    {
        abort_unless($user && ($user->isAdmin() || $user->isAccountant()), 403);
    }

    private function purgeOldPreviews(): void
    {
        $disk = Storage::disk('local');
        foreach ($disk->files(self::TEMP_DIR) as $file) {
            if ($disk->lastModified($file) < now()->subDay()->getTimestamp()) {
                $disk->delete($file);
            }
        }
    }
}
