<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Orders\Order;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'user_type',
        'phone',
        'adresse',
        'active',
        'primary_stock_location_id',
        'country_code',
        'emergency_contact_name',
        'emergency_contact_phone',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'courier_location_sharing_enabled_at' => 'datetime',
        'courier_location_sharing_consent_version' => 'integer',
    ];

    // -------------------------------------------------------
    // Constantes de rôles
    // -------------------------------------------------------
    const ROLE_ADMIN       = 'ADMINUSER';
    const ROLE_CALL_CENTER = 'CALLCENTER';
    const ROLE_SALES       = 'VDS';
    const ROLE_MANAGER     = 'MNG';
    const ROLE_SECRETARY   = 'SCR';
    const ROLE_LIVREUR     = 'LVS';
    const ROLE_PARTNER     = 'PT';
    const ROLE_CASHIER     = 'CSA';
    const ROLE_ACCOUNTANT  = 'COMPTABLE';
    const ROLE_COMMERCIAL_MANAGER = 'RCM';
    const ROLE_WHOLESALER = 'GRO';
    const ROLE_IT = 'INFO';
    const ROLE_GRAPHIC_DESIGNER = 'INFOGRAPHISTE';
    const ROLE_VIDEOGRAPHER = 'VIDEASTE';

    const ORDER_CANCELLATION_REVIEW_ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_MANAGER,
        self::ROLE_SECRETARY,
        self::ROLE_SALES,
        self::ROLE_PARTNER,
        self::ROLE_CASHIER,
        self::ROLE_CALL_CENTER,
        self::ROLE_COMMERCIAL_MANAGER,
        self::ROLE_WHOLESALER,
    ];

    const GENERAL_CASHIER_ELIGIBLE_ROLES = [
        self::ROLE_MANAGER,
        self::ROLE_SECRETARY,
        self::ROLE_SALES,
        self::ROLE_CASHIER,
        self::ROLE_ACCOUNTANT,
        self::ROLE_CALL_CENTER,
        self::ROLE_COMMERCIAL_MANAGER,
        self::ROLE_WHOLESALER,
    ];

    // -------------------------------------------------------
    // Helpers de rôle
    // -------------------------------------------------------
    public function isAdmin(): bool
    {
        return $this->user_type === self::ROLE_ADMIN;
    }

    public function isCallCenter(): bool
    {
        return $this->user_type === self::ROLE_CALL_CENTER;
    }

    public function isLivreur(): bool
    {
        return $this->user_type === self::ROLE_LIVREUR;
    }

    public function isSales(): bool
    {
        return $this->user_type === self::ROLE_SALES;
    }

    public function isManager(): bool
    {
        return $this->user_type === self::ROLE_MANAGER;
    }

    public function isSecretary(): bool
    {
        return $this->user_type === self::ROLE_SECRETARY;
    }

    public function isAccountant(): bool
    {
        return $this->user_type === self::ROLE_ACCOUNTANT;
    }

    public function isWholesaleSalesRole(): bool
    {
        return in_array($this->user_type, [self::ROLE_COMMERCIAL_MANAGER, self::ROLE_WHOLESALER], true);
    }

    public function isWholesaleShopResponsible(): bool
    {
        return $this->wholesaleResponsibilityLocationId() !== null;
    }

    public function wholesaleResponsibilityLocationId(): ?int
    {
        // Read the configured ID directly: rules() deliberately clears the
        // wholesale ID when it matches the default shop, but that must not
        // hide a courier's explicit responsibility for that location.
        $configuredLocationId = (int) (StockModuleSetting::query()->latest('id')->first()?->rules['wholesale_sales_location_id'] ?? 0);
        $assignedWholesaleLocationId = StockLocation::query()
            ->where('type', 'shop')->where('is_active', true)
            ->where(function ($assigned) use ($configuredLocationId): void {
                $assigned->where('responsible_user_id', $this->id);
                if ($this->primary_stock_location_id) {
                    $assigned->orWhere('id', (int) $this->primary_stock_location_id);
                }
            })
            ->where(function ($query) use ($configuredLocationId): void {
                if ($configuredLocationId > 0) {
                    $query->whereKey($configuredLocationId)->orWhere(function ($fallback): void {
                        $fallback->whereRaw('LOWER(name) LIKE ?', ['%grossiste%'])
                            ->orWhereRaw('LOWER(code) LIKE ?', ['%grossiste%']);
                    });
                    return;
                }
                $query->whereRaw('LOWER(name) LIKE ?', ['%grossiste%'])
                    ->orWhereRaw('LOWER(code) LIKE ?', ['%grossiste%']);
            })
            ->value('id');

        return $assignedWholesaleLocationId ? (int) $assignedWholesaleLocationId : null;
    }

    public function hasWholesaleAccess(): bool
    {
        // A manager remains attached to their main boutique even if an old
        // stock assignment also lists them as responsible for the wholesale shop.
        return $this->isWholesaleSalesRole() || (! $this->isManager() && $this->isWholesaleShopResponsible());
    }

    public function hasRole(string|array $roles): bool
    {
        return in_array($this->user_type, (array) $roles, true);
    }

    public function homeUrl(): string
    {
        return match ($this->user_type) {
            self::ROLE_CALL_CENTER => route('costumer.follow-up'),
            self::ROLE_ACCOUNTANT  => route('finance.dashboard'),
            self::ROLE_PARTNER     => $this->country_code ? route('partner.dashboard') : route('product'),
            self::ROLE_LIVREUR     => $this->country_code ? route('courier.public-orders.index') : route('Admin'),
            self::ROLE_SALES       => route('product'),
            self::ROLE_COMMERCIAL_MANAGER => route('product'),
            self::ROLE_WHOLESALER  => route('wholesaler.dashboard'),
            self::ROLE_CASHIER     => route('order-liste-order'),
            self::ROLE_IT          => route('employees.self-service'),
            self::ROLE_GRAPHIC_DESIGNER, self::ROLE_VIDEOGRAPHER => route('employees.self-service'),
            default                => route('Admin'),
        };
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function partnerOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'partner_id');
    }

    public function courierDocuments(): HasMany
    {
        return $this->hasMany(CourierDocument::class);
    }

    public function createdPublicOrderLinks(): HasMany
    {
        return $this->hasMany(PublicOrderLink::class, 'created_by');
    }

    public function commissions(){
        return $this->hasMany(Commission::class);
    }

    public function employeeProfile(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(EmployeeProfile::class);
    }

    public function primaryStockLocation(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'primary_stock_location_id');
    }

    public function employeePayrollPeriods(): HasMany
    {
        return $this->hasMany(EmployeePayrollPeriod::class, 'user_id');
    }
    public function wallets(){
        return $this->hasMany(Wallet::class);
    }

    public function responsibleStockLocations(): HasMany
    {
        return $this->hasMany(StockLocation::class, 'responsible_user_id');
    }

    public function createdStockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'created_by');
    }

    public function approvedStockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'approved_by');
    }

    public function requestedStockTransfers(): HasMany
    {
        return $this->hasMany(StockTransfer::class, 'requested_by');
    }

    public function createdStockCounts(): HasMany
    {
        return $this->hasMany(StockCount::class, 'created_by');
    }

    public function requestedStockAdjustments(): HasMany
    {
        return $this->hasMany(StockAdjustment::class, 'requested_by');
    }

    public function stockAuditLogs(): HasMany
    {
        return $this->hasMany(StockAuditLog::class);
    }

  
}
