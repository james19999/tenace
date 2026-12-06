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

        $query = StockLocation::query()->whereKey($locationId)->where('type', 'shop')->where('is_active', true);
        if (! $useWholesale) {
            $query->whereRaw('LOWER(name) NOT LIKE ?', ['%grossiste%'])
                ->whereRaw('LOWER(code) NOT LIKE ?', ['%grossiste%']);
        }

        return $locationId ? $query->first() : null;
    }

    public function forOrder(Order $order, ?bool $wholesale = null): ?StockLocation
    {
        $ownerId = $order->created_user ?: $order->order_by;
        $owner = $ownerId ? User::query()->find($ownerId) : null;

        return $this->forUser($owner, $wholesale ?? (bool) $order->is_wholesale);
    }
}
