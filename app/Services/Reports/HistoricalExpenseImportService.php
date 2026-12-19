<?php

namespace App\Services\Reports;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/**
 * Imports the expenses that were paid before the finance module existed and
 * were kept in an Excel workbook (one sheet per month: DATE, DESIGNATIONS,
 * P.U, QUANTITE, MONTANT, then a TOTAL row).
 *
 * These lines only feed the management reports. They never create a cash
 * movement: the money was already spent, so the general cash is untouched.
 */
class HistoricalExpenseImportService
{
    public const SOURCE_LABEL = 'Registre historique (avant le système)';

    public const OTHER = 'Autres dépenses';

    /** Category => keywords (accents removed, lower case). The first match wins. */
    public const CATEGORIES = [
        'Remboursements d’emprunts' => ['tranche de la caa', 'tranche caa', 'remboursement pret', 'remboursement emprunt', 'echeance'],
        'Impôts, taxes et charges sociales' => ['impot', 'taxe', 'tvm', 'assurance', 'patente', 'douane', 'cnss'],
        'Pourboires et frais divers' => ['pourboire', 'frais divers', 'fete', ' don ', 'restauration', 'cadeau'],
        'Dépenses des boutiques (B1, B2)' => [' b1 ', ' b1+', 'b1 et b2', ' b2 '],
        'Salaires et rémunérations' => ['salaire', 'remuneration', 'comptable', 'informaticien', 'commission', 'assistant', 'secretaire', 'secetaire', 'infographiste', ' paie ', 'responsable'],
        'Avances au personnel' => ['avance m.', 'avance mr', '(avance)', 'movia'],
        'Main-d’œuvre, formations et prestations' => ['main d\'oeuvre', 'main d oeuvre', 'formation', 'peintre', 'peinture', 'installation', 'prestation', 'strategie', 'temoignage', 'consultant'],
        'Emballages et étiquettes' => ['boite', 'ettiquette', 'etiquette', 'sachet', 'flacon', 'impression', 'vinyle', 'a clapet', '0ml', ' ml ', '300g', 'emballage', 'pot ', 'papier pain', 'douzaine'],
        'Achats fournisseurs et importations' => ['commande en chine', 'commande du', 'commande de', 'la commande', 'nouvelle commande', 'commandes', 'fournisseur', 'versement', 'transitaire', 'chine'],
        'Matières premières et production' => ['pate', 'huile', 'collagene', 'papaye', 'carotte', 'carrotte', 'fraise', 'savon', 'pommade', 'gel ', 'gel douche', 'creme', 'production', 'couleur', 'white', 'tiatro', 'tiatio', 'serum', 'karite', 'beurre', 'lait', 'scrub', 'srub', 'pousse', 'yaou', 'glycerine', 'parfum', 'formule', 'clarifiant', 'miel', 'gommage', 'snail', 'eponge'],
        'Véhicule et entretien' => ['voiture', 'vidange', 'mutation', 'visite technique', 'lavage', 'crique', 'bache', 'volant', 'pneu', 'garage'],
        'Carburant et transport' => ['carburant', 'essence', 'transport', 'deplacement', 'livraison', 'taxi', 'zem', 'chargement'],
        'Loyers, locaux et aménagements' => ['loyer', 'location', 'magasin', 'bureau', 'burau', 'demarcheur', 'electricite', 'electricte', ' eau ', 'salubrite', 'sarclage', 'climatiseur', 'clim', 'reparation porte', 'menage', 'boutique', 'plafond', 'porte alu', 'quincall', 'grille', 'ctt'],
        'Communication et internet' => ['credit de communication', 'credit ', 'wifi', 'abonnement', 'internet', 'forfait', 'canal box', 'sim '],
        'Marketing et publicité' => ['pub', 'facebook', 'tiktok', 'gagnant', 'jeu', 'habit', 'casquette', 't-shirt', 'tshirt', 'video', 'influence', 'flyer', 'foire', 'communication', 'marketing', 'maeketing'],
        'Frais bancaires et administratifs' => ['demarche enregistrement', 'enregistrement', 'ecobank', 'banque', 'compte entreprise', 'gs1', 'code barre', 'code qr', 'tampon', 'logiciel', 'legiciel'],
        'Matériel et équipement' => ['iphone', 'huawei', 'chargeur', 'pochette', 'ring light', 'treepier', 'tablette', 'pad', 'balance', 'registre', 'classeur', 'marqueur', 'tableau', 'meuble', 'sourie', 'souris', 'incassable', 'machine', 'ordinateur', 'imprimante', 'effaceur', 'lumiere', 'micro', 'tige', 'rallonge', 'ventil', 'armoire', 'chaise', 'table', 'appareil', 'note book', 'porte stylo', 'buble', 'int-apparent'],
    ];

