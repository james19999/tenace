<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\FinanceCashClosureService;
use App\Services\FinanceCashLedgerService;
use App\Services\FinanceDisbursementCashService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class DisbursementCashTest extends TestCase
{
    private User $director;

    private User $cashier;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
        Carbon::setTestNow('2026-12-19 09:00:00');

        Schema::create('users', function (Blueprint $table): void {
            $table->id(); $table->string('name'); $table->string('email')->unique(); $table->string('password');
            $table->string('user_type'); $table->boolean('active')->default(true); $table->timestamps();
        });
        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary(); $table->string('type'); $table->morphs('notifiable'); $table->text('data');
            $table->timestamp('read_at')->nullable(); $table->timestamps();
        });
        Schema::create('finance_cash_locks', fn (Blueprint $table) => $table->string('lock_key', 80)->primary() && $table->timestamps());
        Schema::create('finance_cash_closures', function (Blueprint $table): void {
            $table->id(); $table->string('custody', 24)->default('general_cash'); $table->date('closing_date');
            $table->bigInteger('theoretical_amount')->default(0); $table->bigInteger('counted_amount')->default(0);
            $table->bigInteger('variance_amount')->default(0); $table->json('denominations')->nullable();
            $table->string('status', 24); $table->text('count_note')->nullable(); $table->text('resolution_note')->nullable();
            $table->unsignedBigInteger('counted_by')->nullable(); $table->timestamp('counted_at')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable(); $table->timestamp('reviewed_at')->nullable(); $table->timestamps();
            $table->unique(['custody', 'closing_date']);
        });
        Schema::create('finance_cash_movements', function (Blueprint $table): void {
            $table->id(); $table->string('entry_number', 48)->unique(); $table->string('movement_type', 40);
            $table->string('from_custody', 24); $table->string('to_custody', 24); $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('stock_location_id')->nullable(); $table->unsignedBigInteger('remittance_id')->nullable();
            $table->string('source_type', 64)->nullable(); $table->unsignedBigInteger('source_id')->nullable();
            $table->string('source_key', 160)->nullable()->unique(); $table->string('source_reference', 120)->nullable();
            $table->dateTime('occurred_at'); $table->text('description')->nullable(); $table->json('metadata')->nullable();
            $table->unsignedBigInteger('created_by')->nullable(); $table->timestamps();
        });
        Schema::create('finance_cash_compartments', function (Blueprint $table): void {
            $table->id(); $table->string('key', 48)->unique(); $table->string('name', 120); $table->string('description', 255);
            $table->unsignedTinyInteger('percentage')->default(0); $table->timestamps();
        });
        Schema::create('finance_cash_compartment_entries', function (Blueprint $table): void {
            $table->id(); $table->unsignedBigInteger('compartment_id'); $table->unsignedBigInteger('cash_movement_id')->nullable();
            $table->string('entry_type', 24); $table->unsignedBigInteger('amount'); $table->unsignedTinyInteger('percentage_snapshot')->nullable();
            $table->string('source_key', 140)->unique(); $table->string('description', 255)->nullable(); $table->timestamp('occurred_at');
            $table->unsignedBigInteger('created_by')->nullable(); $table->timestamps();
        });
        Schema::create('finance_expense_payments', fn (Blueprint $table) => $table->id() && $table->unsignedBigInteger('expense_request_id'));
        Schema::create('finance_expense_requests', function (Blueprint $table): void {
            $table->id(); $table->unsignedBigInteger('compartment_id')->nullable(); $table->string('status')->nullable();
            $table->unsignedBigInteger('amount')->default(0); $table->unsignedBigInteger('paid_amount')->default(0);
        });
        Schema::create('finance_general_cash_settings', function (Blueprint $table): void {
            $table->id(); $table->unsignedBigInteger('cashier_user_id')->nullable(); $table->unsignedBigInteger('updated_by')->nullable(); $table->timestamps();
        });
        Schema::create('finance_audit_events', function (Blueprint $table): void {
            $table->id(); $table->string('subject_type', 80); $table->unsignedBigInteger('subject_id'); $table->string('action', 64);
            $table->json('before_values')->nullable(); $table->json('after_values')->nullable(); $table->text('reason')->nullable();
            $table->unsignedBigInteger('user_id')->nullable(); $table->timestamp('created_at')->nullable();
        });
        Schema::create('finance_disbursement_requests', function (Blueprint $table): void {
            $table->id(); $table->string('reference', 32)->unique(); $table->unsignedBigInteger('amount'); $table->text('reason');
            $table->string('status', 16)->default('pending'); $table->unsignedBigInteger('requested_by');
            $table->unsignedBigInteger('decided_by')->nullable(); $table->timestamp('decided_at')->nullable();
            $table->unsignedBigInteger('approved_amount')->nullable(); $table->text('decision_note')->nullable();
            $table->unsignedBigInteger('cash_movement_id')->nullable(); $table->timestamps();
        });
        DB::table('finance_cash_compartments')->insert([
            ['key' => 'exploitation', 'name' => 'Exploitation', 'description' => 'Charges', 'percentage' => 60],
            ['key' => 'reserves_benefices', 'name' => 'Réserves', 'description' => 'Épargne', 'percentage' => 40],
        ]);

        $this->director = $this->user('Directeur Général', User::ROLE_ADMIN);
        $this->cashier = $this->user('Caissière', User::ROLE_SECRETARY);
        DB::table('finance_general_cash_settings')->insert(['id' => 1, 'cashier_user_id' => $this->cashier->id]);

        // 1 000 000 F received from a shop: allocated 60/40 between the compartments.
        $this->ledger()->record([
            'movement_type' => 'sale_cash_received', 'from_custody' => 'external', 'to_custody' => 'general_cash', 'amount' => 1000000,
            'source_type' => 'test', 'source_key' => 'seed', 'occurred_at' => now()->subDay(), 'created_by' => $this->director->id,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        DB::purge('sqlite');
        parent::tearDown();
    }

    public function test_director_funds_the_sub_cash_and_payments_leave_from_it_only(): void
    {
        $service = app(FinanceDisbursementCashService::class);
        $entriesBefore = DB::table('finance_cash_compartment_entries')->count();

        $service->fund($this->director, 300000, 'Semaine 51');
        $this->assertSame(700000, $this->ledger()->balance('general_cash'));
        $this->assertSame(300000, $this->ledger()->balance('disbursement_cash'));
        $this->assertSame(1000000, $this->ledger()->headOfficeBalance());
        $this->assertSame($entriesBefore, DB::table('finance_cash_compartment_entries')->count(), 'An internal transfer is neither a receipt nor an expense.');
        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', $this->cashier->id)->count());

        $this->pay(120000);
        $this->assertSame(180000, $this->ledger()->balance('disbursement_cash'));
        $this->assertSame(700000, $this->ledger()->balance('general_cash'), 'The general cash is untouched by payments.');
        $this->assertSame(120000, (int) DB::table('finance_cash_compartment_entries')->where('entry_type', 'expense')->sum('amount'));

        try {
            $this->pay(500000);
            $this->fail('A payment above the sub cash balance must be refused.');
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first();
            $this->assertStringContainsString('sous-caisse générale est insuffisant', $message);
            $this->assertStringContainsString('approvisionnement au DG', $message);
        }

        // Money returned by a staff member goes back to the sub cash and to its compartment.
        $this->ledger()->record([
            'movement_type' => 'staff_advance_repaid', 'from_custody' => 'external', 'to_custody' => FinanceCashLedgerService::DISBURSEMENT,
            'amount' => 20000, 'source_type' => 'test', 'source_key' => 'repaid-1', 'occurred_at' => now()->addMinute(), 'created_by' => $this->director->id,
        ]);
        $this->assertSame(200000, $this->ledger()->balance('disbursement_cash'));

        $service->takeBack($this->director, 50000, 'Reste non utilisé');
        $this->assertSame(150000, $this->ledger()->balance('disbursement_cash'));
        $this->assertSame(750000, $this->ledger()->balance('general_cash'));
    }

    public function test_cashier_cannot_move_money_but_asks_the_director_who_approves_or_rejects(): void
    {
        $service = app(FinanceDisbursementCashService::class);
        foreach ([fn () => $service->fund($this->cashier, 1000, null), fn () => $service->takeBack($this->cashier, 1000, 'x')] as $forbidden) {
            try {
                $forbidden();
                $this->fail('Only the DG moves money between the tills.');
            } catch (HttpException $exception) {
                $this->assertSame(403, $exception->getStatusCode());
            }
        }

        $first = $service->requestFunding($this->cashier, 250000, 'Salaires de décembre');
        $this->assertSame('pending', $first->status);
        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', $this->director->id)->count());

        // The DG may grant a different amount; the transfer is made at once.
        $approved = $service->approve($this->director, $first->id, 200000, 'Le reste la semaine prochaine');
        $this->assertSame('approved', $approved->status);
        $this->assertSame(200000, (int) $approved->approved_amount);
        $this->assertSame(200000, $this->ledger()->balance('disbursement_cash'));
        $this->assertSame(800000, $this->ledger()->balance('general_cash'));
        $this->assertNotNull($approved->cash_movement_id);

        try {
            $service->approve($this->director, $first->id, null, null);
            $this->fail('A request is decided only once.');
        } catch (ValidationException) {
            $this->assertSame(200000, $this->ledger()->balance('disbursement_cash'));
        }

        $second = $service->requestFunding($this->cashier, 90000, 'Fournisseur');
        $service->reject($this->director, $second->id, 'Facture pas encore validée');
        $this->assertSame('rejected', DB::table('finance_disbursement_requests')->find($second->id)->status);
        $this->assertSame(200000, $this->ledger()->balance('disbursement_cash'));

        $third = $service->requestFunding($this->cashier, 10000, 'Petites dépenses');
        $service->cancel($this->cashier, $third->id);
        $this->assertSame('cancelled', DB::table('finance_disbursement_requests')->find($third->id)->status);

        // The DG cannot take more than the general cash holds.
        try {
            $service->fund($this->director, 900000, null);
            $this->fail('The general cash cannot go negative.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('La caisse générale ne contient que 800 000 F', collect($exception->errors())->flatten()->first());
        }
    }

    public function test_sub_cash_count_by_the_cashier_waits_for_the_director_when_there_is_a_variance(): void
    {
        app(FinanceDisbursementCashService::class)->fund($this->director, 100000, null);
        $closures = app(FinanceCashClosureService::class);
        Carbon::setTestNow('2026-12-19 18:00:00');

        try {
            $closures->count(now()->toDateString(), 100000, $this->cashier, null, null, FinanceCashLedgerService::GENERAL);
            $this->fail('The cashier does not count the general cash.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $closure = $closures->count(now()->toDateString(), 98000, $this->cashier, null, 'Monnaie manquante', FinanceCashLedgerService::DISBURSEMENT);
        $this->assertSame('awaiting_review', $closure->status);
        $this->assertSame(-2000, (int) $closure->variance_amount);
        $this->assertSame(100000, $this->ledger()->balance('disbursement_cash'), 'Nothing is booked before the DG validates.');

        // While the count waits, sub cash payments that day are held; the general cash keeps working.
        try {
            $this->pay(1000);
            $this->fail('Payments wait for the DG to validate the count.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('attend le contrôle du DG', collect($exception->errors())->flatten()->first());
        }
        $this->ledger()->record([
            'movement_type' => 'sale_cash_received', 'from_custody' => 'external', 'to_custody' => 'general_cash', 'amount' => 5000,
            'source_type' => 'test', 'source_key' => 'shop-2', 'occurred_at' => now(), 'created_by' => $this->director->id,
        ]);
        $this->assertSame(905000, $this->ledger()->balance('general_cash'));

        Carbon::setTestNow('2026-12-19 18:30:00');
        $closures->review($closure, $this->director, 'approved', 'Manquant accepté');
        $this->assertSame(98000, $this->ledger()->balance('disbursement_cash'));

        // The general cash has its own count for the same day.
        $general = $closures->count(now()->toDateString(), 905000, $this->director, null, null, FinanceCashLedgerService::GENERAL);
        $this->assertSame('closed', $general->status);
        $this->assertSame(0, (int) $general->variance_amount);

        Carbon::setTestNow('2026-12-19 19:00:00');
        $this->pay(8000);
        $this->assertSame(90000, $this->ledger()->balance('disbursement_cash'));
    }

    private function pay(int $amount): void
    {
        static $sequence = 0;
        $sequence++;
        $this->ledger()->record([
            'movement_type' => 'expense_payment', 'from_custody' => FinanceCashLedgerService::DISBURSEMENT, 'to_custody' => 'external',
            'amount' => $amount, 'source_type' => 'test_payment', 'source_key' => 'pay-'.$sequence.'-'.uniqid(),
            'occurred_at' => now(), 'created_by' => $this->cashier->id,
        ], 'exploitation');
    }

    private function ledger(): FinanceCashLedgerService
    {
        return app(FinanceCashLedgerService::class);
    }

    private function user(string $name, string $type): User
    {
        return User::query()->forceCreate([
            'name' => $name, 'email' => uniqid('u').'@example.test', 'password' => 'x', 'user_type' => $type, 'active' => true,
        ]);
    }
}
