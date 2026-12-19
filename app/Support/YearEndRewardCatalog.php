<?php

namespace App\Support;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Barème officiel du programme « Récompenses de fin d'année 2026 »
 * (note de la Direction Générale – TENACE TOGO).
 */
final class YearEndRewardCatalog
{
    public const YEAR = 2026;
    public const TIMEZONE = 'Africa/Lome';

    public const COURIER = 'courier';
    public const SECRETARY = 'secretary';
    public const COMMERCIAL = 'commercial';
    public const SHOP_MANAGER = 'shop_manager';
    public const BIG_MANAGER = 'big_manager';
    public const OTHER = 'other';

    /** Elements that require a recorded hand-over / participation. */
    public const DELIVERABLE_ELEMENTS = ['envelope', 'food', 'retreat'];

    /**
     * @return array<string, array{label: string, envelope: int, food: bool, retreat: bool, leave: bool, other: ?string, envelope_locked: bool, auto: bool}>
     */
    public static function categories(): array
    {
        return [
            self::COURIER => [
                'label' => 'Livreurs actifs',
                'envelope' => 5000, 'food' => true, 'retreat' => false, 'leave' => true,
                'other' => null, 'envelope_locked' => false, 'auto' => true,
            ],
            self::SECRETARY => [
                'label' => 'Secrétaires',
                'envelope' => 10000, 'food' => true, 'retreat' => false, 'leave' => true,
                'other' => null, 'envelope_locked' => false, 'auto' => true,
            ],
            self::COMMERCIAL => [
                'label' => 'Responsables commerciaux / Gestionnaires de grossistes',
                'envelope' => 100000, 'food' => false, 'retreat' => true, 'leave' => true,
                'other' => null, 'envelope_locked' => false, 'auto' => true,
            ],
            self::SHOP_MANAGER => [
                'label' => 'Responsables boutique',
                'envelope' => 0, 'food' => false, 'retreat' => true, 'leave' => true,
                'other' => 'Primes et bonus de décembre cumulés jusqu’au 31/12/2026',
                'envelope_locked' => true, 'auto' => true,
            ],
            self::BIG_MANAGER => [
                'label' => 'BIG Manager',
                'envelope' => 0, 'food' => false, 'retreat' => true, 'leave' => true,
                'other' => 'Primes et bonus habituels constituant déjà la récompense',
                'envelope_locked' => true, 'auto' => true,
            ],
            self::OTHER => [
                'label' => 'Autre attribution de la Direction',
                'envelope' => 0, 'food' => false, 'retreat' => false, 'leave' => true,
                'other' => null, 'envelope_locked' => false, 'auto' => false,
            ],
        ];
    }

    public static function category(string $key): ?array
    {
        return self::categories()[$key] ?? null;
    }

    public static function label(?string $key): string
    {
        return self::categories()[$key]['label'] ?? 'Hors programme';
    }

    /** Professional category derived from the employee profile (role + job title). */
    public static function categoryFor(User $user): ?string
    {
        if (! $user->active) {
            return null;
        }

        return match ($user->user_type) {
            User::ROLE_LIVREUR => self::COURIER,
            User::ROLE_SECRETARY => self::SECRETARY,
            User::ROLE_COMMERCIAL_MANAGER, User::ROLE_WHOLESALER => self::COMMERCIAL,
            User::ROLE_MANAGER => self::isBigManager($user) ? self::BIG_MANAGER : self::SHOP_MANAGER,
            default => null,
        };
    }

    /** Roles covered automatically by the barème. */
    public static function autoRoles(): array
    {
        return [User::ROLE_LIVREUR, User::ROLE_SECRETARY, User::ROLE_COMMERCIAL_MANAGER, User::ROLE_WHOLESALER, User::ROLE_MANAGER];
    }

    public static function isBigManager(User $user): bool
    {
        $title = Str::lower(Str::ascii((string) $user->employeeProfile?->job_title));

        return $user->user_type === User::ROLE_MANAGER && Str::contains($title, 'big manager');
    }

    public static function defaultRevealAt(): CarbonImmutable
    {
        return CarbonImmutable::create(self::YEAR, 12, 31, 0, 0, 0, self::TIMEZONE);
    }

    /** @return array{leave_start: CarbonImmutable, leave_end: CarbonImmutable, resume: CarbonImmutable, retreat_start: CarbonImmutable, retreat_end: CarbonImmutable} */
    public static function calendar(): array
    {
        $next = self::YEAR + 1;

        return [
            'leave_start' => CarbonImmutable::create($next, 1, 1, 0, 0, 0, self::TIMEZONE),
            'leave_end' => CarbonImmutable::create($next, 1, 10, 23, 59, 59, self::TIMEZONE),
            'resume' => CarbonImmutable::create($next, 1, 11, 0, 0, 0, self::TIMEZONE),
            'retreat_start' => CarbonImmutable::create($next, 1, 8, 0, 0, 0, self::TIMEZONE),
            'retreat_end' => CarbonImmutable::create($next, 1, 10, 23, 59, 59, self::TIMEZONE),
        ];
    }

    /** @return list<string> */
    public static function retreatProgram(): array
    {
        return [
            'Hébergement des participants',
            'Repas et rafraîchissements',
            'Activités de détente et de cohésion',
            'Séances de réflexion et de planification stratégique',
            'Bilan de l’année '.self::YEAR.' et définition des priorités '.(self::YEAR + 1),
        ];
    }

    /** Photos shown to the employees who receive the food basket. @return list<array{image: string, label: string}> */
    public static function foodItems(): array
    {
        return [
            ['image' => 'images/year-end/vivres-riz.jpg', 'label' => 'Sac de riz parfumé au jasmin'],
            ['image' => 'images/year-end/vivres-tomates.jpg', 'label' => 'Conserves de tomates entières pelées'],
        ];
    }

    public static function elementLabel(string $element): string
    {
        return [
            'envelope' => 'Enveloppe financière',
            'food' => 'Vivres pour les fêtes',
            'leave' => 'Congés',
            'retreat' => 'Retraite stratégique avec le DG',
            'other' => 'Primes et bonus',
        ][$element] ?? $element;
    }
}