    private const MONTHS = ['janvier' => 1, 'fevrier' => 2, 'mars' => 3, 'avril' => 4, 'mai' => 5, 'juin' => 6, 'juillet' => 7, 'aout' => 8, 'septembre' => 9, 'octobre' => 10, 'novembre' => 11, 'decembre' => 12];

    public static function categories(): array
    {
        return array_merge(array_keys(self::CATEGORIES), [self::OTHER]);
    }

    public static function categoryFor(string $designation, ?string $groupLabel = null): string
    {
        foreach ([$designation, (string) $groupLabel] as $text) {
            $haystack = ' '.Str::lower(Str::ascii($text)).' ';
            if (trim($haystack) === '') {
                continue;
            }
            foreach (self::CATEGORIES as $category => $keywords) {
                foreach ($keywords as $keyword) {
                    if (str_contains($haystack, $keyword)) {
                        return $category;
                    }
                }
            }
        }

        return self::OTHER;
    }

    // ------------------------------------------------------------------
    // Reading the workbook
    // ------------------------------------------------------------------

    /**
     * @return array{months: array<int, array>, lines: array<int, array>, warnings: array<int, string>, total: int, count: int, period_start: string, period_end: string}
     */
    public function parse(string $path, int $defaultYear): array
    {
        $sheets = $this->readWorkbook($path);
        $year = $this->workbookYear($sheets) ?? $defaultYear;
        $months = [];
        $lines = [];
        $warnings = [];

        foreach ($sheets as $sheetName => $rows) {
            $month = self::MONTHS[Str::lower(Str::ascii(trim(preg_replace('/\d+/', '', $sheetName))))] ?? null;
            if (! $month) {
                $warnings[] = 'Feuille « '.$sheetName.' » ignorée : le nom n’est pas un mois.';
                continue;
            }
            $sheet = $this->parseSheet($sheetName, $month, $rows, $year);
            $warnings = array_merge($warnings, $sheet['warnings']);
            if ($sheet['lines'] === []) {
                $warnings[] = 'Feuille « '.$sheetName.' » : aucune dépense trouvée.';
                continue;
            }
            $lines = array_merge($lines, $sheet['lines']);
            $months[] = $sheet['summary'];
        }

        if ($lines === []) {
            throw ValidationException::withMessages(['file' => 'Aucune dépense n’a été trouvée dans ce fichier. Vérifie qu’il contient une feuille par mois avec les colonnes DATE, DESIGNATIONS, P.U, QUANTITE, MONTANT.']);
        }

        $keys = collect($months)->pluck('key')->sort()->values();
        $duplicates = $keys->duplicates();
        if ($duplicates->isNotEmpty()) {
            throw ValidationException::withMessages(['file' => 'Le fichier contient deux feuilles pour le même mois ('.$duplicates->implode(', ').').']);
        }
        usort($months, fn ($a, $b) => strcmp($a['key'], $b['key']));
        $amountLines = array_filter($lines, fn ($line) => ! $line['is_heading']);

        return [
            'months' => $months,
            'lines' => $lines,
            'warnings' => $warnings,
            'total' => (int) array_sum(array_column($amountLines, 'amount')),
            'count' => count($amountLines),
            'period_start' => Carbon::createFromFormat('!Y-m', $keys->first())->startOfMonth()->toDateString(),
            'period_end' => Carbon::createFromFormat('!Y-m', $keys->last())->endOfMonth()->toDateString(),
        ];
    }

