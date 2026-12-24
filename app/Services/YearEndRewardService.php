<?php

namespace App\Services;

use App\Models\User;
use App\Models\YearEndReward;
use App\Support\YearEndRewardCatalog as Catalog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class YearEndRewardService
{
    private const DELIVERY_COLUMNS = [
        'envelope' => ['envelope_delivered_at', 'envelope_delivered_by'],
        'food' => ['food_delivered_at', 'food_delivered_by'],
        'retreat' => ['retreat_confirmed_at', 'retreat_confirmed_by'],
    ];

    public const LEDGER_SOURCE = 'year_end_reward';
    public const LEDGER_RETURN_TYPE = 'year_end_reward_envelope_return';

    private const TRACKED_FIELDS = ['category', 'envelope_amount', 'has_food_package', 'has_retreat', 'has_leave', 'other_benefits', 'note'];

    private ?object $settingsCache = null;

    public function year(): int
    {
        return Catalog::YEAR;
    }

    // ---------------------------------------------------------------
    // Access rules (section 7 of the Direction's note)
    // ---------------------------------------------------------------

    public function isDirector(?User $user): bool
    {
        return $user !== null && $user->user_type === User::ROLE_ADMIN && (bool) $user->active;
    }

    public function isDelegate(?User $user): bool
    {
        return $user !== null && (bool) $user->active
            && in_array((int) $user->id, $this->delegateIds(), true);
    }

    /** Consult beneficiaries: DG or expressly authorised profiles. */
    public function canView(?User $user): bool
    {
        return $this->isDirector($user) || $this->isDelegate($user);
    }

    /** Confirm hand-over of envelopes and food: DG or mandated person. */
    public function canConfirm(?User $user): bool
    {
        return $this->canView($user);
    }

    /** Attribute, validate, modify, statistics, history: DG only. */
    public function canManage(?User $user): bool
    {
        return $this->isDirector($user);
    }

    // ---------------------------------------------------------------
    // Settings
    // ---------------------------------------------------------------

    public function settings(): object
    {
        if ($this->settingsCache) {
            return $this->settingsCache;
        }

        try {
            $row = DB::table('year_end_reward_settings')->where('campaign_year', $this->year())->first();
        } catch (\Illuminate\Database\QueryException $exception) {
            // Table not migrated yet: keep the app usable with the default settings.
            report($exception);
            $row = null;
        }

        return $this->settingsCache = (object) [
            'reveal_at' => $row?->reveal_at
                ? CarbonImmutable::parse($row->reveal_at, 'UTC')->setTimezone(Catalog::TIMEZONE)
                : Catalog::defaultRevealAt(),
            'delegate_user_ids' => array_values(array_map('intval', json_decode((string) ($row?->delegate_user_ids ?? '[]'), true) ?: [])),
            'practical_info' => $row?->practical_info,
            'unlock_next_salary' => $row === null || ! property_exists($row, 'unlock_next_salary') ? true : (bool) $row->unlock_next_salary,
        ];
    }

    /**
     * First day of the salary month employees currently draw from.
     * Exceptionally, once the mystery boxes open in December, January salaries
     * are unlocked straight away instead of waiting for 1 January at 00:00.
     */
    public function currentSalaryPeriodStart(): \Illuminate\Support\Carbon
    {
        $now = now();
        $settings = $this->settings();
        $revealAt = $settings->reveal_at;
        $local = $now->copy()->setTimezone(Catalog::TIMEZONE);

        if ($settings->unlock_next_salary
            && (int) $local->year === $this->year() && (int) $local->month === 12
            && (int) $revealAt->year === $this->year() && (int) $revealAt->month === 12
            && $now->greaterThanOrEqualTo($revealAt)) {
            return \Illuminate\Support\Carbon::create($this->year() + 1, 1, 1)->startOfDay();
        }

        return $now->copy()->startOfMonth();
    }

    public function salaryUnlockedEarly(): bool
    {
        return $this->currentSalaryPeriodStart()->greaterThan(now());
    }

    public function delegateIds(): array
    {
        return $this->settings()->delegate_user_ids;
    }

    public function revealAt(): CarbonImmutable
    {
        return $this->settings()->reveal_at;
    }

    public function saveSettings(User $actor, array $data): void
    {
        $this->authorizeManage($actor);
        $before = $this->settings();
        $revealAt = CarbonImmutable::parse($data['reveal_at'], Catalog::TIMEZONE);
        $delegates = User::query()->whereIn('id', $data['delegate_user_ids'] ?? [])->where('active', true)
            ->where('user_type', '<>', User::ROLE_PARTNER)->pluck('id')->map(fn ($id) => (int) $id)->values()->all();

        DB::transaction(function () use ($actor, $before, $revealAt, $delegates, $data): void {
            DB::table('year_end_reward_settings')->updateOrInsert(
                ['campaign_year' => $this->year()],
                [
                    'reveal_at' => $revealAt->utc()->toDateTimeString(),
                    'delegate_user_ids' => json_encode($delegates),
                    'practical_info' => $data['practical_info'] ?? null,
                    'unlock_next_salary' => ! empty($data['unlock_next_salary']),
                    'updated_by' => $actor->id,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
            $this->log($actor, null, 'settings_updated', [
                'reveal_at' => $before->reveal_at->format('Y-m-d H:i'),
                'delegate_user_ids' => $before->delegate_user_ids,
                'practical_info' => $before->practical_info,
                'unlock_next_salary' => $before->unlock_next_salary,
            ], [
                'reveal_at' => $revealAt->format('Y-m-d H:i'),
                'delegate_user_ids' => $delegates,
                'practical_info' => $data['practical_info'] ?? null,
                'unlock_next_salary' => ! empty($data['unlock_next_salary']),
            ], 'Paramètres du programme modifiés par la Direction Générale.');
        });

        $this->settingsCache = null;
    }

    // ---------------------------------------------------------------
    // Beneficiaries
    // ---------------------------------------------------------------

    /** Active employees whose profile matches a category of the barème. */
    public function eligibleEmployees(): Collection
    {
        return User::query()->with('employeeProfile')
            ->where('active', true)
            ->whereIn('user_type', Catalog::autoRoles())
            ->orderBy('name')
            ->get()
            ->filter(fn (User $user) => Catalog::categoryFor($user) !== null)
            ->values();
    }

    public function rewardFor(User $employee): ?YearEndReward
    {
        return YearEndReward::query()->where('campaign_year', $this->year())->where('employee_id', $employee->id)->first();
    }

    /** Create the attributions of the barème for every eligible employee that has none yet. */
    public function generateFromScale(User $actor): int
    {
        $this->authorizeManage($actor);
        $existing = YearEndReward::query()->where('campaign_year', $this->year())->pluck('employee_id')->map(fn ($id) => (int) $id)->all();
        $created = 0;

        DB::transaction(function () use ($actor, $existing, &$created): void {
            foreach ($this->eligibleEmployees() as $employee) {
                if (in_array((int) $employee->id, $existing, true)) {
                    continue;
                }
                $this->createReward($actor, $employee, Catalog::categoryFor($employee), [], 'reward_generated', 'Attribution créée automatiquement selon la catégorie professionnelle du profil.');
                $created++;
            }
        });

        return $created;
    }

    /** Manual attribution of one employee (any category, including « Autre »). */
    public function attribute(User $actor, User $employee, array $data): YearEndReward
    {
        $this->authorizeManage($actor);
        if ($employee->user_type === User::ROLE_PARTNER) {
            throw ValidationException::withMessages(['employee_id' => 'Les partenaires ne font pas partie du programme.']);
        }
        if ($this->rewardFor($employee)) {
            throw ValidationException::withMessages(['employee_id' => $employee->name.' a déjà une attribution pour '.$this->year().'. Modifie-la plutôt que d’en créer une seconde.']);
        }

        return DB::transaction(fn () => $this->createReward($actor, $employee, $data['category'], $data, 'reward_created', $data['reason'] ?? 'Attribution manuelle par la Direction Générale.'));
    }

    public function update(User $actor, YearEndReward $reward, array $data): YearEndReward
    {
        $this->authorizeManage($actor);

        return DB::transaction(function () use ($actor, $reward, $data): YearEndReward {
            $reward = YearEndReward::query()->lockForUpdate()->findOrFail($reward->id);
            $values = $this->normaliseValues($data['category'], $data);

            if ($reward->envelope_delivered_at && $values['envelope_amount'] !== $reward->envelope_amount) {
                throw ValidationException::withMessages(['envelope_amount' => 'L’enveloppe a déjà été remise : annule d’abord la remise pour modifier le montant.']);
            }
            if ($reward->food_delivered_at && ! $values['has_food_package']) {
                throw ValidationException::withMessages(['has_food_package' => 'Les vivres ont déjà été remis : annule d’abord la remise.']);
            }
            if ($reward->retreat_confirmed_at && ! $values['has_retreat']) {
                throw ValidationException::withMessages(['has_retreat' => 'La participation à la retraite est déjà confirmée : annule d’abord la confirmation.']);
            }

            $before = $reward->only(self::TRACKED_FIELDS);
            $reward->fill($values);
            if (! $reward->isDirty()) {
                return $reward;
            }

            $wasValidated = $reward->isValidated();
            if ($wasValidated) {
                // Any change must be validated again by the Direction.
                $reward->validated_at = null;
                $reward->validated_by = null;
            }
            $reward->updated_by = $actor->id;
            $reward->save();

            $this->log($actor, $reward, 'reward_updated', $before + ['validated' => $wasValidated], $reward->only(self::TRACKED_FIELDS) + ['validated' => false], $data['reason'] ?? ($wasValidated ? 'Modification après validation : nouvelle validation requise.' : null));

            return $reward;
        });
    }

    public function validate(User $actor, YearEndReward $reward): bool
    {
        $this->authorizeManage($actor);

        return DB::transaction(function () use ($actor, $reward): bool {
            $reward = YearEndReward::query()->lockForUpdate()->findOrFail($reward->id);
            if ($reward->isValidated()) {
                return false;
            }
            $reward->forceFill(['validated_at' => now(), 'validated_by' => $actor->id, 'updated_by' => $actor->id])->save();
            $this->log($actor, $reward, 'reward_validated', ['validated' => false], ['validated' => true] + $reward->only(self::TRACKED_FIELDS), 'Récompense validée par la Direction Générale.');

            return true;
        });
    }

    public function validateAll(User $actor, ?string $category = null): int
    {
        $this->authorizeManage($actor);
        $count = 0;
        YearEndReward::query()->where('campaign_year', $this->year())->whereNull('validated_at')
            ->when($category, fn ($query) => $query->where('category', $category))
            ->orderBy('id')->get()
            ->each(function (YearEndReward $reward) use ($actor, &$count): void {
                if ($this->validate($actor, $reward)) {
                    $count++;
                }
            });

        return $count;
    }

    /** Record the hand-over of an envelope / food package, or the participation in the retreat. */
    public function confirm(User $actor, YearEndReward $reward, string $element, ?string $note = null): void
    {
        if (! $this->canConfirm($actor)) {
            abort(403);
        }
        $this->assertElement($element);

        DB::transaction(function () use ($actor, $reward, $element, $note): void {
            $reward = YearEndReward::query()->lockForUpdate()->findOrFail($reward->id);
            if (! $reward->isValidated()) {
                throw ValidationException::withMessages(['reward' => 'Cette récompense doit d’abord être validée par la Direction Générale.']);
            }
            if (! $this->elementApplies($reward, $element)) {
                throw ValidationException::withMessages(['reward' => Catalog::elementLabel($element).' ne fait pas partie de la récompense de '.$reward->employee?->name.'.']);
            }
            [$atColumn, $byColumn] = self::DELIVERY_COLUMNS[$element];
            if ($reward->{$atColumn}) {
                throw ValidationException::withMessages(['reward' => Catalog::elementLabel($element).' est déjà enregistré(e) comme remis(e).']);
            }
            $movement = null;
            if ($element === 'envelope') {
                // The envelope is paid in cash: it leaves the general cash as an expense.
                $employeeName = $reward->employee?->name ?? 'bénéficiaire';
                $movement = app(FinanceCashLedgerService::class)->record([
                    'movement_type' => 'expense_payment', 'from_custody' => \App\Services\FinanceCashLedgerService::DISBURSEMENT, 'to_custody' => 'external',
                    'amount' => $reward->envelope_amount, 'stock_location_id' => null,
                    'source_type' => self::LEDGER_SOURCE, 'source_id' => $reward->id,
                    'source_key' => 'year-end-reward-envelope:'.$reward->id.':'.($this->ledgerSequence($reward, 'envelope_confirmed') + 1),
                    'source_reference' => 'Récompense '.$reward->campaign_year.' · '.$employeeName,
                    'occurred_at' => now(),
                    'description' => 'Enveloppe de fin d’année '.$reward->campaign_year.' remise à '.$employeeName.' depuis la sous-caisse générale.',
                    'created_by' => $actor->id, 'compartment_key' => 'exploitation',
                ]);
            }
            $reward->forceFill([$atColumn => now(), $byColumn => $actor->id, 'updated_by' => $actor->id])->save();
            $this->log($actor, $reward, $element.'_confirmed', [$element => 'validated'], [
                $element => 'done',
                'amount' => $element === 'envelope' ? $reward->envelope_amount : null,
                'cash_movement' => $movement?->entry_number,
            ], $note ?: ($element === 'retreat' ? 'Participation à la retraite stratégique confirmée.' : Catalog::elementLabel($element).' remis(e) au bénéficiaire.'));
        });
    }

    public function revertConfirmation(User $actor, YearEndReward $reward, string $element, string $reason): void
    {
        $this->authorizeManage($actor);
        $this->assertElement($element);

        DB::transaction(function () use ($actor, $reward, $element, $reason): void {
            $reward = YearEndReward::query()->lockForUpdate()->findOrFail($reward->id);
            [$atColumn, $byColumn] = self::DELIVERY_COLUMNS[$element];
            if (! $reward->{$atColumn}) {
                return;
            }
            $before = [$element => 'done', 'confirmed_at' => $reward->{$atColumn}?->toDateTimeString(), 'confirmed_by' => $reward->{$byColumn}];
            $movement = null;
            if ($element === 'envelope') {
                // The envelope was not actually handed over: the money goes back into the general cash.
                $employeeName = $reward->employee?->name ?? 'bénéficiaire';
                $movement = app(FinanceCashLedgerService::class)->record([
                    'movement_type' => self::LEDGER_RETURN_TYPE, 'from_custody' => 'external', 'to_custody' => \App\Services\FinanceCashLedgerService::DISBURSEMENT,
                    'amount' => $reward->envelope_amount, 'stock_location_id' => null,
                    'source_type' => self::LEDGER_SOURCE, 'source_id' => $reward->id,
                    'source_key' => 'year-end-reward-envelope-return:'.$reward->id.':'.($this->ledgerSequence($reward, 'envelope_reverted') + 1),
                    'source_reference' => 'Récompense '.$reward->campaign_year.' · '.$employeeName,
                    'occurred_at' => now(),
                    'description' => 'Retour en sous-caisse générale de l’enveloppe de fin d’année de '.$employeeName.' (remise annulée : '.$reason.').',
                    'created_by' => $actor->id,
                ]);
            }
            $reward->forceFill([$atColumn => null, $byColumn => null, 'updated_by' => $actor->id])->save();
            $this->log($actor, $reward, $element.'_reverted', $before, [$element => 'validated', 'cash_movement' => $movement?->entry_number], $reason);
        });
    }

    public function delete(User $actor, YearEndReward $reward, string $reason): void
    {
        $this->authorizeManage($actor);

        DB::transaction(function () use ($actor, $reward, $reason): void {
            $reward = YearEndReward::query()->lockForUpdate()->findOrFail($reward->id);
            if ($reward->hasAnyDelivery()) {
                throw ValidationException::withMessages(['reward' => 'Une remise est déjà enregistrée : annule-la avant de retirer cette attribution.']);
            }
            $this->log($actor, $reward, 'reward_deleted', $reward->only(self::TRACKED_FIELDS) + ['validated' => $reward->isValidated()], null, $reason);
            $reward->delete();
        });
    }

    // ---------------------------------------------------------------
    // Presentation helpers
    // ---------------------------------------------------------------

    public function elementApplies(YearEndReward $reward, string $element): bool
    {
        return match ($element) {
            'envelope' => $reward->envelope_amount > 0,
            'food' => $reward->has_food_package,
            'retreat' => $reward->has_retreat,
            'leave' => $reward->has_leave,
            'other' => filled($reward->other_benefits),
            default => false,
        };
    }

    /**
     * Each element of the reward with its own status.
     *
     * @return list<array{key: string, label: string, detail: string, status: string, status_label: string, done_at: ?\Carbon\CarbonInterface}>
     */
    public function elements(YearEndReward $reward): array
    {
        $calendar = Catalog::calendar();
        $now = CarbonImmutable::now(Catalog::TIMEZONE);
        $base = $reward->isValidated() ? 'validated' : 'pending';
        $elements = [];

        $push = function (string $key, string $detail, ?string $doneColumn = null, bool $autoDone = false) use (&$elements, $reward, $base): void {
            $doneAt = $doneColumn ? $reward->{$doneColumn} : null;
            $status = $base === 'validated' && ($doneAt || $autoDone) ? 'done' : $base;
            $elements[] = [
                'key' => $key,
                'label' => Catalog::elementLabel($key),
                'detail' => $detail,
                'status' => $status,
                'status_label' => self::statusLabel($status),
                'done_at' => $doneAt,
            ];
        };

        if ($this->elementApplies($reward, 'envelope')) {
            $push('envelope', number_format($reward->envelope_amount, 0, ',', ' ').' F CFA', 'envelope_delivered_at');
        }
        if ($this->elementApplies($reward, 'food')) {
            $push('food', 'Panier de vivres pour les fêtes de fin d’année', 'food_delivered_at');
        }
        if ($this->elementApplies($reward, 'other')) {
            $push('other', (string) $reward->other_benefits, null, true);
        }
        if ($this->elementApplies($reward, 'retreat')) {
            $push('retreat', 'Du vendredi '.$calendar['retreat_start']->format('d').' au dimanche '.$calendar['retreat_end']->format('d/m/Y'), 'retreat_confirmed_at');
        }
        if ($this->elementApplies($reward, 'leave')) {
            $push('leave', 'Du vendredi 1er janvier au dimanche '.$calendar['leave_end']->format('d/m/Y').' inclus · reprise le lundi '.$calendar['resume']->format('d/m/Y'), null, $now->greaterThan($calendar['leave_end']));
        }

        return $elements;
    }

    /**
     * Managers have no envelope: their reward is the sales bonus already earned.
     * Lists every month of sales bonus (from the start of the scheme) and the daily
     * performance bonuses of the campaign year, so the employee sees what they got.
     *
     * @return null|array{months: list<array{month: CarbonImmutable, sales_count: int, sales_total: int, amount: int}>, sales_bonus_total: int, daily_bonus_total: int, daily_bonus_count: int, total: int}
     */
    public function bonusSummary(User $employee, YearEndReward $reward): ?array
    {
        if (! in_array($reward->category, [Catalog::SHOP_MANAGER, Catalog::BIG_MANAGER], true)) {
            return null;
        }

        $bonuses = app(EmployeeSalesBonusService::class);
        $year = $this->year();
        $start = CarbonImmutable::parse(EmployeeSalesBonusService::BONUS_START_DATE)->startOfMonth();
        $last = CarbonImmutable::create($year, 12, 1)->min(CarbonImmutable::now()->startOfMonth());
        $months = [];
        try {
            for ($month = $start; $month->lte($last); $month = $month->addMonth()) {
                $calculation = $bonuses->calculate($employee, $month);
                $months[] = [
                    'month' => $month,
                    'sales_count' => (int) $calculation['sales_count'],
                    'sales_total' => (int) $calculation['sales_total'],
                    'amount' => (int) $calculation['amount'],
                ];
            }
        } catch (\Illuminate\Database\QueryException) {
            $months = [];
        }

        $daily = ['total' => 0, 'count' => 0];
        try {
            $row = DB::table('employee_daily_bonus_requests')
                ->where('employee_id', $employee->id)
                ->whereIn('status', ['paid', 'added_to_salary'])
                ->whereBetween('bonus_date', [$year.'-01-01', $year.'-12-31'])
                ->selectRaw('COALESCE(SUM(amount), 0) as total, COUNT(*) as count')
                ->first();
            $daily = ['total' => (int) $row->total, 'count' => (int) $row->count];
        } catch (\Illuminate\Database\QueryException) {
        }

        $salesTotal = (int) array_sum(array_column($months, 'amount'));

        return [
            'months' => $months,
            'shop_name' => $this->safeShopName($bonuses, $employee),
            'sales_bonus_total' => $salesTotal,
            'daily_bonus_total' => $daily['total'],
            'daily_bonus_count' => $daily['count'],
            'total' => $salesTotal + $daily['total'],
        ];
    }

    private function safeShopName(EmployeeSalesBonusService $bonuses, User $employee): ?string
    {
        try {
            $name = $bonuses->bonusShop($employee)?->name;

            return $name ? 'la '.\Illuminate\Support\Str::lower($name) : null;
        } catch (\Illuminate\Database\QueryException) {
            return null;
        }
    }

    public static function statusLabel(string $status): string
    {
        return ['pending' => 'En attente', 'validated' => 'Validé', 'done' => 'Remis / effectué'][$status] ?? $status;
    }

    /** Figures for the Direction dashboard. */
    public function stats(): array
    {
        $rewards = YearEndReward::query()->where('campaign_year', $this->year())->get();
        $byCategory = [];
        foreach (Catalog::categories() as $key => $category) {
            $items = $rewards->where('category', $key);
            $byCategory[$key] = [
                'label' => $category['label'],
                'count' => $items->count(),
                'validated' => $items->whereNotNull('validated_at')->count(),
                'envelope_total' => (int) $items->sum('envelope_amount'),
            ];
        }

        return [
            'beneficiaries' => $rewards->count(),
            'validated' => $rewards->whereNotNull('validated_at')->count(),
            'pending' => $rewards->whereNull('validated_at')->count(),
            'envelope_total' => (int) $rewards->sum('envelope_amount'),
            'envelope_validated_total' => (int) $rewards->whereNotNull('validated_at')->sum('envelope_amount'),
            'envelope_delivered_total' => (int) $rewards->whereNotNull('envelope_delivered_at')->sum('envelope_amount'),
            'envelope_count' => $rewards->where('envelope_amount', '>', 0)->count(),
            'envelope_delivered_count' => $rewards->whereNotNull('envelope_delivered_at')->count(),
            'food_count' => $rewards->where('has_food_package', true)->count(),
            'food_delivered_count' => $rewards->whereNotNull('food_delivered_at')->count(),
            'retreat_count' => $rewards->where('has_retreat', true)->count(),
            'retreat_confirmed_count' => $rewards->whereNotNull('retreat_confirmed_at')->count(),
            'opened_boxes' => (int) DB::table('employee_mystery_box_opens')->where('campaign_year', $this->year())->count(),
            'by_category' => $byCategory,
        ];
    }

    public static function actionLabel(string $action): string
    {
        return [
            'reward_generated' => 'Attribution selon le barème',
            'reward_created' => 'Attribution manuelle',
            'reward_updated' => 'Modification',
            'reward_validated' => 'Validation',
            'reward_deleted' => 'Attribution retirée',
            'envelope_confirmed' => 'Enveloppe remise',
            'food_confirmed' => 'Vivres remis',
            'retreat_confirmed' => 'Participation à la retraite',
            'envelope_reverted' => 'Remise d’enveloppe annulée',
            'food_reverted' => 'Remise de vivres annulée',
            'retreat_reverted' => 'Participation annulée',
            'settings_updated' => 'Paramètres modifiés',
        ][$action] ?? $action;
    }

    // ---------------------------------------------------------------
    // Internals
    // ---------------------------------------------------------------

    private function createReward(User $actor, User $employee, string $category, array $data, string $action, ?string $reason): YearEndReward
    {
        $values = $this->normaliseValues($category, $data);
        $reward = YearEndReward::query()->create($values + [
            'campaign_year' => $this->year(),
            'employee_id' => $employee->id,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);
        $this->log($actor, $reward, $action, null, $reward->only(self::TRACKED_FIELDS), $reason);

        return $reward;
    }

    /** Barème defaults, overridden by the Direction's explicit values. */
    private function normaliseValues(string $category, array $data): array
    {
        $definition = Catalog::category($category);
        if (! $definition) {
            throw ValidationException::withMessages(['category' => 'Catégorie inconnue.']);
        }

        $amount = array_key_exists('envelope_amount', $data) && $data['envelope_amount'] !== null && $data['envelope_amount'] !== ''
            ? (int) $data['envelope_amount']
            : $definition['envelope'];
        if ($amount < 0) {
            throw ValidationException::withMessages(['envelope_amount' => 'Le montant ne peut pas être négatif.']);
        }
        if ($definition['envelope_locked'] && $amount > 0) {
            throw ValidationException::withMessages(['envelope_amount' => 'Les '.mb_strtolower($definition['label']).' ne reçoivent pas d’enveloppe supplémentaire : leurs primes et bonus constituent déjà leur récompense.']);
        }

        $flag = fn (string $key, bool $default): bool => array_key_exists($key, $data) ? (bool) $data[$key] : $default;
        $other = array_key_exists('other_benefits', $data) ? trim((string) $data['other_benefits']) : (string) ($definition['other'] ?? '');

        return [
            'category' => $category,
            'envelope_amount' => $amount,
            'has_food_package' => $flag('has_food_package', $definition['food']),
            'has_retreat' => $flag('has_retreat', $definition['retreat']),
            'has_leave' => $flag('has_leave', $definition['leave']),
            'other_benefits' => $other !== '' ? $other : null,
            'note' => array_key_exists('note', $data) ? (trim((string) $data['note']) ?: null) : null,
        ];
    }

    /** Number of earlier events of this kind, so each hand-over gets its own ledger entry. */
    private function ledgerSequence(YearEndReward $reward, string $action): int
    {
        return (int) DB::table('year_end_reward_events')->where('reward_id', $reward->id)->where('action', $action)->count();
    }

    private function assertElement(string $element): void
    {
        if (! in_array($element, Catalog::DELIVERABLE_ELEMENTS, true)) {
            abort(404);
        }
    }

    private function authorizeManage(User $actor): void
    {
        if (! $this->canManage($actor)) {
            abort(403, 'Action réservée à la Direction Générale.');
        }
    }

    private function log(User $actor, ?YearEndReward $reward, string $action, ?array $before, ?array $after, ?string $reason): void
    {
        DB::table('year_end_reward_events')->insert([
            'campaign_year' => $this->year(),
            'reward_id' => $reward?->exists ? $reward->id : null,
            'employee_id' => $reward?->employee_id,
            'action' => $action,
            'before_values' => $before !== null ? json_encode($before, JSON_UNESCAPED_UNICODE) : null,
            'after_values' => $after !== null ? json_encode($after, JSON_UNESCAPED_UNICODE) : null,
            'reason' => $reason,
            'user_id' => $actor->id,
            'created_at' => now(),
        ]);
    }
}
