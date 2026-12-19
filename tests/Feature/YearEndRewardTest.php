<?php

namespace Tests\Feature;

use App\Http\Controllers\EmployeeMysteryBoxController;
use App\Models\User;
use App\Models\YearEndReward;
use App\Services\YearEndRewardService;
use App\Support\YearEndRewardCatalog as Catalog;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class YearEndRewardTest extends TestCase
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
            $table->string('user_type'); $table->string('phone')->nullable(); $table->string('adresse')->nullable();
            $table->boolean('active')->default(true); $table->timestamps();
        });
        (require database_path('migrations/2026_10_31_000003_create_employee_profiles_table.php'))->up();
        (require database_path('migrations/2026_12_03_000003_create_employee_mystery_box_opens.php'))->up();
        (require database_path('migrations/2026_12_17_000001_create_year_end_rewards_tables.php'))->up();
        (require database_path('migrations/2026_12_17_000002_add_salary_unlock_to_year_end_reward_settings.php'))->up();
        Schema::create('finance_cash_locks', function (Blueprint $table): void {
            $table->string('lock_key', 80)->primary(); $table->timestamps();
        });
        Schema::create('finance_cash_closures', function (Blueprint $table): void {
            $table->id(); $table->date('closing_date'); $table->string('status', 24); $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable(); $table->timestamps();
        });
        Schema::create('finance_cash_movements', function (Blueprint $table): void {
            $table->id(); $table->string('entry_number', 48)->unique(); $table->string('movement_type', 32);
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
            $table->id(); $table->string('category_name')->nullable(); $table->string('beneficiary')->nullable();
            $table->string('reference')->nullable(); $table->text('description')->nullable();
        });
        Schema::create('stock_locations', fn (Blueprint $table) => $table->id() && $table->string('name'));
        DB::table('finance_cash_compartments')->insert(['key' => 'exploitation', 'name' => 'Exploitation', 'description' => 'Charges', 'percentage' => 100]);
        $this->fundDisbursementCash(1000000);

        $this->director = $this->user('Directeur Général', User::ROLE_ADMIN);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        DB::purge('sqlite');
        parent::tearDown();
    }

    public function test_category_is_derived_from_the_professional_profile(): void
    {
        $this->assertSame(Catalog::COURIER, Catalog::categoryFor($this->user('Livreur', User::ROLE_LIVREUR)));
        $this->assertNull(Catalog::categoryFor($this->user('Ancien livreur', User::ROLE_LIVREUR, false)));
        $this->assertSame(Catalog::SECRETARY, Catalog::categoryFor($this->user('Secrétaire', User::ROLE_SECRETARY)));
        $this->assertSame(Catalog::COMMERCIAL, Catalog::categoryFor($this->user('Commercial', User::ROLE_COMMERCIAL_MANAGER)));
        $this->assertSame(Catalog::COMMERCIAL, Catalog::categoryFor($this->user('Grossiste', User::ROLE_WHOLESALER)));
        $this->assertSame(Catalog::SHOP_MANAGER, Catalog::categoryFor($this->user('Resp boutique', User::ROLE_MANAGER)));
        $this->assertSame(Catalog::BIG_MANAGER, Catalog::categoryFor($this->user('Big', User::ROLE_MANAGER, true, 'BIG Manager')));
        $this->assertNull(Catalog::categoryFor($this->user('Vendeur', User::ROLE_SALES)));
    }

    public function test_generation_applies_the_official_scale_once(): void
    {
        $courier = $this->user('Livreur', User::ROLE_LIVREUR);
        $secretary = $this->user('Secrétaire', User::ROLE_SECRETARY);
        $commercial = $this->user('Commercial', User::ROLE_COMMERCIAL_MANAGER);
        $manager = $this->user('Resp boutique', User::ROLE_MANAGER);
        $big = $this->user('Big', User::ROLE_MANAGER, true, 'Big manager');
        $this->user('Vendeur', User::ROLE_SALES);
        $this->user('Ancien livreur', User::ROLE_LIVREUR, false);

        $service = app(YearEndRewardService::class);
        $this->assertSame(5, $service->generateFromScale($this->director));
        $this->assertSame(0, $service->generateFromScale($this->director));

        $this->assertReward($courier, Catalog::COURIER, 5000, food: true, retreat: false);
        $this->assertReward($secretary, Catalog::SECRETARY, 10000, food: true, retreat: false);
        $this->assertReward($commercial, Catalog::COMMERCIAL, 100000, food: false, retreat: true);
        $this->assertReward($manager, Catalog::SHOP_MANAGER, 0, food: false, retreat: true);
        $this->assertReward($big, Catalog::BIG_MANAGER, 0, food: false, retreat: true);
        $this->assertSame(5, DB::table('year_end_reward_events')->where('action', 'reward_generated')->count());
    }

    public function test_shop_managers_and_big_manager_cannot_receive_a_second_envelope(): void
    {
        $manager = $this->user('Resp boutique', User::ROLE_MANAGER);
        $service = app(YearEndRewardService::class);
        $service->generateFromScale($this->director);

        $this->expectException(ValidationException::class);
        $service->update($this->director, $service->rewardFor($manager), $this->form(Catalog::SHOP_MANAGER, 50000, retreat: true));
    }

    public function test_hand_over_requires_validation_and_is_recorded(): void
    {
        $courier = $this->user('Livreur', User::ROLE_LIVREUR);
        $service = app(YearEndRewardService::class);
        $service->generateFromScale($this->director);
        $reward = $service->rewardFor($courier);

        try {
            $service->confirm($this->director, $reward, 'envelope');
            $this->fail('A non validated reward must not be handed over.');
        } catch (ValidationException) {
        }

        $service->validate($this->director, $reward);
        $service->confirm($this->director, $reward, 'envelope', 'Remis au siège');
        $reward->refresh();

        $this->assertNotNull($reward->envelope_delivered_at);
        $this->assertSame($this->director->id, (int) $reward->envelope_delivered_by);
        $statuses = collect($service->elements($reward))->pluck('status', 'key');
        $this->assertSame('done', $statuses['envelope']);
        $this->assertSame('validated', $statuses['food']);
        $this->assertDatabaseHas('year_end_reward_events', ['action' => 'envelope_confirmed', 'reason' => 'Remis au siège']);

        $this->expectException(ValidationException::class);
        $service->confirm($this->director, $reward, 'envelope');
    }

    public function test_delegate_can_confirm_but_cannot_modify_or_validate(): void
    {
        $courier = $this->user('Livreur', User::ROLE_LIVREUR);
        $delegate = $this->user('Comptable mandaté', User::ROLE_ACCOUNTANT);
        $service = app(YearEndRewardService::class);
        $service->saveSettings($this->director, ['reveal_at' => '2026-12-31 00:00', 'delegate_user_ids' => [$delegate->id], 'practical_info' => null]);
        $service = app(YearEndRewardService::class);
        $service->generateFromScale($this->director);
        $reward = $service->rewardFor($courier);
        $service->validate($this->director, $reward);

        $this->assertTrue($service->canView($delegate));
        $this->assertFalse($service->canManage($delegate));
        $service->confirm($delegate, $reward, 'food');
        $this->assertNotNull($reward->fresh()->food_delivered_at);

        $this->expectException(HttpException::class);
        $service->update($delegate, $reward, $this->form(Catalog::COURIER, 20000, food: true));
    }

    public function test_change_after_validation_requires_a_new_validation_and_keeps_history(): void
    {
        $secretary = $this->user('Secrétaire', User::ROLE_SECRETARY);
        $service = app(YearEndRewardService::class);
        $service->generateFromScale($this->director);
        $reward = $service->rewardFor($secretary);
        $service->validate($this->director, $reward);

        $updated = $service->update($this->director, $reward, $this->form(Catalog::SECRETARY, 15000, food: true) + ['reason' => 'Décision DG']);

        $this->assertSame(15000, $updated->envelope_amount);
        $this->assertFalse($updated->isValidated());
        $event = DB::table('year_end_reward_events')->where('action', 'reward_updated')->first();
        $this->assertSame(10000, json_decode($event->before_values, true)['envelope_amount']);
        $this->assertSame(15000, json_decode($event->after_values, true)['envelope_amount']);
        $this->assertSame('Décision DG', $event->reason);
    }

    public function test_delivered_reward_cannot_be_deleted_or_have_its_amount_changed(): void
    {
        $courier = $this->user('Livreur', User::ROLE_LIVREUR);
        $service = app(YearEndRewardService::class);
        $service->generateFromScale($this->director);
        $reward = $service->rewardFor($courier);
        $service->validate($this->director, $reward);
        $service->confirm($this->director, $reward, 'envelope');

        try {
            $service->update($this->director, $reward, $this->form(Catalog::COURIER, 7000, food: true));
            $this->fail('Amount of a delivered envelope must be locked.');
        } catch (ValidationException) {
        }

        $this->expectException(ValidationException::class);
        $service->delete($this->director, $reward, 'Erreur de saisie');
    }

    public function test_mystery_box_shows_only_the_employee_own_reward_after_opening(): void
    {
        $courier = $this->user('Livreur Kossi', User::ROLE_LIVREUR);
        $secretary = $this->user('Secrétaire Ama', User::ROLE_SECRETARY);
        $service = app(YearEndRewardService::class);
        $service->generateFromScale($this->director);
        $service->validateAll($this->director);
        Carbon::setTestNow('2026-12-31 08:00:00');
        DB::table('employee_mystery_box_opens')->insert(['employee_id' => $courier->id, 'campaign_year' => 2026, 'opened_at' => now(), 'created_at' => now(), 'updated_at' => now()]);

        $request = \Illuminate\Http\Request::create('/boite-mystere', 'GET');
        $request->setUserResolver(fn () => $courier);
        $data = app(EmployeeMysteryBoxController::class)->index($request)->getData();

        $this->assertSame($courier->id, $data['reward']->employee_id);
        $this->assertSame('Livreurs actifs', $data['categoryLabel']);
        $this->assertSame(['envelope', 'food', 'leave'], collect($data['rewardElements'])->pluck('key')->all());
        $this->assertSame('validated', $data['rewardElements'][0]['status']);

        $request->setUserResolver(fn () => $secretary);
        $this->assertNull(app(EmployeeMysteryBoxController::class)->index($request)->getData()['reward'], 'Reward stays hidden until the box is opened.');
    }

    public function test_envelope_hand_over_is_paid_from_the_sub_general_cash_and_reversal_returns_it(): void
    {
        $courier = $this->user('Livreur Koffi', User::ROLE_LIVREUR);
        $service = app(YearEndRewardService::class);
        $service->generateFromScale($this->director);
        $reward = $service->rewardFor($courier);
        $service->validate($this->director, $reward);
        $ledger = app(\App\Services\FinanceCashLedgerService::class);

        // Food and retreat are in kind: only the envelope moves money.
        $service->confirm($this->director, $reward, 'food');
        $this->assertSame(1000000, $ledger->balance('disbursement_cash'));

        $service->confirm($this->director, $reward, 'envelope');
        $this->assertSame(995000, $ledger->balance('disbursement_cash'));
        $this->assertDatabaseHas('finance_cash_movements', [
            'movement_type' => 'expense_payment', 'from_custody' => 'disbursement_cash', 'to_custody' => 'external',
            'amount' => 5000, 'source_type' => YearEndRewardService::LEDGER_SOURCE, 'source_id' => $reward->id,
        ]);
        $this->assertSame(5000, (int) DB::table('finance_cash_compartment_entries')->where('entry_type', 'expense')->sum('amount'));

        $service->revertConfirmation($this->director, $reward->fresh(), 'envelope', 'Enveloppe non retirée');
        $this->assertSame(1000000, $ledger->balance('disbursement_cash'));
        $this->assertDatabaseHas('finance_cash_movements', ['movement_type' => YearEndRewardService::LEDGER_RETURN_TYPE, 'amount' => 5000, 'to_custody' => 'disbursement_cash']);

        // A second real hand-over is a new outflow, not a duplicate of the first one.
        $service->confirm($this->director, $reward->fresh(), 'envelope');
        $this->assertSame(995000, $ledger->balance('disbursement_cash'));
        $this->assertSame(2, DB::table('finance_cash_movements')->where('source_type', YearEndRewardService::LEDGER_SOURCE)->where('movement_type', 'expense_payment')->count());

        $report = app(\App\Services\Reports\ExpenseReportService::class)->build(now()->startOfYear(), now()->endOfYear());
        $this->assertSame(5000, $report['net_total']);
        $this->assertSame('Récompenses de fin d’année', $report['by_category']->first()->label);
    }

    public function test_envelope_cannot_be_handed_over_when_the_sub_general_cash_is_short(): void
    {
        DB::table('finance_cash_movements')->delete();
        $this->fundDisbursementCash(3000);
        $courier = $this->user('Livreur', User::ROLE_LIVREUR);
        $service = app(YearEndRewardService::class);
        $service->generateFromScale($this->director);
        $reward = $service->rewardFor($courier);
        $service->validate($this->director, $reward);

        try {
            $service->confirm($this->director, $reward, 'envelope');
            $this->fail('The envelope must not be handed over without enough cash.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('insuffisant', collect($exception->errors())->flatten()->first());
        }
        $this->assertNull($reward->fresh()->envelope_delivered_at);
        $this->assertDatabaseMissing('year_end_reward_events', ['action' => 'envelope_confirmed']);
    }

    public function test_january_salaries_unlock_when_the_mystery_boxes_open(): void
    {
        $service = app(YearEndRewardService::class);
        $service->saveSettings($this->director, ['reveal_at' => '2026-12-24T18:00', 'unlock_next_salary' => '1']);

        Carbon::setTestNow(Carbon::create(2026, 12, 24, 17, 59, 0, 'Africa/Lome')->utc());
        $this->assertSame('2026-12-01', app(YearEndRewardService::class)->currentSalaryPeriodStart()->toDateString());

        Carbon::setTestNow(Carbon::create(2026, 12, 24, 18, 0, 0, 'Africa/Lome')->utc());
        $this->assertSame('2027-01-01', app(YearEndRewardService::class)->currentSalaryPeriodStart()->toDateString());
        $this->assertTrue(app(YearEndRewardService::class)->salaryUnlockedEarly());

        Carbon::setTestNow(Carbon::create(2027, 1, 15, 10, 0, 0, 'Africa/Lome')->utc());
        $this->assertSame('2027-01-01', app(YearEndRewardService::class)->currentSalaryPeriodStart()->toDateString());
        $this->assertFalse(app(YearEndRewardService::class)->salaryUnlockedEarly());

        // Unticked: the usual rule (1 January at 00:00) applies.
        Carbon::setTestNow(Carbon::create(2026, 12, 20, 10, 0, 0, 'Africa/Lome')->utc());
        $service->saveSettings($this->director, ['reveal_at' => '2026-12-20T09:00']);
        Carbon::setTestNow(Carbon::create(2026, 12, 28, 10, 0, 0, 'Africa/Lome')->utc());
        $this->assertSame('2026-12-01', app(YearEndRewardService::class)->currentSalaryPeriodStart()->toDateString());
        $this->assertDatabaseHas('year_end_reward_settings', ['campaign_year' => 2026, 'unlock_next_salary' => 0]);
    }

    private function fundDisbursementCash(int $amount): void
    {
        DB::table('finance_cash_movements')->insert([
            'entry_number' => 'OPEN-'.$amount, 'movement_type' => 'opening_balance', 'from_custody' => 'external',
            'to_custody' => 'disbursement_cash', 'amount' => $amount, 'occurred_at' => now()->subDay(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function assertReward(User $user, string $category, int $amount, bool $food, bool $retreat): void
    {
        $reward = YearEndReward::query()->where('employee_id', $user->id)->firstOrFail();
        $this->assertSame($category, $reward->category);
        $this->assertSame($amount, $reward->envelope_amount);
        $this->assertSame($food, $reward->has_food_package);
        $this->assertSame($retreat, $reward->has_retreat);
        $this->assertTrue($reward->has_leave);
        $this->assertNull($reward->validated_at);
    }

    private function form(string $category, int $amount, bool $food = false, bool $retreat = false): array
    {
        return ['category' => $category, 'envelope_amount' => $amount, 'has_food_package' => $food, 'has_retreat' => $retreat, 'has_leave' => true, 'other_benefits' => '', 'note' => ''];
    }

    private function user(string $name, string $role, bool $active = true, ?string $jobTitle = null): User
    {
        $user = User::query()->forceCreate([
            'name' => $name, 'email' => str($name)->slug('-').'-'.uniqid().'@test.local', 'password' => 'secret',
            'user_type' => $role, 'active' => $active,
        ]);
        if ($jobTitle) {
            DB::table('employee_profiles')->insert(['user_id' => $user->id, 'job_title' => $jobTitle, 'created_at' => now(), 'updated_at' => now()]);
        }

        return $user->fresh();
    }
}