    private function parseSheet(string $sheetName, int $month, array $rows, int $year): array
    {
        $monthStart = Carbon::create($year, $month, 1)->startOfDay();
        $warnings = [];
        $lines = [];
        $fileTotal = null;
        $currentDate = null;
        $heading = null;
        $lastAmountIndex = null;
        $rowNumbers = array_keys($rows);

        foreach ($rowNumbers as $position => $rowNumber) {
            $cells = $rows[$rowNumber];
            $dateCell = trim((string) ($cells[1] ?? ''));
            $designation = $this->clean($cells[2] ?? '');
            $unitPrice = $this->clean($cells[3] ?? '');
            $quantity = $this->clean($cells[4] ?? '');
            $amountCell = trim((string) ($cells[5] ?? ''));

            if (Str::startsWith(Str::upper($dateCell), 'TOTAL') || Str::upper($designation) === 'TOTAL') {
                $fileTotal = $this->amount($amountCell);
                break;
            }
            if (Str::upper($dateCell) === 'DATE' || Str::upper($designation) === 'DESIGNATIONS' || ($designation === '' && $amountCell === '')) {
                continue;
            }
            if ($dateCell === '' && $designation !== '' && $amountCell === '' && $lines === [] && $currentDate === null && preg_match('/d[ée]penses/i', $designation)) {
                continue; // Sheet title such as « DEPENSES GLOBALES ».
            }

            $note = null;
            if ($dateCell !== '') {
                [$date, $note] = $this->date($dateCell, $monthStart);
                if ($date) {
                    if ($currentDate === null || ! $date->isSameDay($currentDate)) {
                        $heading = null;
                    }
                    $currentDate = $date;
                } else {
                    $warnings[] = $sheetName.' ligne '.$rowNumber.' : date « '.$dateCell.' » illisible, date précédente conservée.';
                }
            }
            if ($currentDate === null) {
                $currentDate = $monthStart->copy();
                $note = 'Date absente : 1er du mois retenu.';
            }
            if ($note) {
                $warnings[] = $sheetName.' ligne '.$rowNumber.' : '.$note;
            }

            $amount = $this->amount($amountCell);
            if ($amountCell !== '' && $amount === null) {
                $warnings[] = $sheetName.' ligne '.$rowNumber.' : montant « '.$amountCell.' » illisible, ligne gardée comme détail.';
            }
            if ($amount !== null && str_contains($amountCell, "\n")) {
                $note = trim(($note ? $note.' ' : '').'Montant en plusieurs parties : '.preg_replace('/\s*\n\s*/', ' + ', $amountCell).' F.');
                $warnings[] = $sheetName.' ligne '.$rowNumber.' : « '.Str::limit($designation, 50).' » contient plusieurs montants dans la même case ('.preg_replace('/\s*\n\s*/', ' + ', $amountCell).'), additionnés : '.number_format($amount, 0, ',', ' ').' F.';
            }

            if ($amount === null) {
                // A line without amount is either the title of the lines below it, or a detail of the line above.
                $nextHasAmount = $this->nextLineHasAmount($rows, $rowNumbers, $position);
                if ($unitPrice === '' && $nextHasAmount) {
                    $heading = $designation;
                    $lines[] = $this->line($sheetName, $rowNumber, $currentDate, $designation, null, null, $unitPrice, $quantity, 0, true, null);
                    continue;
                }
                if ($lastAmountIndex !== null) {
                    $detail = trim($designation.($unitPrice !== '' && $unitPrice !== '-' ? ' (P.U '.$unitPrice.')' : '').($quantity !== '' && $quantity !== '-' ? ' × '.$quantity : ''));
                    $lines[$lastAmountIndex]['details'] = trim(($lines[$lastAmountIndex]['details'] ? $lines[$lastAmountIndex]['details'].' · ' : '').$detail);
                    continue;
                }
                $lines[] = $this->line($sheetName, $rowNumber, $currentDate, $designation, null, null, $unitPrice, $quantity, 0, true, null);
                continue;
            }

            $groupLabel = $heading && $this->belongsToHeading($designation) ? $heading : null;
            $lines[] = $this->line($sheetName, $rowNumber, $currentDate, $designation !== '' ? $designation : 'Dépense sans désignation', null, $groupLabel ?? $heading, $unitPrice, $quantity, $amount, false, $note, $groupLabel !== null);
            $lastAmountIndex = array_key_last($lines);
        }

        $amountLines = array_filter($lines, fn ($line) => ! $line['is_heading']);
        $total = (int) array_sum(array_column($amountLines, 'amount'));
        if ($fileTotal !== null && $fileTotal !== $total) {
            $warnings[] = $sheetName.' : le TOTAL du fichier ('.number_format($fileTotal, 0, ',', ' ').' F) ne correspond pas à la somme des lignes ('.number_format($total, 0, ',', ' ').' F, écart '.number_format($total - $fileTotal, 0, ',', ' ').' F). La somme des lignes est retenue.';
        }

        return [
            'lines' => $lines,
            'warnings' => $warnings,
            'summary' => [
                'key' => $monthStart->format('Y-m'),
                'label' => ExpenseReportService::MONTHS[$month].' '.$year,
                'sheet' => $sheetName,
                'count' => count($amountLines),
                'total' => $total,
                'file_total' => $fileTotal,
            ],
        ];
    }

