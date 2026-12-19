<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Reports\ExpenseReportService;
use App\Services\Reports\HistoricalExpenseImportService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;
use ZipArchive;

class HistoricalExpenseImportTest extends TestCase
{
    private User $director;

    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        Schema::create('users', function (Blueprint $table): void {
            $table->id(); $table->string('name'); $table->string('email')->unique(); $table->string('password');
            $table->string('user_type'); $table->boolean('active')->default(true); $table->timestamps();
        });
        Schema::create('stock_locations', fn (Blueprint $table) => $table->id() && $table->string('name'));
        Schema::create('finance_expense_requests', function (Blueprint $table): void {
            $table->id(); $table->string('reference')->nullable(); $table->string('category_name')->nullable(); $table->string('beneficiary')->nullable(); $table->text('description')->nullable();
        });
        Schema::create('finance_expense_payments', fn (Blueprint $table) => $table->id() && $table->unsignedBigInteger('expense_request_id'));
        Schema::create('finance_cash_movements', function (Blueprint $table): void {
            $table->id(); $table->string('entry_number')->nullable(); $table->string('movement_type'); $table->string('from_custody'); $table->string('to_custody');
            $table->integer('amount'); $table->unsignedBigInteger('stock_location_id')->nullable(); $table->string('source_type')->nullable(); $table->unsignedBigInteger('source_id')->nullable();
            $table->string('source_reference')->nullable(); $table->timestamp('occurred_at'); $table->text('description')->nullable(); $table->unsignedBigInteger('created_by')->nullable(); $table->timestamps();
        });
        Schema::create('finance_audit_events', function (Blueprint $table): void {
            $table->id(); $table->string('subject_type'); $table->unsignedBigInteger('subject_id'); $table->string('action');
            $table->json('before_values')->nullable(); $table->json('after_values')->nullable(); $table->text('reason')->nullable();
            $table->unsignedBigInteger('user_id')->nullable(); $table->timestamp('created_at')->nullable();
        });
        (require database_path('migrations/2026_12_19_000001_create_finance_historical_expenses_tables.php'))->up();

