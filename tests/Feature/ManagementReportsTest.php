<?php

namespace Tests\Feature;

use App\Http\Controllers\Finance\ManagementReportController;
use App\Models\User;
use App\Services\Reports\AnnualReportService;
use App\Services\Reports\ExpenseReportService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ManagementReportsTest extends TestCase
{
    private User $director;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        Schema::create('users', function (Blueprint $table): void {
            $table->id(); $table->string('name'); $table->string('email')->unique(); $table->string('password');
            $table->string('user_type'); $table->string('phone')->nullable(); $table->boolean('active')->default(true); $table->timestamps();
        });
        Schema::create('stock_locations', function (Blueprint $table): void {
            $table->id(); $table->string('name'); $table->string('type')->default('shop'); $table->timestamps();
        });
        Schema::create('products', function (Blueprint $table): void {
            $table->id(); $table->string('name'); $table->timestamps();
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->id(); $table->string('status'); $table->boolean('is_wholesale')->default(false);
            $table->integer('subtotal')->default(0); $table->integer('total')->default(0); $table->timestamp('delivered_at')->nullable(); $table->timestamps();
        });
        Schema::create('order_items', function (Blueprint $table): void {
            $table->id(); $table->foreignId('order_id'); $table->foreignId('product_id'); $table->integer('quantity'); $table->integer('price'); $table->timestamps();
        });
        Schema::create('finance_expense_requests', function (Blueprint $table): void {
            $table->id(); $table->string('reference')->nullable(); $table->string('category_name')->nullable(); $table->string('beneficiary')->nullable(); $table->text('description')->nullable(); $table->timestamps();
        });
        Schema::create('finance_expense_payments', function (Blueprint $table): void {
            $table->id(); $table->foreignId('expense_request_id'); $table->integer('amount'); $table->timestamps();
        });
        Schema::create('finance_cash_movements', function (Blueprint $table): void {
            $table->id(); $table->string('entry_number')->nullable(); $table->string('movement_type'); $table->string('from_custody'); $table->string('to_custody');
            $table->integer('amount'); $table->foreignId('stock_location_id')->nullable(); $table->string('source_type')->nullable(); $table->unsignedBigInteger('source_id')->nullable();
            $table->string('source_reference')->nullable(); $table->timestamp('occurred_at'); $table->text('description')->nullable(); $table->foreignId('created_by')->nullable(); $table->timestamps();
        });
        Schema::create('finance_report_exports', function (Blueprint $table): void {
            $table->id(); $table->string('reference'); $table->string('report_type'); $table->json('filters')->nullable(); $table->integer('row_count')->default(0);
            $table->bigInteger('amount_total')->default(0); $table->foreignId('exported_by')->nullable(); $table->timestamp('exported_at')->nullable(); $table->timestamps();
        });

        $this->director = User::query()->forceCreate(['name' => 'Directeur Général', 'email' => 'dg@test.local', 'password' => 'x', 'user_type' => User::ROLE_ADMIN]);
        $this->seedData();
    }

    protected function tearDown(): void
    {
        DB::purge('sqlite');
        parent::tearDown();
    }

    public function test_expense_sheet_lists_every_outflow_and_nets_returns(): void
    {
        $report = app(ExpenseReportService::class)->build(Carbon::create(2027, 1, 1), Carbon::create(2027, 12, 31));

        $this->assertSame(3, $report['count']);
        $this->assertSame(275000, $report['total']);
        $this->assertSame(20000, $report['returns_total']);
        $this->assertSame(255000, $report['net_total']);
        $this->assertSame(['Salaires', 'Carburant', 'Primes de performance'], $report['by_category']->pluck('label')->all());
        $this->assertCount(12, $report['by_month']);
        $this->assertSame(50000, $report['by_month']->firstWhere('key', '2027-03')->amount);
        $this->assertSame('DEP-1', $report['rows']->firstWhere('category', 'Carburant')->reference);
    }

    public function test_date_range_filter_is_applied(): void
    {
        $report = app(ExpenseReportService::class)->build(Carbon::create(2027, 3, 1), Carbon::create(2027, 3, 31));

        $this->assertSame(1, $report['count']);
        $this->assertSame(50000, $report['total']);
        $this->assertCount(1, $report['by_month']);
    }

    public function test_annual_report_uses_audit_revenue_rule_and_ranks_products(): void
    {
        $report = app(AnnualReportService::class)->build(2027);

        // Boutique : total (12 000) ; grossiste : sous-total hors frais (50 000).
        $this->assertSame(62000, $report['revenue']);
        $this->assertSame(12000, $report['shop_revenue']);
        $this->assertSame(50000, $report['wholesale_revenue']);
        $this->assertSame(2, $report['orders']);
        $this->assertSame('Savon noir', $report['products']->first()->name);
        $this->assertSame(25, $report['units']);
        $this->assertSame(12000, $report['months']->firstWhere('month', 2)->revenue);
        $this->assertSame(10000, $report['previous_revenue']);
        $this->assertSame(520.0, $report['growth']);
        $this->assertSame(62000 - 255000, $report['balance']);

        $shopOnly = app(AnnualReportService::class)->build(2027, 'shop');
        $this->assertSame(12000, $shopOnly['revenue']);
    }

    public function test_pdf_and_excel_exports_are_generated_and_logged(): void
    {
        $controller = app(ManagementReportController::class);

        $pdf = $controller->exportAnnual($this->request(['year' => 2027, 'format' => 'pdf']));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertStringContainsString('rapport-general-2027', $pdf->headers->get('content-disposition'));

        $expensesPdf = $controller->exportExpenses($this->request(['year' => 2027, 'format' => 'pdf']));
        $this->assertStringStartsWith('%PDF', $expensesPdf->getContent());

        $excel = $controller->exportExpenses($this->request(['mode' => 'range', 'from' => '2027-01-01', 'to' => '2027-06-30', 'format' => 'xlsx']));
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($excel->getFile()->getPathname()));
        $this->assertSame(4, substr_count((string) $zip->getFromName('xl/workbook.xml'), '<sheet '));
        $this->assertStringContainsString('Carburant', (string) $zip->getFromName('xl/worksheets/sheet4.xml'));
        $zip->close();

        $this->assertSame(['annual_general', 'expenses_global', 'expenses_global'], DB::table('finance_report_exports')->orderBy('id')->pluck('report_type')->all());
    }

    public function test_reports_are_reserved_to_the_director_and_accountant(): void
    {
        $manager = User::query()->forceCreate(['name' => 'Manager', 'email' => 'mng@test.local', 'password' => 'x', 'user_type' => User::ROLE_MANAGER]);
        $request = Request::create('/comptabilite/rapports/rapport-general', 'GET', ['year' => 2027]);
        $request->setUserResolver(fn () => $manager);

        $this->expectException(HttpException::class);
        app(ManagementReportController::class)->annual($request);
    }

    private function request(array $query): Request
    {
        $request = Request::create('/export', 'GET', $query);
        $request->setUserResolver(fn () => $this->director);

        return $request;
    }

    private function seedData(): void
    {
        $shop = DB::table('stock_locations')->insertGetId(['name' => 'Boutique Djagblé', 'type' => 'shop']);
        $soap = DB::table('products')->insertGetId(['name' => 'Savon noir']);
        $cream = DB::table('products')->insertGetId(['name' => 'Pommade karité']);

        $order = fn (bool $wholesale, int $subtotal, int $total, string $date, string $status = 'delivered') => DB::table('orders')->insertGetId([
            'status' => $status, 'is_wholesale' => $wholesale, 'subtotal' => $subtotal, 'total' => $total, 'delivered_at' => $date,
        ]);
        $shopOrder = $order(false, 10000, 12000, '2027-02-10 10:00:00');
        $wholesaleOrder = $order(true, 50000, 53000, '2027-05-04 10:00:00');
        $order(false, 9999, 9999, '2027-06-01 10:00:00', 'canceled');
        $order(false, 10000, 10000, '2026-08-01 10:00:00');
        DB::table('order_items')->insert([
            ['order_id' => $shopOrder, 'product_id' => $soap, 'quantity' => 5, 'price' => 1000],
            ['order_id' => $shopOrder, 'product_id' => $cream, 'quantity' => 2, 'price' => 2500],
            ['order_id' => $wholesaleOrder, 'product_id' => $soap, 'quantity' => 18, 'price' => 2500],
        ]);

        $request = DB::table('finance_expense_requests')->insertGetId(['reference' => 'DEP-1', 'category_name' => 'Carburant', 'beneficiary' => 'Station Total', 'description' => 'Carburant des motos']);
        $payment = DB::table('finance_expense_payments')->insertGetId(['expense_request_id' => $request, 'amount' => 50000]);
        $movement = fn (array $values) => DB::table('finance_cash_movements')->insert($values + ['entry_number' => 'ECR-'.uniqid(), 'created_by' => $this->director->id]);
        $movement(['movement_type' => 'expense_payment', 'from_custody' => 'general_cash', 'to_custody' => 'external', 'amount' => 50000, 'source_type' => 'expense_payment', 'source_id' => $payment, 'occurred_at' => '2027-03-02 09:00:00', 'stock_location_id' => $shop]);
        $movement(['movement_type' => 'salary_payment', 'from_custody' => 'general_cash', 'to_custody' => 'external', 'amount' => 200000, 'occurred_at' => '2027-04-30 18:00:00']);
        $movement(['movement_type' => 'expense_payment', 'from_custody' => 'general_cash', 'to_custody' => 'external', 'amount' => 25000, 'source_type' => 'employee_daily_bonus_payout', 'occurred_at' => '2027-07-15 18:00:00']);
        $movement(['movement_type' => 'salary_advance_reversal', 'from_custody' => 'external', 'to_custody' => 'general_cash', 'amount' => 20000, 'occurred_at' => '2027-05-02 09:00:00']);
        $movement(['movement_type' => 'sale_cash_received', 'from_custody' => 'external', 'to_custody' => 'shop', 'amount' => 12000, 'occurred_at' => '2027-02-10 10:00:00']);
        $movement(['movement_type' => 'remittance_handover', 'from_custody' => 'shop', 'to_custody' => 'transit', 'amount' => 12000, 'occurred_at' => '2027-02-11 10:00:00']);
        $movement(['movement_type' => 'salary_payment', 'from_custody' => 'general_cash', 'to_custody' => 'external', 'amount' => 999, 'occurred_at' => '2026-12-31 18:00:00']);
    }
}