    private function line(string $sheet, int $row, Carbon $date, string $designation, ?string $details, ?string $group, string $unitPrice, string $quantity, int $amount, bool $isHeading, ?string $note, bool $describeWithGroup = false): array
    {
        return [
            'sheet_name' => $sheet,
            'source_row' => $row,
            'spent_on' => $date->toDateString(),
            'month_key' => $date->format('Y-m'),
            'designation' => $describeWithGroup ? $designation.' · '.$group : $designation,
            'details' => $details,
            'group_label' => $isHeading ? null : $group,
            'unit_price' => $unitPrice !== '' && $unitPrice !== '-' ? Str::limit($unitPrice, 58, '') : null,
            'quantity' => $quantity !== '' && $quantity !== '-' ? Str::limit($quantity, 58, '') : null,
            'amount' => $amount,
            'is_heading' => $isHeading,
            'category' => $isHeading ? self::categoryFor($designation) : self::categoryFor($designation, $group),
            'note' => $note ? Str::limit($note, 250) : null,
        ];
    }

    /** « Premier versement » means nothing alone: it borrows the title above it. */
    private function belongsToHeading(string $designation): bool
    {
        return (bool) preg_match('/\b(versement|tranche|acompte|solde|reste)\b/iu', Str::ascii($designation));
    }

    /**
     * True when, on the same day, the lines below this one (skipping other
     * untitled lines without price) end on a line with an amount.
     */
    private function nextLineHasAmount(array $rows, array $rowNumbers, int $position): bool
    {
        foreach (array_slice($rowNumbers, $position + 1) as $rowNumber) {
            $cells = $rows[$rowNumber];
            $dateCell = trim((string) ($cells[1] ?? ''));
            if ($dateCell !== '' || Str::upper(trim((string) ($cells[2] ?? ''))) === 'TOTAL') {
                return false; // New day or end of the sheet.
            }
            $designation = trim((string) ($cells[2] ?? ''));
            $amountCell = trim((string) ($cells[5] ?? ''));
            if ($designation === '' && $amountCell === '') {
                continue;
            }
            if ($this->amount($amountCell) !== null) {
                return true;
            }
            if (trim((string) ($cells[3] ?? '')) !== '' && trim((string) ($cells[3] ?? '')) !== '-') {
                return false; // A priced detail line: the title hypothesis does not hold.
            }
        }

        return false;
    }