        $this->director = User::query()->forceCreate(['name' => 'Directeur Général', 'email' => 'dg@test.local', 'password' => 'x', 'user_type' => User::ROLE_ADMIN]);
        $this->file = $this->workbook([
            'Janvier' => [
                ['DEPENSES GLOBALES'],
                ['DATE', 'DESIGNATIONS', 'P.U', 'QUANTITE', 'MONTANT'],
                [46027, 'Régistre 600P', 6000, 1, 6000],
                [null, 'Carburant', '-', '-', 10000],
                [46028, 'Commande du Savon White Pain 250g', '-', "1ere versement\n2eme versement", "395628\n395628"],
                [null, 'Mutation voiture', 50000, '-', 147000],
                [null, 'TVM', 30000, '-'],
                [null, 'Assurance', 50000, '-'],
                ['TOTAL', '-', '-', '-', 371628],
            ],
            'Février' => [
                ['DATE', 'DESIGNATIONS', 'P.U', 'QUANTITE', 'MONTANT'],
                [46058, 'Salaires du Mois de Janvier'],
                [null, 'EGA ELIAS (Assistant)', '-', '-', 70000],
                [null, 'Glacio', '-', '-', 20000],
                ['30/02/2026', 'Pommade Carotte', '15 C', '-', 450000],
                [46081, 'Nouvelle commande en chine de 10000 pièces'],
                [null, 'Premier versement', null, null, 458774],
                [null, 'Habits', null, 24, 170000],
                [null, 'Casquettes', null, 24],
                ['TOTAL', null, null, null, 1168774],
            ],
            'Mai' => [
                [45792, 'PUB TIKTOK', null, null, 100000], // 15/05/2025: wrong year in the file
            ],
        ]);
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
        Carbon::setTestNow();
        DB::purge('sqlite');
        parent::tearDown();
    }

    public function test_workbook_is_read_with_the_agreed_corrections(): void
    {
        $parsed = app(HistoricalExpenseImportService::class)->parse($this->file, 2026);
        $lines = collect($parsed['lines']);
        $amountLines = $lines->where('is_heading', false);

        // Janvier: two amounts in one cell are added, the TOTAL of the file is reported but not trusted.
        $january = collect($parsed['months'])->firstWhere('key', '2026-01');
        $this->assertSame(6000 + 10000 + 791256 + 147000, $january['total']);
        $this->assertSame(371628, $january['file_total']);
        $this->assertSame(791256, $amountLines->firstWhere('designation', 'Commande du Savon White Pain 250g')['amount']);

        // Lines without amount become details of the line above, never a second amount.
        $mutation = $amountLines->firstWhere('designation', 'Mutation voiture');
        $this->assertSame(147000, $mutation['amount']);
        $this->assertStringContainsString('TVM (P.U 30000)', $mutation['details']);
        $this->assertStringContainsString('Assurance', $mutation['details']);
        $this->assertSame('Casquettes × 24', $amountLines->firstWhere('designation', 'Habits')['details']);

        // Dates: carried down from the first line of the day; 30/02 → 28/02; wrong year fixed.
        $this->assertSame('2026-01-05', $amountLines->firstWhere('designation', 'Carburant')['spent_on']);
        $this->assertSame('2026-02-28', $amountLines->firstWhere('designation', 'Pommade Carotte')['spent_on']);
        $this->assertSame('2026-05-15', $amountLines->firstWhere('designation', 'PUB TIKTOK')['spent_on']);

        // Titles of groups are kept without amount and give their meaning to « Premier versement ».
        $this->assertTrue($lines->firstWhere('designation', 'Salaires du Mois de Janvier')['is_heading']);
        $this->assertSame('Salaires et rémunérations', $amountLines->firstWhere('designation', 'Glacio')['category']);
        $versement = $amountLines->first(fn ($line) => str_starts_with($line['designation'], 'Premier versement'));
        $this->assertSame('Premier versement · Nouvelle commande en chine de 10000 pièces', $versement['designation']);
        $this->assertSame('Achats fournisseurs et importations', $versement['category']);

        $this->assertSame(954256 + 1168774 + 100000, $parsed['total']);
        $this->assertSame(['2026-01', '2026-02', '2026-05'], collect($parsed['months'])->pluck('key')->all());
        $warnings = implode("\n", $parsed['warnings']);
        $this->assertStringContainsString('plusieurs montants', $warnings);
        $this->assertStringContainsString('corrigée en 28/02/2026', $warnings);
        $this->assertStringContainsString('corrigée en 15/05/2026', $warnings);
    }

    public function test_import_feeds_the_reports_without_touching_the_general_cash(): void
    {
        DB::table('finance_cash_movements')->insert([
            'movement_type' => 'salary_payment', 'from_custody' => 'general_cash', 'to_custody' => 'external',
            'amount' => 50000, 'occurred_at' => '2026-11-25 10:00:00', 'description' => 'Salaire novembre',
        ]);
        $service = app(HistoricalExpenseImportService::class);
        $parsed = $service->parse($this->file, 2026);
        $import = $service->import($this->director, $parsed, 'Depenses Global.xlsx');

        $this->assertSame(1, DB::table('finance_cash_movements')->count(), 'No cash movement may be created.');
        $this->assertSame(2223030, (int) $import->total_amount);

        $report = app(ExpenseReportService::class)->build(Carbon::create(2026, 1, 1), Carbon::create(2026, 12, 31));
        $this->assertSame(2223030 + 50000, $report['total']);
        $this->assertSame(2223030, $report['historical_total']);
        $this->assertSame(954256, $report['by_month']->firstWhere('key', '2026-01')->amount);
        $this->assertSame(50000, $report['by_month']->firstWhere('key', '2026-11')->amount);
        $this->assertTrue($report['rows']->first()->historical);

        // A shop filter shows only that shop's cash outflows.
        $this->assertSame(0, app(ExpenseReportService::class)->build(Carbon::create(2026, 1, 1), Carbon::create(2026, 12, 31), 99)['total']);

        // The same months cannot be imported twice.
        try {
            $service->import($this->director, $parsed, 'encore.xlsx');
            $this->fail('A month already in the registry must be refused.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('Janvier 2026', collect($exception->errors())->flatten()->first());
        }

        // The DG can fix a category, and cancel the whole import.
        $line = DB::table('finance_historical_expenses')->where('designation', 'Régistre 600P')->first();
        $service->updateCategory($this->director, $line->id, 'Autres dépenses');
        $this->assertSame('Autres dépenses', DB::table('finance_historical_expenses')->find($line->id)->category);

        $service->cancel($this->director, (int) $import->id, 'Mauvais fichier envoyé');
        $this->assertSame(50000, app(ExpenseReportService::class)->build(Carbon::create(2026, 1, 1), Carbon::create(2026, 12, 31))['total']);
        $this->assertSame(1, DB::table('finance_cash_movements')->count());
        $this->assertDatabaseHas('finance_audit_events', ['action' => 'historical_expenses_imported']);
        $this->assertDatabaseHas('finance_audit_events', ['action' => 'historical_expenses_import_cancelled', 'reason' => 'Mauvais fichier envoyé']);

        // After cancelling, the file can be imported again.
        $again = $service->import($this->director, $parsed, 'Depenses Global.xlsx');
        $this->assertNotSame($import->reference, $again->reference);
    }

    public function test_only_the_director_can_import(): void
    {
        $accountant = User::query()->forceCreate(['name' => 'Comptable', 'email' => 'cpt@test.local', 'password' => 'x', 'user_type' => User::ROLE_ACCOUNTANT]);
        $service = app(HistoricalExpenseImportService::class);

        $this->expectException(HttpException::class);
        $service->import($accountant, $service->parse($this->file, 2026), 'x.xlsx');
    }

    /** Minimal .xlsx: inline strings and numbers, one sheet per month. */
    private function workbook(array $sheets): string
    {
        $path = tempnam(sys_get_temp_dir(), 'hist').'.xlsx';
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
        $sheetTags = '';
        $relations = '';
        $index = 0;
        foreach ($sheets as $name => $rows) {
            $index++;
            $sheetTags .= '<sheet name="'.htmlspecialchars($name).'" sheetId="'.$index.'" r:id="rId'.$index.'"/>';
            $relations .= '<Relationship Id="rId'.$index.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$index.'.xml"/>';
            $xml = '';
            foreach ($rows as $rowIndex => $cells) {
                $xml .= '<row r="'.($rowIndex + 1).'">';
                foreach (array_values($cells) as $column => $value) {
                    if ($value === null) {
                        continue;
                    }
                    $reference = chr(65 + $column).($rowIndex + 1);
                    $xml .= is_int($value)
                        ? '<c r="'.$reference.'"><v>'.$value.'</v></c>'
                        : '<c r="'.$reference.'" t="inlineStr"><is><t>'.htmlspecialchars((string) $value).'</t></is></c>';
                }
                $xml .= '</row>';
            }
            $zip->addFromString('xl/worksheets/sheet'.$index.'.xml', '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$xml.'</sheetData></worksheet>');
        }
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>'.$sheetTags.'</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$relations.'</Relationships>');
        $zip->close();

        return $path;
    }
}
