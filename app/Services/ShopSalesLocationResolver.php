<?php

namespace App\Services;

use App\Models\Orders\Order;
use App\Models\StockLocation;
use App\Models\User;

class ShopSalesLocationResolver
{
    public function forUser(?User $user, ?bool $wholesale = null): ?StockLocation
    {
        $rules = app(StockModuleSettingsService::class)->rules();
        $useWholesale = $wholesale ?? $user?->hasWholesaleAccess() === true;
        $locationId = $useWholesale
            ? ($user?->wholesaleResponsibilityLocationId() ?? ($rules['wholesale_sales_location_id'] ?? null))
            : null;

        if (! $useWholesale && $user) {
            if ($user->isManager()) {
                $primaryShop = StockLocation::query()->whereKey($user->primary_stock_location_id)
                    ->where('type', 'shop')->where('is_active', true)
                    ->whereRaw('LOWER(name) NOT LIKE ?', ['%grossiste%'])
                    ->whereRaw('LOWER(code) NOT LIKE ?', ['%grossiste%'])
                    ->first();
                $managedShop = $user->responsibleStockLocations()
                    ->where('type', 'shop')->where('is_active', true)
                    ->whereRaw('LOWER(name) NOT LIKE ?', ['%grossiste%'])
                    ->whereRaw('LOWER(code) NOT LIKE ?', ['%grossiste%'])
                    ->orderBy('id')->first();
                $locationId = $primaryShop?->id ?? $managedShop?->id;
                if (! $locationId) {
                    return null;
                }
            }

            if (! $locationId && $user->primary_stock_location_id) {
                $locationId = $user->primary_stock_location_id;
            }
        }

        if (! $locationId && ! $useWholesale && ! $user?->isManager()) {
            $locationId = $rules['default_sales_location_id'] ?? null;
        }

        $shop = $locationId ? $this->validShop($locationId, $useWholesale) : null;

        // Une boutique principale invalide (inactive, grossiste, ancien emplacement
        // de livreur…) ne doit pas priver l'employé de sa boutique : on retombe sur
        // la boutique de vente par défaut, comme s'il n'en avait aucune.
        if (! $shop && ! $useWholesale && $user && ! $user->isManager()) {
            $defaultId = $rules['default_sales_location_id'] ?? null;
            if ($defaultId && (int) $defaultId !== (int) $locationId) {
                $shop = $this->validShop($defaultId, false);
            }
        }

        return $shop;
    }

    private function validShop(int|string $locationId, bool $wholesale): ?StockLocation
    {
        $query = StockLocation::query()->whereKey($locationId)->where('type', 'shop')->where('is_active', true);
        if (! $wholesale) {
            $query->whereRaw('LOWER(name) NOT LIKE ?', ['%grossiste%'])
                ->whereRaw('LOWER(code) NOT LIKE ?', ['%grossiste%']);
        }

        return $query->first();
    }

    public function forOrder(Order $order, ?bool $wholesale = null): ?StockLocation
    {
        $ownerId = $order->created_user ?: $order->order_by;
        $owner = $ownerId ? User::query()->find($ownerId) : null;

        return $this->forUser($owner, $wholesale ?? (bool) $order->is_wholesale);
    }
}