    /** @return array{0: ?Carbon, 1: ?string} */
    private function date(string $value, Carbon $monthStart): array
    {
        if (preg_match('/^\d+(\.\d+)?$/', $value)) {
            $serial = (int) floor((float) $value);
            if ($serial > 20000 && $serial < 80000) {
                $date = Carbon::create(1899, 12, 30)->addDays($serial)->startOfDay();

                if ($date->isSameMonth($monthStart)) {
                    return [$date, null];
                }
                if ($date->month === $monthStart->month && $date->year !== $monthStart->year && $date->day <= $monthStart->daysInMonth) {
                    $fixed = $date->copy()->year($monthStart->year);

                    return [$fixed, 'date du '.$date->format('d/m/Y').' : faute d’année, corrigée en '.$fixed->format('d/m/Y').'.'];
                }

                return [$date, 'date du '.$date->format('d/m/Y').' hors du mois de la feuille, conservée telle quelle.'];
            }
        }

        if (preg_match('#^(\d{1,2})[/.\-](\d{1,2})[/.\-](\d{2,4})$#', $value, $match)) {
            [$day, $month, $year] = [(int) $match[1], (int) $match[2], (int) $match[3]];
            $year = $year < 100 ? 2000 + $year : $year;
            if ($month < 1 || $month > 12) {
                return [null, null];
            }
            $lastDay = Carbon::create($year, $month, 1)->daysInMonth;
            if ($day >= 1 && $day <= $lastDay) {
                return [Carbon::create($year, $month, $day)->startOfDay(), null];
            }
            $fixed = Carbon::create($year, $month, min(max($day, 1), $lastDay))->startOfDay();

            return [$fixed, 'date « '.$value.' » inexistante, corrigée en '.$fixed->format('d/m/Y').'.'];
        }

        return [null, null];
    }

    /** Whole francs. Several amounts in one cell (one per line) are added up. */
    private function amount(string $value): ?int
    {
        $value = trim(str_replace(["\r\n", "\r"], "\n", $value));
        if ($value === '' || $value === '-') {
            return null;
        }
        $parts = preg_split('/\s*\n\s*|\s*\+\s*/', $value);
        $sum = 0.0;
        foreach ($parts as $part) {
            $part = preg_replace('/[\s\x{00A0}\x{202F}]|F(CFA)?$/iu', '', $part);
            $part = str_replace(',', '.', $part);
            if ($part === '' || ! preg_match('/^-?\d+(\.\d+)?$/', $part)) {
                return null;
            }
            $sum += (float) $part;
        }
        $sum = (int) round($sum);

        return $sum > 0 ? $sum : null;
    }

