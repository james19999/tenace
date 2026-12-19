<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinanceReportExport;
use App\Models\StockLocation;
use App\Models\User;
use App\Services\Reports\AnnualReportService;
use App\Services\Reports\ExpenseReportService;
use App\Support\SimpleXlsxWriter;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ManagementReportController extends Controller
{
    public function __construct(
        private ExpenseReportService $expenseReports,
        private AnnualReportService $annualReports,
    ) {
    }

    // ---------------------------------------------------------------
    // Fiche globale des dépenses
    // ---------------------------------------------------------------

    public function expenses(Request $request): View
    {
        $this->authorizeViewer($request->user());
        $filters = $this->expenseFilters($request);

        return view('finance.management-reports.expenses', [
            'filters' => $filters,
            'report' => $this->expenseReports->build($filters['from'], $filters['to'], $filters['location_id']),
            'years' => $this->annualReports->availableYears(),
            'locations' => StockLocation::query()->where('type', 'shop')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function exportExpenses(Request $request): Response
    {
        $user = $request->user();
        $this->authorizeViewer($user);
        $format = $this->format($request);
        $filters = $this->expenseFilters($request);
        $report = $this->expenseReports->build($filters['from'], $filters['to'], $filters['location_id']);
        $reference = $this->logExport($user, 'expenses_global', $filters['export_filters'], $report['count'], $report['total']);
        $baseName = 'tenace-fiche-depenses-'.$filters['slug'];

        if ($format === 'pdf') {
            return $this->pdf('finance.management-reports.expenses-pdf', [
                'filters' => $filters,
                'report' => $report,
                'reference' => $reference,
                'generatedAt' => now(),
                'generatedBy' => $user->name,
                'logo' => $this->logoDataUri(),
            ], $baseName.'.pdf');
        }

        $headers = ['Date', 'Référence', 'Nature', 'Description', 'Bénéficiaire', 'Point de vente', 'Caisse', 'Enregistré par', 'Montant (F CFA)'];
        $rows = $report['rows']->map(fn ($row) => [
            $row->historical ? $row->occurred_at->format('d/m/Y') : $row->occurred_at->format('d/m/Y H:i'), $row->reference, $row->category, $row->description,
            $row->beneficiary, $row->historical ? 'Siège · historique' : ($row->location ?: 'Caisse générale / siège'), $row->custody, $row->recorded_by, $row->amount,
        ])->all();

        if ($format === 'csv') {
            return $this->csv($baseName.'.csv', 'TENACE TOGO · Fiche globale des dépenses · '.$filters['label'], $headers, $rows);
        }

        $meta = ['Période : '.$filters['label'], 'Point de vente : '.$filters['location_name'], 'Référence : '.$reference.' · édité le '.now()->format('d/m/Y à H:i').' par '.$user->name];

        return SimpleXlsxWriter::download($baseName.'.xlsx', [
            [
                'name' => 'Synthèse',
                'title' => 'FICHE GLOBALE DES DÉPENSES — '.mb_strtoupper($filters['label']),
                'meta' => $meta,
                'headers' => ['Indicateur', 'Valeur'],
                'rows' => [
                    ['Total des sorties (F CFA)', $report['total']],
                    ['Retours en caisse (F CFA)', $report['returns_total']],
                    ['Dépenses nettes (F CFA)', $report['net_total']],
                    ['Nombre d’opérations', $report['count']],
                ],
                'widths' => [34, 20],
            ],
            [
                'name' => 'Par nature',
                'title' => 'Dépenses par nature',
                'headers' => ['Nature', 'Opérations', 'Montant (F CFA)', 'Part (%)'],
                'rows' => $report['by_category']->map(fn ($item) => [$item->label, $item->count, $item->amount, (float) $item->share])->all(),
                'widths' => [36, 14, 18, 12],
            ],
            [
                'name' => 'Par mois',
                'title' => 'Dépenses par mois',
                'headers' => ['Mois', 'Opérations', 'Montant (F CFA)'],
                'rows' => $report['by_month']->map(fn ($item) => [$item->long_label, $item->count, $item->amount])->all(),
                'widths' => [22, 14, 18],
            ],
            [
                'name' => 'Détail',
                'title' => 'Détail de toutes les dépenses',
                'meta' => $meta,
                'headers' => $headers,
                'rows' => $rows,
                'widths' => [17, 20, 26, 48, 22, 24, 18, 20, 16],
            ],
        ]);
    }

    // ---------------------------------------------------------------
    // Rapport général de l'année
    // ---------------------------------------------------------------

    public function annual(Request $request): View
    {
        $this->authorizeViewer($request->user());
        $filters = $this->annualFilters($request);

        return view('finance.management-reports.annual', [
            'filters' => $filters,
            'report' => $this->annualReports->build($filters['year'], $filters['channel']),
            'years' => $this->annualReports->availableYears(),
        ]);
    }

    public function exportAnnual(Request $request): Response
    {
        $user = $request->user();
        $this->authorizeViewer($user);
        $format = $this->format($request);
        $filters = $this->annualFilters($request);
        $report = $this->annualReports->build($filters['year'], $filters['channel']);
        $reference = $this->logExport($user, 'annual_general', ['year' => $filters['year'], 'channel' => $filters['channel']], $report['product_count'], $report['revenue']);
        $baseName = 'tenace-rapport-general-'.$filters['year'].($filters['channel'] !== 'all' ? '-'.$filters['channel'] : '');

        if ($format === 'pdf') {
            return $this->pdf('finance.management-reports.annual-pdf', [
                'report' => $report,
                'reference' => $reference,
                'generatedAt' => now(),
                'generatedBy' => $user->name,
                'logo' => $this->logoDataUri(),
            ], $baseName.'.pdf');
        }

        $productHeaders = ['Rang', 'Produit', 'Quantité vendue', 'Commandes', 'Prix moyen (F CFA)', 'Montant (F CFA)', 'Part des quantités (%)'];
        $productRows = $report['products']->map(fn ($item) => [$item->rank, $item->name, $item->qty, $item->orders, $item->average_price, $item->amount, (float) $item->share])->all();

        if ($format === 'csv') {
            return $this->csv($baseName.'-produits.csv', 'TENACE TOGO · Recette de l’année '.$report['year'].' · '.$report['channel_label'], $productHeaders, $productRows);
        }

        $meta = [$report['channel_label'].' · commandes livrées du 01/01/'.$report['year'].' au 31/12/'.$report['year'], 'Référence : '.$reference.' · édité le '.now()->format('d/m/Y à H:i').' par '.$user->name];

        return SimpleXlsxWriter::download($baseName.'.xlsx', [
            [
                'name' => 'Synthèse',
                'title' => 'RAPPORT GÉNÉRAL DE L’ANNÉE '.$report['year'],
                'meta' => $meta,
                'headers' => ['Indicateur', 'Valeur'],
                'rows' => [
                    ['Recette de l’année (F CFA)', $report['revenue']],
                    ['dont ventes boutiques (F CFA)', $report['shop_revenue']],
                    ['dont ventes grossistes (F CFA)', $report['wholesale_revenue']],
                    ['Recette '.($report['year'] - 1).' (F CFA)', $report['previous_revenue']],
                    ['Évolution (%)', $report['growth'] ?? '—'],
                    ['Commandes livrées', $report['orders']],
                    ['Panier moyen (F CFA)', $report['average_basket']],
                    ['Produits différents vendus', $report['product_count']],
                    ['Unités vendues', $report['units']],
                    ['Dépenses nettes (F CFA)', $report['expenses']['net_total']],
                    ['Écart recettes − dépenses (F CFA)', $report['balance']],
                ],
                'widths' => [36, 20],
            ],
            [
                'name' => 'Recette par mois',
                'title' => 'Recette et dépenses de l’année '.$report['year'].' par mois',
                'headers' => ['Mois', 'Commandes', 'Ventes boutiques', 'Ventes grossistes', 'Recette totale', 'Dépenses', 'Écart'],
                'rows' => $report['months']->map(fn ($m) => [$m->long_label, $m->orders, $m->shop_revenue, $m->wholesale_revenue, $m->revenue, $m->expenses, $m->balance])->all(),
                'widths' => [16, 12, 18, 18, 18, 16, 16],
            ],
            [
                'name' => 'Produits vendus',
                'title' => 'Recette de l’année '.$report['year'].' · produits vendus',
                'meta' => $meta,
                'headers' => $productHeaders,
                'rows' => $productRows,
                'widths' => [8, 40, 16, 12, 18, 18, 18],
            ],
            [
                'name' => 'Dépenses par nature',
                'title' => 'Dépenses de l’année '.$report['year'].' par nature',
                'headers' => ['Nature', 'Opérations', 'Montant (F CFA)', 'Part (%)'],
                'rows' => $report['expenses']['by_category']->map(fn ($item) => [$item->label, $item->count, $item->amount, (float) $item->share])->all(),
                'widths' => [36, 14, 18, 12],
            ],
        ]);
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    private function authorizeViewer(User $user): void
    {
        abort_unless($user->isAdmin() || $user->isAccountant(), 403);
    }

    private function format(Request $request): string
    {
        return $request->validate(['format' => ['required', Rule::in(['pdf', 'xlsx', 'csv'])]])['format'];
    }

    private function expenseFilters(Request $request): array
    {
        $data = $request->validate([
            'mode' => ['nullable', Rule::in(['year', 'range'])],
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'location_id' => ['nullable', 'integer', Rule::exists('stock_locations', 'id')->where('type', 'shop')],
        ]);
        $mode = $data['mode'] ?? (! empty($data['from']) || ! empty($data['to']) ? 'range' : 'year');

        if ($mode === 'range') {
            $from = Carbon::parse($data['from'] ?? now()->startOfYear())->startOfDay();
            $to = Carbon::parse($data['to'] ?? now())->endOfDay();
            $year = (int) $from->year;
            $label = 'du '.$from->format('d/m/Y').' au '.$to->format('d/m/Y');
            $slug = $from->format('Ymd').'-'.$to->format('Ymd');
        } else {
            $year = (int) ($data['year'] ?? now()->year);
            $from = Carbon::create($year, 1, 1)->startOfDay();
            $to = Carbon::create($year, 12, 31)->endOfDay();
            $label = 'année '.$year;
            $slug = (string) $year;
        }
        $locationId = isset($data['location_id']) ? (int) $data['location_id'] : null;
        $locationName = $locationId ? (StockLocation::query()->whereKey($locationId)->value('name') ?: 'Point de vente') : 'Tous les points de vente';

        return [
            'mode' => $mode,
            'year' => $year,
            'from' => $from,
            'to' => $to,
            'label' => $label,
            'slug' => $slug.($locationId ? '-pv'.$locationId : ''),
            'location_id' => $locationId,
            'location_name' => $locationName,
            'query' => array_filter(['mode' => $mode, 'year' => $mode === 'year' ? $year : null, 'from' => $mode === 'range' ? $from->toDateString() : null, 'to' => $mode === 'range' ? $to->toDateString() : null, 'location_id' => $locationId]),
            'export_filters' => ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'stock_location_id' => $locationId, 'location_name' => $locationName],
        ];
    }

    private function annualFilters(Request $request): array
    {
        $data = $request->validate([
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'channel' => ['nullable', Rule::in(['all', 'shop', 'wholesale'])],
        ]);

        return [
            'year' => (int) ($data['year'] ?? now()->year),
            'channel' => $data['channel'] ?? 'all',
        ];
    }

    private function logExport(User $user, string $type, array $filters, int $rows, int $amount): string
    {
        $export = FinanceReportExport::query()->create([
            'reference' => 'TMP-'.Str::uuid(),
            'report_type' => $type,
            'filters' => $filters,
            'row_count' => $rows,
            'amount_total' => $amount,
            'exported_by' => $user->id,
            'exported_at' => now(),
        ]);
        $reference = sprintf('RPT-%s-%08d', now()->format('Y'), $export->id);
        $export->update(['reference' => $reference]);

        return $reference;
    }

    private function csv(string $filename, string $title, array $headers, array $rows): Response
    {
        return response()->streamDownload(function () use ($title, $headers, $rows): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [$title, 'Généré le '.now()->format('d/m/Y H:i')], ';');
            fputcsv($output, $headers, ';');
            foreach ($rows as $row) {
                fputcsv($output, array_map(fn ($value) => is_string($value) && preg_match('/^[=+@\-]/', ltrim($value)) ? "'".$value : $value, $row), ';');
            }
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** A4 portrait PDF with « Page X / Y » written on every page. */
    private function pdf(string $view, array $data, string $filename): Response
    {
        $pdf = Pdf::loadView($view, $data)->setPaper('a4', 'portrait');
        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
        $canvas->page_text($canvas->get_width() - 82, $canvas->get_height() - 34, 'Page {PAGE_NUM} / {PAGE_COUNT}', $font, 6.5, [0.47, 0.51, 0.58]);

        return $pdf->download($filename);
    }

    private function logoDataUri(): ?string
    {
        $path = public_path('assets/images/report-logo.jpg');

        return is_file($path) ? 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents($path)) : null;
    }
}