    private function clean(mixed $value): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $value));
    }

    /** Year shared by most dates of the workbook: one mistyped year cannot move a whole sheet. */
    private function workbookYear(array $sheets): ?int
    {
        $years = [];
        foreach ($sheets as $rows) {
            foreach ($rows as $cells) {
                $value = trim((string) ($cells[1] ?? ''));
                $year = null;
                if (preg_match('/^\d+(\.\d+)?$/', $value) && (int) $value > 20000 && (int) $value < 80000) {
                    $year = (int) Carbon::create(1899, 12, 30)->addDays((int) $value)->year;
                } elseif (preg_match('#^\d{1,2}[/.\-]\d{1,2}[/.\-](\d{4})$#', $value, $match)) {
                    $year = (int) $match[1];
                }
                if ($year) {
                    $years[$year] = ($years[$year] ?? 0) + 1;
                }
            }
        }
        if ($years === []) {
            return null;
        }
        arsort($years);

        return (int) array_key_first($years);
    }

    /** @return array<string, array<int, array<int, string>>> sheet name => row number => column => value */
    private function readWorkbook(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw ValidationException::withMessages(['file' => 'Le serveur ne peut pas lire les fichiers Excel : active l’extension PHP « zip » (cPanel → Sélectionner une version de PHP → Extensions), puis réessaie.']);
        }
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw ValidationException::withMessages(['file' => 'Ce fichier n’est pas un classeur Excel (.xlsx) valide.']);
        }

        try {
            $shared = [];
            $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
            if ($sharedXml !== false) {
                $doc = $this->xml($sharedXml);
                foreach ($doc->si as $si) {
                    $shared[] = $this->richText($si);
                }
            }

            $workbook = $this->xml((string) $zip->getFromName('xl/workbook.xml'));
            $relations = $this->xml((string) $zip->getFromName('xl/_rels/workbook.xml.rels'));
            $targets = [];
            foreach ($relations->Relationship as $relation) {
                $targets[(string) $relation['Id']] = (string) $relation['Target'];
            }

            $sheets = [];
            foreach ($workbook->sheets->sheet as $sheet) {
                $relationId = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
                $target = $targets[$relationId] ?? null;
                if (! $target) {
                    continue;
                }
                $target = ltrim(str_starts_with($target, '/') ? substr($target, 1) : 'xl/'.$target, '/');
                $content = $zip->getFromName($target);
                if ($content === false) {
                    continue;
                }
                $sheets[(string) $sheet['name']] = $this->sheetRows($this->xml($content), $shared);
            }
        } finally {
            $zip->close();
        }

        if ($sheets === []) {
            throw ValidationException::withMessages(['file' => 'Ce classeur ne contient aucune feuille lisible.']);
        }

        return $sheets;
    }

    private function sheetRows(\SimpleXMLElement $sheet, array $shared): array
    {
        $rows = [];
        foreach ($sheet->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $cell) {
                $column = $this->columnIndex((string) $cell['r']);
                if ($column < 1 || $column > 5) {
                    continue;
                }
                $type = (string) $cell['t'];
                $value = match ($type) {
                    's' => $shared[(int) $cell->v] ?? '',
                    'inlineStr' => $this->richText($cell->is),
                    default => isset($cell->v) ? (string) $cell->v : '',
                };
                if ($value !== '') {
                    $cells[$column] = str_replace(["\r\n", "\r"], "\n", $value);
                }
            }
            if ($cells !== []) {
                $rows[(int) $row['r']] = $cells;
            }
        }

        return $rows;
    }

    private function richText(?\SimpleXMLElement $node): string
    {
        if (! $node) {
            return '';
        }
        if (isset($node->t)) {
            $text = (string) $node->t;
        } else {
            $text = '';
            foreach ($node->r as $run) {
                $text .= (string) $run->t;
            }
        }

        return $text;
    }

    private function columnIndex(string $reference): int
    {
        preg_match('/^[A-Z]+/', $reference, $match);
        $index = 0;
        foreach (str_split($match[0] ?? '') as $letter) {
            $index = $index * 26 + (ord($letter) - 64);
        }

        return $index;
    }

    private function xml(string $content): \SimpleXMLElement
    {
        $previous = libxml_use_internal_errors(true);
        try {
            $xml = simplexml_load_string($content, \SimpleXMLElement::class, LIBXML_NONET);
        } finally {
            libxml_use_internal_errors($previous);
        }
        if ($xml === false) {
            throw ValidationException::withMessages(['file' => 'Le classeur Excel est endommagé et ne peut pas être lu.']);
        }

        return $xml;
    }

    // ------------------------------------------------------------------
    // Saving
    // ------------------------------------------------------------------

    /** Months (Y-m) already covered by an active import. */
    public function importedMonths(): Collection
    {
        return DB::table('finance_historical_expenses as e')
            ->join('finance_historical_expense_imports as i', 'i.id', '=', 'e.import_id')
            ->whereNull('i.cancelled_at')
            ->distinct()
            ->pluck('e.month_key');
    }

    public function import(User $actor, array $parsed, string $fileName): object
    {
        $this->authorizeDirector($actor);

        return DB::transaction(function () use ($actor, $parsed, $fileName): object {
            DB::table('finance_historical_expense_imports')->lockForUpdate()->get(['id']);
            $already = $this->importedMonths()->intersect(collect($parsed['lines'])->pluck('month_key')->unique());
            if ($already->isNotEmpty()) {
                $labels = $already->sort()->map(fn ($key) => ExpenseReportService::MONTHS[(int) substr($key, 5, 2)].' '.substr($key, 0, 4));
                throw ValidationException::withMessages(['file' => 'Ces mois sont déjà dans le registre : '.$labels->implode(', ').'. Annule d’abord l’import existant pour les remplacer.']);
            }

            $now = now();
            $importId = DB::table('finance_historical_expense_imports')->insertGetId([
                'reference' => 'TMP-'.Str::random(24),
                'file_name' => Str::limit($fileName, 185, ''),
                'period_start' => $parsed['period_start'],
                'period_end' => $parsed['period_end'],
                'months' => json_encode($parsed['months'], JSON_UNESCAPED_UNICODE),
                'line_count' => $parsed['count'],
                'total_amount' => $parsed['total'],
                'warnings' => json_encode($parsed['warnings'], JSON_UNESCAPED_UNICODE),
                'imported_by' => $actor->id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $reference = sprintf('HIST-%s-%04d', $now->format('Y'), $importId);
            DB::table('finance_historical_expense_imports')->where('id', $importId)->update(['reference' => $reference]);

            foreach (array_chunk($parsed['lines'], 200) as $chunk) {
                DB::table('finance_historical_expenses')->insert(array_map(fn (array $line) => $line + [
                    'import_id' => $importId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $chunk));
            }

            $this->audit($actor, $importId, 'historical_expenses_imported', null, [
                'reference' => $reference,
                'file' => $fileName,
                'period' => $parsed['period_start'].' → '.$parsed['period_end'],
                'lines' => $parsed['count'],
                'total' => $parsed['total'],
            ], 'Import des dépenses payées avant le système (aucun mouvement de caisse créé).');

            return DB::table('finance_historical_expense_imports')->find($importId);
        });
    }

    public function cancel(User $actor, int $importId, string $reason): void
    {
        $this->authorizeDirector($actor);

        DB::transaction(function () use ($actor, $importId, $reason): void {
            $import = DB::table('finance_historical_expense_imports')->lockForUpdate()->find($importId);
            abort_unless($import, 404);
            if ($import->cancelled_at) {
                return;
            }
            DB::table('finance_historical_expense_imports')->where('id', $importId)->update([
                'cancelled_at' => now(), 'cancelled_by' => $actor->id, 'cancel_reason' => Str::limit($reason, 495), 'updated_at' => now(),
            ]);
            $this->audit($actor, $importId, 'historical_expenses_import_cancelled', ['reference' => $import->reference, 'total' => (int) $import->total_amount], ['cancelled' => true], $reason);
        });
    }

    public function updateCategory(User $actor, int $lineId, string $category): void
    {
        $this->authorizeDirector($actor);
        if (! in_array($category, self::categories(), true)) {
            throw ValidationException::withMessages(['category' => 'Nature de dépense inconnue.']);
        }

        DB::transaction(function () use ($actor, $lineId, $category): void {
            $line = DB::table('finance_historical_expenses')->lockForUpdate()->find($lineId);
            abort_unless($line && ! $line->is_heading, 404);
            if ($line->category === $category) {
                return;
            }
            DB::table('finance_historical_expenses')->where('id', $lineId)->update([
                'category' => $category, 'category_updated_by' => $actor->id, 'updated_at' => now(),
            ]);
            $this->audit($actor, (int) $line->import_id, 'historical_expense_category_changed', ['line' => $lineId, 'category' => $line->category], ['line' => $lineId, 'category' => $category], 'Nature corrigée : '.Str::limit($line->designation, 120));
        });
    }

    /** Lines of active imports for the reports (headings excluded). */
    public function reportRows(Carbon $from, Carbon $to): Collection
    {
        try {
            return DB::table('finance_historical_expenses as e')
                ->join('finance_historical_expense_imports as i', 'i.id', '=', 'e.import_id')
                ->whereNull('i.cancelled_at')
                ->where('e.is_heading', false)
                ->whereBetween('e.spent_on', [$from->toDateString(), $to->toDateString()])
                ->orderBy('e.spent_on')->orderBy('e.import_id')->orderBy('e.sheet_name')->orderBy('e.source_row')
                ->get(['e.*', 'i.reference as import_reference']);
        } catch (\Illuminate\Database\QueryException $exception) {
            // Registry not migrated yet: reports keep working with the cash ledger alone.
            report($exception);

            return collect();
        }
    }

    public function canManage(?User $user): bool
    {
        return $user?->isAdmin() ?? false;
    }

    private function authorizeDirector(User $actor): void
    {
        abort_unless($this->canManage($actor), 403, 'Seule la Direction Générale peut modifier le registre historique.');
    }

    private function audit(User $actor, int $importId, string $action, ?array $before, array $after, string $reason): void
    {
        DB::table('finance_audit_events')->insert([
            'subject_type' => 'FinanceHistoricalExpenseImport',
            'subject_id' => $importId,
            'action' => $action,
            'before_values' => $before ? json_encode($before, JSON_UNESCAPED_UNICODE) : null,
            'after_values' => json_encode($after, JSON_UNESCAPED_UNICODE),
            'reason' => Str::limit($reason, 990),
            'user_id' => $actor->id,
            'created_at' => now(),
        ]);
    }
}
