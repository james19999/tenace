@php
    $active = fn (...$routes) => request()->routeIs(...$routes) ? 'active' : '';
    $employeeFinanceRoles = ['MNG', 'SCR', 'VDS', 'CSA', 'LVS', 'CALLCENTER', 'COMPTABLE', 'RCM', 'GRO', 'INFO'];
    $showEquipmentPurchases = false;
    $tontineRoles = ['ADMINUSER', 'MNG', 'COMPTABLE', 'SCR', 'VDS', 'CSA', 'LVS', 'CALLCENTER', 'RCM', 'GRO'];
    $showTontines = Auth::check() && in_array(Auth::user()->user_type, $tontineRoles, true);
    $tontinePendingCount = 0;
    if (Auth::check()) {
        $assignedGeneralCashierId = \App\Models\FinanceGeneralCashSetting::query()->whereKey(1)->value('cashier_user_id');
        if ($assignedGeneralCashierId && (int) $assignedGeneralCashierId === (int) Auth::id()) {
            $tontinePendingCount = \App\Models\FinanceTontineContributionRequest::query()->where('status', 'awaiting_payment')->count();
        }
    }
    $hasTontineAccountingMenu = Auth::check() && (in_array(Auth::user()->user_type, ['ADMINUSER', 'MNG', 'COMPTABLE', 'SCR', 'VDS', 'CSA', 'CALLCENTER', 'RCM'], true) || Auth::user()->hasWholesaleAccess());
    $storefrontOrderBadge = Auth::check()
        ? Auth::user()->unreadNotifications()->where('type', \App\Notifications\StorefrontOrderNotification::class)->count()
        : 0;
    $canceledOrderBadge = Auth::check() && in_array(Auth::user()->user_type, \App\Models\User::ORDER_CANCELLATION_REVIEW_ROLES, true)
        ? Auth::user()->unreadNotifications()->whereIn('type', [\App\Notifications\CanceledOrderNotification::class, \App\Notifications\CourierCancellationRequestNotification::class])->count()
        : 0;
    $courierCancellationBadge = Auth::check() && in_array(Auth::user()->user_type, \App\Models\User::ORDER_CANCELLATION_REVIEW_ROLES, true)
        ? Auth::user()->unreadNotifications()->where('type', \App\Notifications\CourierCancellationRequestNotification::class)->count()
        : 0;
    $courierDecisionBadge = Auth::check() && Auth::user()->user_type === \App\Models\User::ROLE_LIVREUR
        ? Auth::user()->unreadNotifications()->where('type', \App\Notifications\CourierCancellationDecisionNotification::class)->count()
        : 0;
    $courierWaitingBadge = Auth::check() && Auth::user()->user_type === \App\Models\User::ROLE_LIVREUR
        ? \App\Models\CourierOrderCancellationRequest::query()->where('courier_id', Auth::id())->where('request_type', 'waiting')->where('status', 'pending')->count()
        : 0;
    $dashboard = match (Auth::user()->user_type) {
        'PT' => ['route' => 'partner.dashboard', 'label' => 'Tableau de bord'],
        \App\Models\User::ROLE_WHOLESALER => ['route' => 'wholesaler.dashboard', 'label' => 'Tableau de bord'],
        'ADMINUSER', 'MNG', 'SCR' => ['route' => 'Admin', 'label' => 'Dashboard'],
        'VDS', 'CSA', 'CALLCENTER', 'COMPTABLE', 'RCM', \App\Models\User::ROLE_IT, \App\Models\User::ROLE_GRAPHIC_DESIGNER, \App\Models\User::ROLE_VIDEOGRAPHER => null,
        default => ['route' => 'Admin', 'label' => 'Dashboard'],
    };
    if (Auth::check() && in_array(Auth::user()->user_type, $employeeFinanceRoles, true)) {
        $showEquipmentPurchases = App\Models\FinanceEquipmentPurchaseSetting::query()->whereKey(1)->where('assignee_user_id', Auth::id())->exists()
            || App\Models\FinanceEquipmentPurchaseRequest::query()->where('assigned_to', Auth::id())->exists();
    }
@endphp
<aside class="sidebar" data-sidebar-user="{{ auth()->id() }}" wire:poll.30s>
    <nav class="navbar">
        <a class="navbar-brand brand-title" href="#">
            @php
                $settings = App\Models\Setting::all();
            @endphp
            @forelse ($settings as $setting)
                <img src="{{ url('image/', $setting->img) }}" style="background-color: white ; " alt=""
                    class="logo img-thumbnail ">{{ trim(str_replace(['🌞', '☀️', '☀', '🌻', '🌼', '🌺', '🌸'], '', $setting->name)) }}

            @empty

                <img src="{{ asset('assets/images/tena.png') }}" style="background-color: white ; " alt=""
                    class="logo img-thumbnail ">GEST +
            @endforelse
        </a>
    </nav>
    <nav class="navigation shadow-sm">
        <div class="navigation-arrow">
            <i class="material-icons">chevron_left</i>
        </div>
        <ul>

            @if($dashboard)
                <li>
                    <a href="{{ route($dashboard['route']) }}" class="{{ $active($dashboard['route']) }}">
                        <span class="icon material-icons">dashboard</span>
                        <span class="text">{{ $dashboard['label'] }}</span>
                    </a>
                </li>
            @endif

            @if(Auth::user()->user_type === 'LVS')
                <li><a href="{{ route('courier-consignments.index') }}" class="{{ $active('courier-consignments.*') }}"><span class="icon material-icons">inventory_2</span><span class="text">Ma tournée</span></a></li>
                <li><a href="{{ route('authlivrable', ['id' => Auth::id(), 'filter' => 'waiting']) }}" class="{{ request()->routeIs('authlivrable') && request('filter') === 'waiting' ? 'active' : '' }}"><span class="icon material-icons">pending_actions</span><span class="text">Commandes en attente @if($courierWaitingBadge > 0)<span class="badge badge-pill badge-danger">{{ $courierWaitingBadge > 99 ? '99+' : $courierWaitingBadge }}</span>@endif</span></a></li>
                <li><a href="{{ route('courier.orders.cancelled') }}" class="{{ $active('courier.orders.cancelled') }}"><span class="icon material-icons">cancel</span><span class="text">Commandes annulées @if($courierDecisionBadge > 0)<span class="badge badge-pill badge-danger">{{ $courierDecisionBadge > 99 ? '99+' : $courierDecisionBadge }}</span>@endif</span></a></li>
            @endif

            @if(Auth::check() && in_array(Auth::user()->user_type, ['CSA', 'PT', 'RCM', 'GRO', 'COMPTABLE'], true))
                <li><a href="{{ route('order-cancel-list') }}" class="{{ $active('order-cancel-list') }}"><span class="icon material-icons">cancel</span><span class="text">Commandes annulées @if($courierCancellationBadge > 0)<span class="badge badge-pill badge-danger">{{ $courierCancellationBadge > 99 ? '99+' : $courierCancellationBadge }}</span>@endif</span></a></li>
            @endif

            @if(Auth::user()->isWholesaleShopResponsible() && !Auth::user()->isWholesaleSalesRole())
                <li><a href="{{ route('wholesaler.dashboard') }}" class="{{ $active('wholesaler.dashboard') }}"><span class="icon material-icons">dashboard</span><span class="text">Boutique grossiste</span></a></li>
                <li><a href="{{ route('product') }}" class="{{ $active('product') }}"><span class="icon material-icons">store</span><span class="text">Produits</span></a></li>
                <li><a href="{{ route('productcart') }}" class="{{ $active('productcart') }}"><span class="icon material-icons">add_shopping_cart</span><span class="text">Panier <span class="badge badge-pill badge-danger js-cart-count">{{ $cartCount }}</span></span></a></li>
                <li><a href="{{ route('order') }}" class="{{ $active('order', 'ordershow') }}"><span class="icon material-icons">shopping_cart</span><span class="text">Commandes grossistes</span></a></li>
                <li><a href="{{ route('finance.remittances.index') }}" class="{{ $active('finance.remittances.*') }}"><span class="icon material-icons">payments</span><span class="text">Remises grossiste</span></a></li>
            @endif

            @if(in_array(Auth::user()->user_type, ['ADMINUSER', 'MNG', 'SCR', 'VDS', 'CSA', 'LVS', 'CALLCENTER', 'COMPTABLE', 'RCM', 'GRO', 'INFO', 'INFOGRAPHISTE', 'VIDEASTE'], true))
                <li><a href="{{ route('employees.self-service') }}" class="{{ $active('employees.self-service') }}"><span class="icon material-icons">badge</span><span class="text">Mon espace personnel</span></a></li>
                @if(app(\App\Services\YearEndRewardService::class)->canView(Auth::user()))
                    <li><a href="{{ route('year-end-rewards.index') }}" class="{{ $active('year-end-rewards.*') }}"><span class="icon material-icons">redeem</span><span class="text">Récompenses fin d’année</span></a></li>
                @endif
                @if($showEquipmentPurchases)
                    <li><a href="{{ route('employees.self-service.purchases.index') }}" class="{{ $active('employees.self-service.purchases.*') }}"><span class="icon material-icons">shopping_bag</span><span class="text">Achats de matériel</span></a></li>
                @endif
            @endif

            @if($financeBadges['general_cashier'] ?? false)
                <li><a href="{{ route('courier-bonuses.payouts') }}" class="{{ $active('courier-bonuses.payouts') }}"><span class="icon material-icons">payments</span><span class="text">Primes livreurs · caisse générale @if(($financeBadges['courier_bonus_payouts'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['courier_bonus_payouts'] > 99 ? '99+' : $financeBadges['courier_bonus_payouts'] }}</span>@endif</span></a></li>
                <li><a href="{{ route('employee-daily-bonuses.payouts.index') }}" class="{{ $active('employee-daily-bonuses.payouts.*') }}"><span class="icon material-icons">paid</span><span class="text">Primes journalières @if(($financeBadges['employee_daily_bonus_payouts'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['employee_daily_bonus_payouts'] > 99 ? '99+' : $financeBadges['employee_daily_bonus_payouts'] }}</span>@endif</span></a></li>
            @endif

            @if($showTontines && !$hasTontineAccountingMenu)
                <li>
                    <a href="#tontineAccountingCollapse" class="{{ $active('finance.tontines.*') }}" data-toggle="collapse" aria-expanded="{{ request()->routeIs('finance.tontines.*') ? 'true' : 'false' }}">
                        <span class="caret material-icons">arrow_right</span>
                        <span class="icon material-icons">money</span>
                        <span class="text">Comptabilité</span>
                    </a>
                    <ul class="collapse {{ $active('finance.tontines.*') ? 'show' : '' }}" id="tontineAccountingCollapse">
                        <li><a href="{{ route('finance.tontines.index') }}" class="{{ $active('finance.tontines.*') }}"><span class="icon material-icons">savings</span><span class="text">Tontines @if($tontinePendingCount > 0)<span class="badge badge-pill badge-danger">{{ $tontinePendingCount > 99 ? '99+' : $tontinePendingCount }}</span>@endif</span></a></li>
                    </ul>
                </li>
            @endif

            @if (in_array(Auth::user()->user_type, ['SCR', 'VDS', 'CSA', 'CALLCENTER', 'RCM'], true))
                <li>
                    <a href="#financeOperationalCollapse" class="{{ $active('finance.*') }}" data-toggle="collapse" aria-expanded="{{ request()->routeIs('finance.*') ? 'true' : 'false' }}">
                        <span class="caret material-icons">arrow_right</span>
                        <span class="icon material-icons">money</span>
                        <span class="text">Comptabilité @if(($financeBadges['total'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['total'] > 99 ? '99+' : $financeBadges['total'] }}</span>@endif</span>
                    </a>
                    <ul class="collapse {{ $active('finance.*') ? 'show' : '' }}" id="financeOperationalCollapse">
                        <li><a href="{{ route('finance.dashboard') }}" class="{{ $active('finance.dashboard') }}"><span class="icon material-icons">point_of_sale</span><span class="text">{{ (Auth::user()->isAdmin() || ($financeBadges['general_cashier'] ?? false)) ? 'Caisse générale' : (Auth::user()->isAccountant() ? 'Trésorerie boutiques' : (in_array(Auth::user()->user_type, ['RCM', 'GRO'], true) ? 'Trésorerie grossiste' : 'Trésorerie boutique')) }} @if(($financeBadges['treasury'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['treasury'] }}</span>@endif</span></a></li>
                        <li><a href="{{ route('finance.remittances.index') }}" class="{{ $active('finance.remittances.*') }}"><span class="icon material-icons">payments</span><span class="text">{{ Auth::user()->user_type === 'RCM' ? 'Remises grossiste' : 'Remises boutiques' }} @if(($financeBadges['remittances'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['remittances'] > 99 ? '99+' : $financeBadges['remittances'] }}</span>@endif</span></a></li>
                        <li><a href="{{ route('finance.expenses.index') }}" class="{{ $active('finance.expenses.*') }}"><span class="icon material-icons">request_quote</span><span class="text">Demandes de dépenses @if(($financeBadges['expenses'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['expenses'] }}</span>@endif</span></a></li>
                        @if($showTontines)<li><a href="{{ route('finance.tontines.index') }}" class="{{ $active('finance.tontines.*') }}"><span class="icon material-icons">savings</span><span class="text">Tontines @if($tontinePendingCount > 0)<span class="badge badge-pill badge-danger">{{ $tontinePendingCount > 99 ? '99+' : $tontinePendingCount }}</span>@endif</span></a></li>@endif
                        @if(Auth::user()->isAdmin() || ($financeBadges['general_cashier'] ?? false))<li><a href="{{ route('finance.disbursement.index') }}" class="{{ $active('finance.disbursement.*') }}"><span class="icon material-icons">account_balance_wallet</span><span class="text">Sous-caisse générale @if(($financeBadges['disbursement'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['disbursement'] }}</span>@endif</span></a></li>@endif
                        @if(Auth::user()->isAdmin() || ($financeBadges['general_cashier'] ?? false))<li><a href="{{ route('finance.suppliers.index') }}" class="{{ $active('finance.suppliers.*') }}"><span class="icon material-icons">receipt_long</span><span class="text">Factures fournisseurs @if(($financeBadges['suppliers'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['suppliers'] }}</span>@endif</span></a></li>@endif
                    </ul>
                </li>
            @endif

            @if (Auth::user()->user_type == 'LVS' && Auth::user()->country_code)
                <li>
                    <a href="{{ route('courier.public-orders.index') }}" class="{{ $active('courier.public-orders.*') }}">
                        <span class="icon material-icons">local_shipping</span>
                        <span class="text">Commandes partenaires</span>
                    </a>
                </li>
            @endif

            @if (Auth::user()->user_type == 'ADMINUSER')
                <li>
                    <a href="#adminAccountingCollapse" class="{{ $active('finance.*') }}" data-toggle="collapse">
                        <span class="caret material-icons">arrow_right</span>
                        <span class="icon material-icons">money</span>
                        <span class="text">Comptabilité @if(($financeBadges['total'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['total'] > 99 ? '99+' : $financeBadges['total'] }}</span>@endif</span>
                    </a>

                    <ul class="collapse {{ $active('finance.*') ? 'show' : '' }}" id="adminAccountingCollapse">
                        <li><a href="{{ route('finance.dashboard') }}" class="{{ $active('finance.dashboard') }}"><span class="icon material-icons">point_of_sale</span><span class="text">{{ (Auth::user()->isAdmin() || ($financeBadges['general_cashier'] ?? false)) ? 'Caisse générale' : (Auth::user()->isAccountant() ? 'Trésorerie boutiques' : (in_array(Auth::user()->user_type, ['RCM', 'GRO'], true) ? 'Trésorerie grossiste' : 'Trésorerie boutique')) }} @if(($financeBadges['treasury'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['treasury'] }}</span>@endif</span></a></li>
                        <li><a href="{{ route('finance.remittances.index') }}" class="{{ $active('finance.remittances.*') }}"><span class="icon material-icons">payments</span><span class="text">Remises boutiques et grossiste @if(($financeBadges['remittances'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['remittances'] }}</span>@endif</span></a></li>
                        <li><a href="{{ route('finance.expenses.index') }}" class="{{ $active('finance.expenses.*') }}"><span class="icon material-icons">request_quote</span><span class="text">Dépenses · validations @if(($financeBadges['expenses'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['expenses'] }}</span>@endif</span></a></li>
                        @if($showTontines)<li><a href="{{ route('finance.tontines.index') }}" class="{{ $active('finance.tontines.*') }}"><span class="icon material-icons">savings</span><span class="text">Tontines @if($tontinePendingCount > 0)<span class="badge badge-pill badge-danger">{{ $tontinePendingCount > 99 ? '99+' : $tontinePendingCount }}</span>@endif</span></a></li>@endif
                        @if(Auth::user()->isAdmin() || ($financeBadges['general_cashier'] ?? false))<li><a href="{{ route('finance.disbursement.index') }}" class="{{ $active('finance.disbursement.*') }}"><span class="icon material-icons">account_balance_wallet</span><span class="text">Sous-caisse générale @if(($financeBadges['disbursement'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['disbursement'] }}</span>@endif</span></a></li>@endif
                        @if(Auth::user()->isAdmin() || ($financeBadges['general_cashier'] ?? false))<li><a href="{{ route('finance.suppliers.index') }}" class="{{ $active('finance.suppliers.*') }}"><span class="icon material-icons">receipt_long</span><span class="text">Factures fournisseurs @if(($financeBadges['suppliers'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['suppliers'] }}</span>@endif</span></a></li>@endif
                        <li><a href="{{ route('finance.management.index') }}" class="{{ $active('finance.management.*') }}"><span class="icon material-icons">manage_accounts</span><span class="text">Suivi financier avancé</span></a></li>
                        <li><a href="{{ route('finance.responsible-bonuses.index') }}" class="{{ $active('finance.responsible-bonuses.*') }}"><span class="icon material-icons">workspace_premium</span><span class="text">Primes des responsables</span></a></li>
                        @if(Auth::user()->isAdmin())<li><a href="{{ route('finance.daily-summary.index') }}" class="{{ $active('finance.daily-summary.*') }}"><span class="icon material-icons">today</span><span class="text">Résumé du jour</span></a></li>@endif
                        <li><a href="{{ route('finance.shop-daily-performance.index') }}" class="{{ $active('finance.shop-daily-performance.*') }}"><span class="icon material-icons">trending_up</span><span class="text">Performance boutiques</span></a></li>
                        @if(Auth::user()->isAdmin())<li><a href="{{ route('finance.loans.index') }}" class="{{ $active('finance.loans.*') }}"><span class="icon material-icons">account_balance</span><span class="text">Emprunts bancaires</span></a></li>@endif
                        <li><a href="{{ route('finance.compartments.index') }}" class="{{ $active('finance.compartments.*') }}"><span class="icon material-icons">pie_chart</span><span class="text">Répartition des fonds</span></a></li>
                        <li><a href="{{ route('finance.director-wallet.index') }}" class="{{ $active('finance.director-wallet.*') }}"><span class="icon material-icons">account_balance_wallet</span><span class="text">Portefeuille du DG</span></a></li>
                        <li><a href="{{ route('finance.reports.index') }}" class="{{ $active('finance.reports.*') }}"><span class="icon material-icons">description</span><span class="text">Rapports et exports</span></a></li>
                        <li><a href="{{ route('finance.management-reports.expenses') }}" class="{{ $active('finance.management-reports.expenses*') }}"><span class="icon material-icons">receipt_long</span><span class="text">Fiche globale des dépenses</span></a></li>
                        <li><a href="{{ route('finance.management-reports.annual') }}" class="{{ $active('finance.management-reports.annual*') }}"><span class="icon material-icons">insights</span><span class="text">Rapport général annuel</span></a></li>
                        <li><a href="{{ route('finance.historical-expenses.index') }}" class="{{ $active('finance.historical-expenses*') }}"><span class="icon material-icons">history_edu</span><span class="text">Dépenses historiques</span></a></li>
                        <li><a href="{{ route('finance.profitability.index') }}" class="{{ $active('finance.profitability.*') }}"><span class="icon material-icons">query_stats</span><span class="text">Rentabilité</span></a></li>
                        <li><a href="{{ route('finance.audit.index') }}" class="{{ $active('finance.audit.*') }}"><span class="icon material-icons">fact_check</span><span class="text">Journal d’audit</span></a></li>
                    </ul>
                </li>
                <li>
                    <a href="{{ route('product') }}" class="{{ $active('product') }}">
                        <span class="icon material-icons">store
                        </span>
                        <span class="text">Produits</span>
                    </a>
                </li>
                <li><a href="{{ route('product-tier-prices.index') }}" class="{{ $active('product-tier-prices.*') }}"><span class="icon material-icons">sell</span><span class="text">Tarifs par quantité</span></a></li>
                <li><a href="{{ route('wholesale-monitoring.index') }}" class="{{ $active('wholesale-monitoring.*') }}"><span class="icon material-icons">groups</span><span class="text">Suivi clients grossistes</span></a></li>
                <li><a href="{{ route('quantity-promotions.index') }}" class="{{ $active('quantity-promotions.*') }}"><span class="icon material-icons">local_offer</span><span class="text">Promotions</span></a></li>
                <li>
                    <a href="#adminPartnerOrdersMenu" class="{{ $active('partner-ordering.*', 'partner-monitoring.*') }}" data-toggle="collapse" aria-expanded="{{ request()->routeIs('partner-ordering.*', 'partner-monitoring.*') ? 'true' : 'false' }}">
                        <span class="caret material-icons">arrow_right</span>
                        <span class="icon material-icons">public</span>
                        <span class="text">Commandes partenaires</span>
                    </a>
                    <ul class="collapse {{ $active('partner-ordering.*', 'partner-monitoring.*') ? 'show' : '' }}" id="adminPartnerOrdersMenu">
                        <li><a href="{{ route('partner-ordering.links') }}" class="{{ $active('partner-ordering.*') }}"><span class="icon material-icons">remove</span><span class="text">Liens de commande</span></a></li>
                        <li><a href="{{ route('partner-monitoring.index') }}" class="{{ $active('partner-monitoring.*') }}"><span class="icon material-icons">remove</span><span class="text">Suivi des partenaires</span></a></li>
                    </ul>
                </li>
                <li>
                    <a href="#adminStockControlMenu" class="{{ $active('stock-control.*') }}" data-toggle="collapse" aria-expanded="{{ request()->routeIs('stock-control.*') ? 'true' : 'false' }}">
                        <span class="caret material-icons">arrow_right</span>
                        <span class="icon material-icons">inventory_2</span>
                        <span class="text">Contrôle des stocks</span>
                    </a>
                    <ul class="collapse {{ $active('stock-control.*') ? 'show' : '' }}" id="adminStockControlMenu">
                        <li><a href="{{ route('stock-control.index') }}" class="stock-control-link {{ $active('stock-control.index') }}"><span class="icon material-icons">remove</span><span class="text">Paramètres et sites @if(($stockBadges['settings'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $stockBadges['settings'] }}</span>@endif</span></a></li>
                        <li><a href="{{ route('stock-control.balances') }}" class="stock-control-link {{ $active('stock-control.balances') }}"><span class="icon material-icons">remove</span><span class="text">État du stock @if(($stockBadges['balances'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $stockBadges['balances'] }}</span>@endif</span></a></li>
                        <li>
                            <a href="#adminStockOpsMenu" class="stock-control-link {{ request()->routeIs('stock-control.receipts.*', 'stock-control.transfers.*', 'stock-control.movements.*') ? 'active' : '' }}" data-toggle="collapse" aria-expanded="{{ request()->routeIs('stock-control.receipts.*', 'stock-control.transfers.*', 'stock-control.movements.*') ? 'true' : 'false' }}"><span class="caret material-icons">arrow_right</span><span class="text">Opérations</span></a>
                            <ul class="collapse {{ request()->routeIs('stock-control.receipts.*', 'stock-control.transfers.*', 'stock-control.movements.*') ? 'show' : '' }}" id="adminStockOpsMenu">
                                <li><a href="{{ route('stock-control.receipts.index') }}" class="stock-control-link {{ $active('stock-control.receipts.*') }}"><span class="icon material-icons">remove</span><span class="text">Réceptions @if(($stockBadges['receipts'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $stockBadges['receipts'] }}</span>@endif</span></a></li>
                                <li><a href="{{ route('stock-control.transfers.index') }}" class="stock-control-link {{ $active('stock-control.transfers.*') }}"><span class="icon material-icons">remove</span><span class="text">Transferts @if(($stockBadges['transfers'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $stockBadges['transfers'] }}</span>@endif</span></a></li>
                                <li><a href="{{ route('stock-control.movements.index') }}" class="stock-control-link {{ $active('stock-control.movements.*') }}"><span class="icon material-icons">remove</span><span class="text">Mouvements @if(($stockBadges['movements'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $stockBadges['movements'] }}</span>@endif</span></a></li>
                            </ul>
                        </li>
                        <li>
                            <a href="#adminStockReviewMenu" class="stock-control-link {{ request()->routeIs('stock-control.counts.*', 'stock-control.adjustments.*') ? 'active' : '' }}" data-toggle="collapse" aria-expanded="{{ request()->routeIs('stock-control.counts.*', 'stock-control.adjustments.*') ? 'true' : 'false' }}"><span class="caret material-icons">arrow_right</span><span class="text">Inventaires et corrections</span></a>
                            <ul class="collapse {{ request()->routeIs('stock-control.counts.*', 'stock-control.adjustments.*') ? 'show' : '' }}" id="adminStockReviewMenu">
                                <li><a href="{{ route('stock-control.counts.index') }}" class="stock-control-link {{ $active('stock-control.counts.*') }}"><span class="icon material-icons">remove</span><span class="text">Inventaires @if(($stockBadges['counts'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $stockBadges['counts'] }}</span>@endif</span></a></li>
                                <li><a href="{{ route('stock-control.adjustments.index') }}" class="stock-control-link {{ $active('stock-control.adjustments.*') }}"><span class="icon material-icons">remove</span><span class="text">Ajustements @if(($stockBadges['adjustments'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $stockBadges['adjustments'] }}</span>@endif</span></a></li>
                            </ul>
                        </li>
                        <li><a href="{{ route('stock-control.alerts.index') }}" class="stock-control-link {{ $active('stock-control.alerts.*') }}"><span class="icon material-icons">remove</span><span class="text">Alertes @if(($stockBadges['alerts'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $stockBadges['alerts'] }}</span>@endif</span></a></li>
                        @if (auth()->user()?->user_type === 'ADMINUSER')
                            <li><a href="{{ route('stock-control.audit') }}" class="stock-control-link {{ $active('stock-control.audit') }}"><span class="icon material-icons">remove</span><span class="text">Journal d’audit</span></a></li>
                        @endif
                    </ul>
                </li>
                <li>
                    <a href="{{ route('audit.products') }}" class="{{ $active('audit.products') }}">
                        <span class="icon material-icons">store
                        </span>
                        <span class="text">Audit</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('order-liste-order') }}" class="{{ $active('order-liste-order') }}">
                        <span class="icon material-icons">add_shopping_cart
                        </span>
                        <span class="text">Gestion commande</span>
                    </a>
                </li>
                <li><a href="{{ route('fair-sales-imports.index') }}" class="{{ $active('fair-sales-imports.*') }}"><span class="icon material-icons">upload_file</span><span class="text">Ventes de la foire</span></a></li>

                <li>
                    <a href="{{ route('productcart') }}" class="{{ $active('productcart') }}">
                        <span class="icon material-icons">add_shopping_cart</span>
                        <span class="text">Panier <span class="badge badge-pill badge-danger js-cart-count">{{ $cartCount }}</span></span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('order') }}" class="{{ $active('order') }}">
                        <span class="icon material-icons">shopping_cart</span>
                        <span class="text">Commandes @if($storefrontOrderBadge > 0)<span class="badge badge-pill badge-danger">{{ $storefrontOrderBadge > 99 ? '99+' : $storefrontOrderBadge }}</span>@endif</span>
                    </a>
                </li>

                <li>
                    <a href="#adminHistoryCollapse" class="{{ $active('history', 'ordered-list-orderer', 'order-report-list', 'order-cancel-list', 'trie-order-parther', 'repport-order', 'achat') }}" data-toggle="collapse">
                        <span class="caret material-icons">arrow_right</span>
                        <span class="icon material-icons">history</span>
                        <span class="text">Historiques</span>
                    </a>

                    <ul class="collapse {{ $active('history', 'ordered-list-orderer', 'order-report-list', 'order-cancel-list', 'trie-order-parther', 'repport-order', 'achat') ? 'show' : '' }}" id="adminHistoryCollapse">

                        <li>
                            <a href="{{ route('history') }}" class="{{ $active('history') }}">
                                <span class="icon material-icons">remove</span>
                                <span class="text">Commandes & produits</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('ordered-list-orderer') }}" class="{{ $active('ordered-list-orderer') }}">
                                <span class="icon material-icons">remove</span>
                                <span class="text">Commandes en cours</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('order-report-list') }}" class="{{ $active('order-report-list') }}">
                                <span class="icon material-icons">remove</span>
                                <span class="text">Commandes reprogrammées</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('order-cancel-list') }}" class="{{ $active('order-cancel-list') }}">
                                <span class="icon material-icons">remove</span>
                                <span class="text">Commandes annulées @if($courierCancellationBadge > 0)<span class="badge badge-pill badge-danger">{{ $courierCancellationBadge > 99 ? '99+' : $courierCancellationBadge }}</span>@endif</span>
                            </a>
                        </li>

                        <li>
                            <a href="{{ route('trie-order-parther') }}" class="{{ $active('trie-order-parther') }}">
                                <span class="icon material-icons">remove</span>
                                <span class="text">Partenaires</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('repport-order') }}" class="{{ $active('repport-order') }}">
                                <span class="icon material-icons">remove</span>
                                <span class="text">Rapport sur les commandes</span>
                            </a>
                        </li>
                        <li>

                            <a href=" {{ route('achat') }}
                            " class="{{ $active('achat') }}">
                                <span class="icon material-icons">
                                </span>
                                <span class="text">Achat client</span>
                            </a>
                        </li>

                    </ul>
                </li>

                <li>
                    <a href="{{ route('costumer.index') }}" class="{{ $active('costumer.index') }}">
                        <span class="icon material-icons">contact_phone</span>
                        <span class="text">Clients</span>
                    </a>
                </li>
                <li>
                    <a href="#serviceClientMenu" class="{{ $active('costumer.follow-up', 'service-cases.*', 'customer-loyalty.*') }}" data-toggle="collapse">
                        <span class="caret material-icons">arrow_right</span>
                        <span class="icon material-icons">support_agent</span>
                        <span class="text">SAV</span>
                    </a>
                    <ul class="collapse {{ $active('costumer.follow-up', 'service-cases.*', 'customer-loyalty.*') ? 'show' : '' }}" id="serviceClientMenu">
                        <li><a class="{{ $active('costumer.follow-up') }}" href="{{ route('costumer.follow-up') }}"><span class="icon material-icons">remove</span><span class="text">Relances</span></a></li>
                        <li><a class="{{ $active('service-cases.index') }}" href="{{ route('service-cases.index') }}"><span class="icon material-icons">remove</span><span class="text">Dossiers</span></a></li>
                        <li><a class="{{ $active('customer-loyalty.index') }}" href="{{ route('customer-loyalty.index') }}"><span class="icon material-icons">remove</span><span class="text">Fidélisation</span></a></li>
                    </ul>
                </li>
                <li>
                    <a href="{{ route('parthners') }}" class="{{ $active('parthners') }}">
                        <span class="icon material-icons">person
                        </span>
                        <span class="text">Partenaires</span>
                    </a>
                </li>
                <li>
                    <a href="#adminCouriersCollapse" class="{{ $active('livreurs.*', 'courier-consignments.*', 'courier-bonuses.*', 'courier-live-map.*', 'show-deliveries', 'ranking') }}" data-toggle="collapse" aria-expanded="{{ request()->routeIs('livreurs.*', 'courier-consignments.*', 'courier-bonuses.*', 'courier-live-map.*') ? 'true' : 'false' }}">
                        <span class="caret material-icons">arrow_right</span>
                        <span class="icon material-icons">directions_bike</span>
                        <span class="text">Livreurs</span>
                    </a>
                    <ul class="collapse {{ $active('livreurs.*', 'courier-consignments.*', 'courier-bonuses.*', 'courier-live-map.*', 'show-deliveries', 'ranking') ? 'show' : '' }}" id="adminCouriersCollapse">
                        <li><a href="{{ route('livreurs.index') }}" class="{{ $active('livreurs.*') }}"><span class="icon material-icons">remove</span><span class="text">Liste des livreurs</span></a></li>
                        <li><a href="{{ route('courier-consignments.index') }}" class="{{ $active('courier-consignments.*') }}"><span class="icon material-icons">remove</span><span class="text">Consignation</span></a></li>
                        <li><a href="{{ route('courier-bonuses.index') }}" class="{{ $active('courier-bonuses.*') }}"><span class="icon material-icons">remove</span><span class="text">Primes des livreurs</span></a></li>
                        <li><a href="{{ route('courier-live-map.index') }}" class="{{ $active('courier-live-map.*') }}"><span class="icon material-icons">remove</span><span class="text">Livreurs en temps réel</span></a></li>
                        <li><a href="{{ route('show-deliveries') }}" class="{{ $active('show-deliveries', 'ranking') }}"><span class="icon material-icons">remove</span><span class="text">Classement des livreurs</span></a></li>
                    </ul>
                </li>


                <li>
                    <a href="{{ route('useradminlist') }}" class="{{ $active('useradminlist') }}">
                        <span class="icon material-icons">groups</span>
                        <span class="text">Membres</span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('employees.index') }}" class="{{ $active('employees.*') }}">
                        <span class="icon material-icons">badge</span>
                        <span class="text">Dossiers employés</span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('attendance.admin') }}" class="{{ $active('attendance.admin') }}">
                        <span class="icon material-icons">fact_check</span>
                        <span class="text">Présence</span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('livrable') }}" class="{{ $active('livrable') }}">
                        <span class="icon material-icons">bike_scooter
                        </span>
                        <span class="text">Livraisons</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('consultation') }}" class="{{ $active('consultation') }}">
                        <span class="icon material-icons">calendar_today
                        </span>
                        <span class="text">Consultations</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('brouillons') }}" class="{{ $active('brouillons') }}">
                        <span class="icon material-icons">delete_sweep
                        </span>
                        <span class="text">Brouillons ({{ $counts }})</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('archivelist') }}" class="{{ $active('archivelist') }}">
                        <span class="icon material-icons">archive
                        </span>
                        <span class="text">Archive</span>
                    </a>
                </li>
                <li>
                    <a class="{{ $active('setting') }}" href="{{ route('setting') }}">
                        <span class="icon material-icons">settings
                        </span>
                        <span class="text">Paramètre</span>
                    </a>
                </li>
            @elseif (Auth::user()->user_type == 'PT')
                @if (Auth::user()->country_code)
                    <li>
                        <a href="{{ route('partner-ordering.prices', Auth::user()->country_code) }}" class="{{ $active('partner-ordering.prices*') }}">
                            <span class="icon material-icons">local_shipping</span>
                            <span class="text">Prix et livraison</span>
                        </a>
                    </li>
                @endif
                <li>
                    <a href="{{ route('partner.orders.index') }}" class="{{ $active('partner.orders.*') }}">
                        <span class="icon material-icons">inventory</span>
                        <span class="text">Commandes à traiter</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('partner.couriers.index') }}" class="{{ $active('partner.couriers.*') }}">
                        <span class="icon material-icons">directions_bike</span>
                        <span class="text">Livreurs de mon pays</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('product') }}" class="{{ $active('product') }}">
                        <span class="icon material-icons">store
                        </span>
                        <span class="text">Produits</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('productcart') }}" class="{{ $active('productcart') }}">
                        <span class="icon material-icons">add_shopping_cart</span>
                        <span class="text">Panier <span class="badge badge-pill badge-danger js-cart-count">{{ $cartCount }}</span></span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('parthnersorder') }}" class="{{ $active('parthnersorder') }}">
                        <span class="icon material-icons">receipt_long</span>
                        <span class="text">Mes commandes</span>
                    </a>
                </li>
            @elseif (Auth::user()->user_type === \App\Models\User::ROLE_WHOLESALER)
                @if(Auth::user()->isWholesaleShopResponsible())
                    <li><a href="{{ route('wholesaler.dashboard') }}" class="{{ $active('wholesaler.dashboard') }}"><span class="icon material-icons">dashboard</span><span class="text">Espace boutique grossiste</span></a></li>
                @endif
                <li>
                    <a href="{{ route('product') }}" class="{{ $active('product') }}">
                        <span class="icon material-icons">store</span>
                        <span class="text">Produits</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('productcart') }}" class="{{ $active('productcart') }}">
                        <span class="icon material-icons">add_shopping_cart</span>
                        <span class="text">Panier <span class="badge badge-pill badge-danger js-cart-count">{{ $cartCount }}</span></span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('order') }}" class="{{ $active('order') }}">
                        <span class="icon material-icons">shopping_cart</span>
                        <span class="text">Commandes grossistes</span>
                    </a>
                </li>
                <li>
                    <a href="#wholesaleRemittancesCollapse" class="{{ $active('finance.remittances.*') }}" data-toggle="collapse" aria-expanded="{{ request()->routeIs('finance.remittances.*') ? 'true' : 'false' }}">
                        <span class="caret material-icons">arrow_right</span>
                        <span class="icon material-icons">payments</span>
                        <span class="text">Remises grossiste @if(($financeBadges['remittances'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['remittances'] > 99 ? '99+' : $financeBadges['remittances'] }}</span>@endif</span>
                    </a>
                    <ul class="collapse {{ $active('finance.remittances.*') ? 'show' : '' }}" id="wholesaleRemittancesCollapse">
                        <li><a href="{{ route('finance.remittances.index') }}" class="{{ $active('finance.remittances.*') }}"><span class="icon material-icons">payments</span><span class="text">Suivi des remises</span></a></li>
                    </ul>
                </li>
                <li>
                    <a href="{{ route('finance.expenses.index') }}" class="{{ $active('finance.expenses.*') }}">
                        <span class="icon material-icons">request_quote</span>
                        <span class="text">Demandes de dépenses @if(($financeBadges['expenses'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['expenses'] > 99 ? '99+' : $financeBadges['expenses'] }}</span>@endif</span>
                    </a>
                </li>
                @if($showTontines)<li><a href="{{ route('finance.tontines.index') }}" class="{{ $active('finance.tontines.*') }}"><span class="icon material-icons">savings</span><span class="text">Tontines</span></a></li>@endif
                @if(Auth::user()->isAdmin() || ($financeBadges['general_cashier'] ?? false))<li><a href="{{ route('finance.disbursement.index') }}" class="{{ $active('finance.disbursement.*') }}"><span class="icon material-icons">account_balance_wallet</span><span class="text">Sous-caisse générale @if(($financeBadges['disbursement'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['disbursement'] }}</span>@endif</span></a></li>@endif
                @if($financeBadges['general_cashier'] ?? false)<li><a href="{{ route('finance.suppliers.index') }}" class="{{ $active('finance.suppliers.*') }}"><span class="icon material-icons">receipt_long</span><span class="text">Factures fournisseurs @if(($financeBadges['suppliers'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['suppliers'] > 99 ? '99+' : $financeBadges['suppliers'] }}</span>@endif</span></a></li>@endif
                @if(Auth::user()->isLivreur())
                    <li><a href="{{ route('authlivrable', Auth::id()) }}" class="{{ $active('authlivrable') }}"><span class="icon material-icons">assignment_ind</span><span class="text">Mes livraisons</span></a></li>
                    <li><a href="{{ route('livrable') }}" class="{{ $active('livrable') }}"><span class="icon material-icons">two_wheeler</span><span class="text">Livraisons</span></a></li>
                    <li><a href="{{ route('show-deliveries') }}" class="{{ $active('show-deliveries') }}"><span class="icon material-icons">leaderboard</span><span class="text">Classement</span></a></li>
                @endif
            @elseif (Auth::user()->user_type === \App\Models\User::ROLE_COMMERCIAL_MANAGER)
                <li>
                    <a href="{{ route('product') }}" class="{{ $active('product') }}">
                        <span class="icon material-icons">store</span>
                        <span class="text">Produits</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('productcart') }}" class="{{ $active('productcart') }}">
                        <span class="icon material-icons">add_shopping_cart</span>
                        <span class="text">Panier <span class="badge badge-pill badge-danger js-cart-count">{{ $cartCount }}</span></span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('order') }}" class="{{ $active('order') }}">
                        <span class="icon material-icons">shopping_cart</span>
                        <span class="text">Commandes grossistes</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('wholesale-monitoring.index') }}" class="{{ $active('wholesale-monitoring.*') }}">
                        <span class="icon material-icons">insights</span>
                        <span class="text">Suivi grossistes</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('commercial-manager.couriers.create') }}" class="{{ $active('commercial-manager.couriers.*') }}">
                        <span class="icon material-icons">two_wheeler</span>
                        <span class="text">Livreurs</span>
                    </a>
                </li>
            @elseif(Auth::user()->user_type == 'VDS')
                <li>
                    <a href="#vdsHistoryCollapse" class="{{ $active('history', 'ordered-list-orderer', 'order-report-list', 'order-cancel-list') }}" data-toggle="collapse">
                        <span class="caret material-icons">arrow_right</span>
                        <span class="icon material-icons">history</span>
                        <span class="text">Historiques</span>
                    </a>

                    <ul class="collapse {{ $active('history', 'ordered-list-orderer', 'order-report-list', 'order-cancel-list') ? 'show' : '' }}" id="vdsHistoryCollapse">

                        <li>
                            <a href="{{ route('history') }}" class="{{ $active('history') }}">
                                <span class="icon material-icons">remove</span>
                                <span class="text">Commandes & produits</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('ordered-list-orderer') }}" class="{{ $active('ordered-list-orderer') }}">
                                <span class="icon material-icons">remove</span>
                                <span class="text">Commandes en cours</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('order-report-list') }}" class="{{ $active('order-report-list') }}">
                                <span class="icon material-icons">remove</span>
                                <span class="text">Commandes reprogrammées</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('order-cancel-list') }}" class="{{ $active('order-cancel-list') }}">
                                <span class="icon material-icons">remove</span>
                                <span class="text">Commandes annulées @if($courierCancellationBadge > 0)<span class="badge badge-pill badge-danger">{{ $courierCancellationBadge > 99 ? '99+' : $courierCancellationBadge }}</span>@endif</span>
                            </a>
                        </li>
                    </ul>
                </li>
                <li>
                    <a href="{{ route('product') }}" class="{{ $active('product') }}">
                        <span class="icon material-icons">store
                        </span>
                        <span class="text">Produits</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('productcart') }}" class="{{ $active('productcart') }}">
                        <span class="icon material-icons">add_shopping_cart</span>
                        <span class="text">Panier <span class="badge badge-pill badge-danger js-cart-count">{{ $cartCount }}</span></span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('order-liste-order') }}" class="{{ $active('order-liste-order') }}">
                        <span class="icon material-icons">add_shopping_cart
                        </span>
                        <span class="text">Gestion commande @if($storefrontOrderBadge > 0)<span class="badge badge-pill badge-danger">{{ $storefrontOrderBadge > 99 ? '99+' : $storefrontOrderBadge }}</span>@endif</span>
                    </a>
                </li>
            @elseif (Auth::user()->user_type == 'CSA')
                <li>
                    <a href="{{ route('order') }}" class="{{ $active('order') }}">
                        <span class="icon material-icons">shopping_cart</span>
                        <span class="text">Commandes @if($storefrontOrderBadge > 0)<span class="badge badge-pill badge-danger">{{ $storefrontOrderBadge > 99 ? '99+' : $storefrontOrderBadge }}</span>@endif</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('order-liste-order') }}" class="{{ $active('order-liste-order') }}">
                        <span class="icon material-icons">add_shopping_cart
                        </span>
                        <span class="text">Gestion commande</span>
                    </a>
                </li>
            @elseif (Auth::user()->user_type == 'MNG')
                <li>
                    <a href="#mngCouriersCollapse" class="{{ $active('livreurs.*', 'courier-consignments.*', 'courier-bonuses.*', 'courier-live-map.*', 'show-deliveries', 'ranking') }}" data-toggle="collapse" aria-expanded="{{ request()->routeIs('livreurs.*', 'courier-consignments.*', 'courier-bonuses.*', 'courier-live-map.*') ? 'true' : 'false' }}">
                        <span class="caret material-icons">arrow_right</span>
                        <span class="icon material-icons">directions_bike</span>
                        <span class="text">Livreurs</span>
                    </a>
                    <ul class="collapse {{ $active('livreurs.*', 'courier-consignments.*', 'courier-bonuses.*', 'courier-live-map.*', 'show-deliveries', 'ranking') ? 'show' : '' }}" id="mngCouriersCollapse">
                        <li><a href="{{ route('livreurs.index') }}" class="{{ $active('livreurs.*') }}"><span class="icon material-icons">remove</span><span class="text">Liste des livreurs</span></a></li>
                        <li><a href="{{ route('courier-consignments.index') }}" class="{{ $active('courier-consignments.*') }}"><span class="icon material-icons">remove</span><span class="text">Consignation</span></a></li>
                        <li><a href="{{ route('courier-bonuses.index') }}" class="{{ $active('courier-bonuses.*') }}"><span class="icon material-icons">remove</span><span class="text">Primes des livreurs</span></a></li>
                        <li><a href="{{ route('courier-live-map.index') }}" class="{{ $active('courier-live-map.*') }}"><span class="icon material-icons">remove</span><span class="text">Livreurs en temps réel</span></a></li>
                        <li><a href="{{ route('show-deliveries') }}" class="{{ $active('show-deliveries', 'ranking') }}"><span class="icon material-icons">remove</span><span class="text">Classement des livreurs</span></a></li>
                    </ul>
                </li>
                <li>
                    <a href="#mngComptaCollapse" class="{{ $active('finance.*') }}" data-toggle="collapse" aria-expanded="{{ request()->routeIs('finance.*') ? 'true' : 'false' }}">
                        <span class="caret material-icons">arrow_right</span>
                        <span class="icon material-icons">money</span>
                        <span class="text">Comptabilité @if(($financeBadges['total'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['total'] > 99 ? '99+' : $financeBadges['total'] }}</span>@endif</span>
                    </a>
                    <ul class="collapse {{ $active('finance.*') ? 'show' : '' }}" id="mngComptaCollapse">
                        <li><a href="{{ route('finance.dashboard') }}" class="{{ $active('finance.dashboard') }}"><span class="icon material-icons">point_of_sale</span><span class="text">{{ (Auth::user()->isAdmin() || ($financeBadges['general_cashier'] ?? false)) ? 'Caisse générale' : (Auth::user()->isAccountant() ? 'Trésorerie boutiques' : (in_array(Auth::user()->user_type, ['RCM', 'GRO'], true) ? 'Trésorerie grossiste' : 'Trésorerie boutique')) }} @if(($financeBadges['treasury'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['treasury'] }}</span>@endif</span></a></li>
                        <li><a href="{{ route('finance.remittances.index') }}" class="{{ $active('finance.remittances.*') }}"><span class="icon material-icons">payments</span><span class="text">Remises boutiques @if(($financeBadges['remittances'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['remittances'] }}</span>@endif</span></a></li>
                        <li><a href="{{ route('finance.expenses.index') }}" class="{{ $active('finance.expenses.*') }}"><span class="icon material-icons">request_quote</span><span class="text">Demandes de dépenses @if(($financeBadges['expenses'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['expenses'] }}</span>@endif</span></a></li>
                        @if($showTontines)<li><a href="{{ route('finance.tontines.index') }}" class="{{ $active('finance.tontines.*') }}"><span class="icon material-icons">savings</span><span class="text">Tontines @if($tontinePendingCount > 0)<span class="badge badge-pill badge-danger">{{ $tontinePendingCount > 99 ? '99+' : $tontinePendingCount }}</span>@endif</span></a></li>@endif
                        @if(Auth::user()->isAdmin() || ($financeBadges['general_cashier'] ?? false))<li><a href="{{ route('finance.disbursement.index') }}" class="{{ $active('finance.disbursement.*') }}"><span class="icon material-icons">account_balance_wallet</span><span class="text">Sous-caisse générale @if(($financeBadges['disbursement'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['disbursement'] }}</span>@endif</span></a></li>@endif
                        @if(Auth::user()->isAdmin() || ($financeBadges['general_cashier'] ?? false))<li><a href="{{ route('finance.suppliers.index') }}" class="{{ $active('finance.suppliers.*') }}"><span class="icon material-icons">receipt_long</span><span class="text">Factures fournisseurs @if(($financeBadges['suppliers'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['suppliers'] }}</span>@endif</span></a></li>@endif
                    </ul>
                </li>
                <li><a href="{{ route('dg-appointments.index') }}" class="{{ $active('dg-appointments.*') }}"><span class="icon material-icons">event</span><span class="text">Rendez-vous DG</span></a></li>
                <li>
                    <a href="{{ route('partner-ordering.links') }}" class="{{ $active('partner-ordering.*') }}">
                        <span class="icon material-icons">public</span>
                        <span class="text">Commandes partenaires</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('product') }}" class="{{ $active('product') }}">
                        <span class="icon material-icons">store</span>
                        <span class="text">Produits</span>
                    </a>
                </li>
                <li><a href="{{ route('product-tier-prices.index') }}" class="{{ $active('product-tier-prices.*') }}"><span class="icon material-icons">sell</span><span class="text">Tarifs par quantité</span></a></li>
                <li>
                    <a href="#mngStockControlMenu" class="{{ $active('stock-control.*') }}" data-toggle="collapse" aria-expanded="{{ request()->routeIs('stock-control.*') ? 'true' : 'false' }}">
                        <span class="caret material-icons">arrow_right</span>
                        <span class="icon material-icons">inventory_2</span>
                        <span class="text">Contrôle des stocks</span>
                    </a>
                    <ul class="collapse {{ $active('stock-control.*') ? 'show' : '' }}" id="mngStockControlMenu">
                        <li>
                            <a href="#mngStockOpsMenu" class="{{ request()->routeIs('stock-control.receipts.*', 'stock-control.transfers.*', 'stock-control.movements.*') ? 'active' : '' }}" data-toggle="collapse" aria-expanded="{{ request()->routeIs('stock-control.receipts.*', 'stock-control.transfers.*', 'stock-control.movements.*') ? 'true' : 'false' }}"><span class="caret material-icons">arrow_right</span><span class="text">Opérations</span></a>
                            <ul class="collapse {{ request()->routeIs('stock-control.receipts.*', 'stock-control.transfers.*', 'stock-control.movements.*') ? 'show' : '' }}" id="mngStockOpsMenu">
                                <li><a href="{{ route('stock-control.receipts.index') }}" class="{{ $active('stock-control.receipts.*') }}"><span class="icon material-icons">remove</span><span class="text">Réceptions @if(($stockBadges['receipts'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $stockBadges['receipts'] }}</span>@endif</span></a></li>
                                <li><a href="{{ route('stock-control.transfers.index') }}" class="{{ $active('stock-control.transfers.*') }}"><span class="icon material-icons">remove</span><span class="text">Transferts @if(($stockBadges['transfers'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $stockBadges['transfers'] }}</span>@endif</span></a></li>
                                <li><a href="{{ route('stock-control.movements.index') }}" class="{{ $active('stock-control.movements.*') }}"><span class="icon material-icons">remove</span><span class="text">Mouvements @if(($stockBadges['movements'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $stockBadges['movements'] }}</span>@endif</span></a></li>
                            </ul>
                        </li>
                        <li>
                            <a href="#mngStockReviewMenu" class="{{ request()->routeIs('stock-control.counts.*', 'stock-control.adjustments.*') ? 'active' : '' }}" data-toggle="collapse" aria-expanded="{{ request()->routeIs('stock-control.counts.*', 'stock-control.adjustments.*') ? 'true' : 'false' }}"><span class="caret material-icons">arrow_right</span><span class="text">Inventaires et corrections</span></a>
                            <ul class="collapse {{ request()->routeIs('stock-control.counts.*', 'stock-control.adjustments.*') ? 'show' : '' }}" id="mngStockReviewMenu">
                                <li><a href="{{ route('stock-control.counts.index') }}" class="{{ $active('stock-control.counts.*') }}"><span class="icon material-icons">remove</span><span class="text">Inventaires @if(($stockBadges['counts'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $stockBadges['counts'] }}</span>@endif</span></a></li>
                                <li><a href="{{ route('stock-control.adjustments.index') }}" class="{{ $active('stock-control.adjustments.*') }}"><span class="icon material-icons">remove</span><span class="text">Ajustements @if(($stockBadges['adjustments'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $stockBadges['adjustments'] }}</span>@endif</span></a></li>
                            </ul>
                        </li>
                        <li><a href="{{ route('stock-control.alerts.index') }}" class="{{ $active('stock-control.alerts.*') }}"><span class="icon material-icons">remove</span><span class="text">Alertes @if(($stockBadges['alerts'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $stockBadges['alerts'] }}</span>@endif</span></a></li>
                    </ul>
                </li>
                <li>
                    <a href="{{ route('order-liste-order') }}" class="{{ $active('order-liste-order') }}">
                        <span class="icon material-icons">add_shopping_cart</span>
                        <span class="text">Gestion commande</span>
                    </a>
                </li>
                <li><a href="{{ route('fair-sales-imports.index') }}" class="{{ $active('fair-sales-imports.*') }}"><span class="icon material-icons">upload_file</span><span class="text">Ventes de la foire</span></a></li>
                <li>
                    <a href="{{ route('productcart') }}" class="{{ $active('productcart') }}">
                        <span class="icon material-icons">add_shopping_cart</span>
                        <span class="text">Panier <span class="badge badge-pill badge-danger js-cart-count">{{ $cartCount }}</span></span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('order') }}" class="{{ $active('order') }}">
                        <span class="icon material-icons">shopping_cart</span>
                        <span class="text">Commandes @if($storefrontOrderBadge > 0)<span class="badge badge-pill badge-danger">{{ $storefrontOrderBadge > 99 ? '99+' : $storefrontOrderBadge }}</span>@endif</span>
                    </a>
                </li>
                <li>
                    <a href="#mngHistoryCollapse" class="{{ $active('history', 'ordered-list-orderer', 'order-report-list', 'order-cancel-list', 'repport-order', 'achat') }}" data-toggle="collapse">
                        <span class="caret material-icons">arrow_right</span>
                        <span class="icon material-icons">history</span>
                        <span class="text">Historiques</span>
                    </a>
                    <ul class="collapse {{ $active('history', 'ordered-list-orderer', 'order-report-list', 'order-cancel-list', 'repport-order', 'achat') ? 'show' : '' }}" id="mngHistoryCollapse">
                        <li>
                            <a href="{{ route('history') }}" class="{{ $active('history') }}">
                                <span class="icon material-icons">remove</span>
                                <span class="text">Commandes & produits</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('ordered-list-orderer') }}" class="{{ $active('ordered-list-orderer') }}">
                                <span class="icon material-icons">remove</span>
                                <span class="text">Commandes en cours</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('order-report-list') }}" class="{{ $active('order-report-list') }}">
                                <span class="icon material-icons">remove</span>
                                <span class="text">Commandes reprogrammées</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('order-cancel-list') }}" class="{{ $active('order-cancel-list') }}">
                                <span class="icon material-icons">remove</span>
                                <span class="text">Commandes annulées @if($courierCancellationBadge > 0)<span class="badge badge-pill badge-danger">{{ $courierCancellationBadge > 99 ? '99+' : $courierCancellationBadge }}</span>@endif</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('repport-order') }}" class="{{ $active('repport-order') }}">
                                <span class="icon material-icons">remove</span>
                                <span class="text">Rapport sur les commandes</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('achat') }}" class="{{ $active('achat') }}">
                                <span class="icon material-icons">remove</span>
                                <span class="text">Achat client</span>
                            </a>
                        </li>
                    </ul>
                </li>
                <li>
                    <a href="{{ route('livrable') }}" class="{{ $active('livrable') }}">
                        <span class="icon material-icons">motorcycle</span>
                        <span class="text">Livrables</span>
                    </a>
                </li>
                <li>
                    <a href="#mngServiceClientMenu" class="{{ $active('service-cases.*') }}" data-toggle="collapse">
                        <span class="caret material-icons">arrow_right</span>
                        <span class="icon material-icons">support_agent</span>
                        <span class="text">SAV</span>
                    </a>
                    <ul class="collapse {{ $active('service-cases.*') ? 'show' : '' }}" id="mngServiceClientMenu">
                        <li>
                            <a href="{{ route('service-cases.index') }}" class="{{ $active('service-cases.index') }}">
                                <span class="icon material-icons">remove</span>
                                <span class="text">Dossiers</span>
                            </a>
                        </li>
                    </ul>
                </li>
            @elseif (Auth::user()->user_type == 'COMPTABLE')
                <li>
                    <a href="{{ route('stock-control.balances') }}" class="{{ $active('stock-control.balances') }}">
                        <span class="icon material-icons">inventory_2</span>
                        <span class="text">État du stock</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('stock-control.counts.index') }}" class="{{ $active('stock-control.counts.*') }}">
                        <span class="icon material-icons">fact_check</span>
                        <span class="text">Inventaire entrepôt @if(($stockBadges['counts'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $stockBadges['counts'] }}</span>@endif</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('audit.products') }}" class="{{ $active('audit.products') }}">
                        <span class="icon material-icons">fact_check</span>
                        <span class="text">Audits</span>
                    </a>
                </li>
                <li>
                    <a href="#accountantAccountingCollapse" class="{{ $active('finance.*') }}" data-toggle="collapse" aria-expanded="{{ request()->routeIs('finance.*') ? 'true' : 'false' }}">
                        <span class="caret material-icons">arrow_right</span>
                        <span class="icon material-icons">money</span>
                        <span class="text">Comptabilité @if(($financeBadges['total'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['total'] > 99 ? '99+' : $financeBadges['total'] }}</span>@endif</span>
                    </a>
                    <ul class="collapse {{ $active('finance.*') ? 'show' : '' }}" id="accountantAccountingCollapse">
                        <li><a href="{{ route('finance.dashboard') }}" class="{{ $active('finance.dashboard') }}"><span class="icon material-icons">point_of_sale</span><span class="text">{{ (Auth::user()->isAdmin() || ($financeBadges['general_cashier'] ?? false)) ? 'Caisse générale' : (Auth::user()->isAccountant() ? 'Trésorerie boutiques' : (in_array(Auth::user()->user_type, ['RCM', 'GRO'], true) ? 'Trésorerie grossiste' : 'Trésorerie boutique')) }} @if(($financeBadges['treasury'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['treasury'] }}</span>@endif</span></a></li>
                        <li><a href="{{ route('finance.remittances.index') }}" class="{{ $active('finance.remittances.*') }}"><span class="icon material-icons">payments</span><span class="text">Remises boutiques @if(($financeBadges['remittances'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['remittances'] }}</span>@endif</span></a></li>
                        <li><a href="{{ route('finance.expenses.index') }}" class="{{ $active('finance.expenses.*') }}"><span class="icon material-icons">request_quote</span><span class="text">Dépenses à contrôler @if(($financeBadges['expenses'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['expenses'] }}</span>@endif</span></a></li>
                        @if($showTontines)<li><a href="{{ route('finance.tontines.index') }}" class="{{ $active('finance.tontines.*') }}"><span class="icon material-icons">savings</span><span class="text">Tontines @if($tontinePendingCount > 0)<span class="badge badge-pill badge-danger">{{ $tontinePendingCount > 99 ? '99+' : $tontinePendingCount }}</span>@endif</span></a></li>@endif
                        @if(Auth::user()->isAdmin() || ($financeBadges['general_cashier'] ?? false))<li><a href="{{ route('finance.disbursement.index') }}" class="{{ $active('finance.disbursement.*') }}"><span class="icon material-icons">account_balance_wallet</span><span class="text">Sous-caisse générale @if(($financeBadges['disbursement'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['disbursement'] }}</span>@endif</span></a></li>@endif
                        @if(Auth::user()->isAdmin() || ($financeBadges['general_cashier'] ?? false))<li><a href="{{ route('finance.suppliers.index') }}" class="{{ $active('finance.suppliers.*') }}"><span class="icon material-icons">receipt_long</span><span class="text">Dettes fournisseurs @if(($financeBadges['suppliers'] ?? 0) > 0)<span class="badge badge-pill badge-danger">{{ $financeBadges['suppliers'] }}</span>@endif</span></a></li>@endif
                        <li><a href="{{ route('finance.management.index') }}" class="{{ $active('finance.management.*') }}"><span class="icon material-icons">manage_accounts</span><span class="text">Suivi financier avancé</span></a></li>
                        <li><a href="{{ route('finance.compartments.index') }}" class="{{ $active('finance.compartments.*') }}"><span class="icon material-icons">pie_chart</span><span class="text">Répartition des fonds</span></a></li>
                        <li><a href="{{ route('finance.reports.index') }}" class="{{ $active('finance.reports.*') }}"><span class="icon material-icons">description</span><span class="text">Rapports et exports</span></a></li>
                        <li><a href="{{ route('finance.management-reports.expenses') }}" class="{{ $active('finance.management-reports.expenses*') }}"><span class="icon material-icons">receipt_long</span><span class="text">Fiche globale des dépenses</span></a></li>
                        <li><a href="{{ route('finance.management-reports.annual') }}" class="{{ $active('finance.management-reports.annual*') }}"><span class="icon material-icons">insights</span><span class="text">Rapport général annuel</span></a></li>
                        <li><a href="{{ route('finance.historical-expenses.index') }}" class="{{ $active('finance.historical-expenses*') }}"><span class="icon material-icons">history_edu</span><span class="text">Dépenses historiques</span></a></li>
                        <li><a href="{{ route('finance.profitability.index') }}" class="{{ $active('finance.profitability.*') }}"><span class="icon material-icons">query_stats</span><span class="text">Rentabilité</span></a></li>
                        <li><a href="{{ route('finance.audit.index') }}" class="{{ $active('finance.audit.*') }}"><span class="icon material-icons">fact_check</span><span class="text">Journal d’audit</span></a></li>
                    </ul>
                </li>
            @elseif (Auth::user()->user_type == 'SCR')
                <li>
                    <a href="#scrCouriersCollapse" class="{{ $active('courier-consignments.*', 'courier-live-map.*', 'show-deliveries', 'ranking') }}" data-toggle="collapse" aria-expanded="{{ request()->routeIs('courier-consignments.*', 'courier-live-map.*') ? 'true' : 'false' }}">
                        <span class="caret material-icons">arrow_right</span>
                        <span class="icon material-icons">directions_bike</span>
                        <span class="text">Livreurs</span>
                    </a>
                    <ul class="collapse {{ $active('courier-consignments.*', 'courier-live-map.*', 'show-deliveries', 'ranking') ? 'show' : '' }}" id="scrCouriersCollapse">
                        <li><a href="{{ route('courier-consignments.index') }}" class="{{ $active('courier-consignments.*') }}"><span class="icon material-icons">remove</span><span class="text">Consignation</span></a></li>
                        <li><a href="{{ route('courier-live-map.index') }}" class="{{ $active('courier-live-map.*') }}"><span class="icon material-icons">remove</span><span class="text">Livreurs en temps réel</span></a></li>
                        <li><a href="{{ route('show-deliveries') }}" class="{{ $active('show-deliveries', 'ranking') }}"><span class="icon material-icons">remove</span><span class="text">Classement des livreurs</span></a></li>
                    </ul>
                </li>
                <li><a href="{{ route('dg-appointments.index') }}" class="{{ $active('dg-appointments.*') }}"><span class="icon material-icons">event</span><span class="text">Rendez-vous DG</span></a></li>
                <li>
                    <a href="{{ route('product') }}" class="{{ $active('product') }}">
                        <span class="icon material-icons">store</span>
                        <span class="text">Produits</span>
                    </a>
                </li>
                <li><a href="{{ route('product-tier-prices.index') }}" class="{{ $active('product-tier-prices.*') }}"><span class="icon material-icons">sell</span><span class="text">Tarifs par quantité</span></a></li>
                <li>
                    <a href="{{ route('order-liste-order') }}" class="{{ $active('order-liste-order') }}">
                        <span class="icon material-icons">add_shopping_cart</span>
                        <span class="text">Gestion commande</span>
                    </a>
                </li>
                <li><a href="{{ route('fair-sales-imports.index') }}" class="{{ $active('fair-sales-imports.*') }}"><span class="icon material-icons">upload_file</span><span class="text">Ventes de la foire</span></a></li>
                <li>
                    <a href="{{ route('productcart') }}" class="{{ $active('productcart') }}">
                        <span class="icon material-icons">add_shopping_cart</span>
                        <span class="text">Panier <span class="badge badge-pill badge-danger js-cart-count">{{ $cartCount }}</span></span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('order') }}" class="{{ $active('order') }}">
                        <span class="icon material-icons">shopping_cart</span>
                        <span class="text">Commandes @if($storefrontOrderBadge > 0)<span class="badge badge-pill badge-danger">{{ $storefrontOrderBadge > 99 ? '99+' : $storefrontOrderBadge }}</span>@endif</span>
                    </a>
                </li>
                <li><a href="{{ route('order-cancel-list') }}" class="{{ $active('order-cancel-list') }}"><span class="icon material-icons">cancel</span><span class="text">Commandes annulées @if($canceledOrderBadge > 0)<span class="badge badge-pill badge-danger">{{ $canceledOrderBadge > 99 ? '99+' : $canceledOrderBadge }}</span>@endif</span></a></li>
                <li>
                    <a href="#scrHistoryCollapse" class="{{ $active('history', 'ordered-list-orderer', 'order-report-list', 'repport-order', 'achat') }}" data-toggle="collapse">
                        <span class="caret material-icons">arrow_right</span>
                        <span class="icon material-icons">history</span>
                        <span class="text">Historiques</span>
                    </a>
                    <ul class="collapse {{ $active('history', 'ordered-list-orderer', 'order-report-list', 'repport-order', 'achat') ? 'show' : '' }}" id="scrHistoryCollapse">
                        <li>
                            <a href="{{ route('history') }}" class="{{ $active('history') }}">
                                <span class="icon material-icons">remove</span>
                                <span class="text">Commandes & produits</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('ordered-list-orderer') }}" class="{{ $active('ordered-list-orderer') }}">
                                <span class="icon material-icons">remove</span>
                                <span class="text">Commandes en cours</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('order-report-list') }}" class="{{ $active('order-report-list') }}">
                                <span class="icon material-icons">remove</span>
                                <span class="text">Commandes reprogrammées</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('repport-order') }}" class="{{ $active('repport-order') }}">
                                <span class="icon material-icons">remove</span>
                                <span class="text">Rapport sur les commandes</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('achat') }}" class="{{ $active('achat') }}">
                                <span class="icon material-icons">remove</span>
                                <span class="text">Achat client</span>
                            </a>
                        </li>
                    </ul>
                </li>
                <li>
                    <a href="{{ route('service-cases.index') }}" class="{{ $active('service-cases.index') }}">
                        <span class="icon material-icons">support_agent</span>
                        <span class="text">Dossiers</span>
                    </a>
                </li>
            @elseif (Auth::user()->user_type == 'CALLCENTER')
                <li><a href="{{ route('dg-appointments.index') }}" class="{{ $active('dg-appointments.*') }}"><span class="icon material-icons">event</span><span class="text">Rendez-vous DG</span></a></li>
                <li><a href="{{ route('product') }}" class="{{ $active('product') }}"><span class="icon material-icons">store</span><span class="text">Produits</span></a></li>
                <li><a href="{{ route('productcart') }}" class="{{ $active('productcart') }}"><span class="icon material-icons">add_shopping_cart</span><span class="text">Panier <span class="badge badge-pill badge-danger js-cart-count">{{ $cartCount }}</span></span></a></li>
                <li><a href="{{ route('order') }}" class="{{ $active('order', 'ordershow') }}"><span class="icon material-icons">shopping_cart</span><span class="text">Commandes @if($storefrontOrderBadge > 0)<span class="badge badge-pill badge-danger">{{ $storefrontOrderBadge > 99 ? '99+' : $storefrontOrderBadge }}</span>@endif</span></a></li>
                <li><a href="{{ route('order-cancel-list') }}" class="{{ $active('order-cancel-list') }}"><span class="icon material-icons">cancel</span><span class="text">Commandes annulées @if($canceledOrderBadge > 0)<span class="badge badge-pill badge-danger">{{ $canceledOrderBadge > 99 ? '99+' : $canceledOrderBadge }}</span>@endif</span></a></li>
                <li>
                    <a href="{{ route('costumer.follow-up') }}" class="{{ $active('costumer.follow-up') }}">
                        <span class="icon material-icons">support_agent</span>
                        <span class="text">SAV</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('service-cases.index') }}" class="{{ $active('service-cases.index') }}">
                        <span class="icon material-icons">support_agent</span>
                        <span class="text">Dossiers</span>
                    </a>
                </li>
            @elseif (in_array(Auth::user()->user_type, [\App\Models\User::ROLE_IT, \App\Models\User::ROLE_GRAPHIC_DESIGNER, \App\Models\User::ROLE_VIDEOGRAPHER], true))
                {{-- Les profils spécialisés disposent de leur espace personnel. --}}
            @else
                @if (in_array(Auth::user()->user_type, ['MNG', 'SCR'], true))
                    <li>
                        <a href="{{ route('service-cases.index') }}" class="{{ $active('service-cases.index') }}">
                            <span class="icon material-icons">support_agent</span>
                            <span class="text">Dossiers</span>
                        </a>
                    </li>
                @endif
                <li>
                    <a href="{{ route('authlivrable', Auth::user()->id) }}" class="{{ $active('authlivrable') }}">
                        <span class="icon material-icons">shopping_cart
                        </span>
                        <span class="text">Mes livraisons</span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('livrable') }}" class="{{ $active('livrable') }}">
                        <span class="icon material-icons">bike_scooter
                        </span>
                        <span class="text">Livraisons</span>
                    </a>
                </li>

                <li>

                    <a href=" {{ route('show-deliveries') }}
                    " class="{{ $active('show-deliveries') }}">
                        <span class="icon material-icons">calendar_today
                        </span>
                        <span class="text">Classement</span>
                    </a>
                </li>
            @endif

            <li>
                <a href="{{ route('account.settings') }}" class="{{ $active('account.settings*') }}">
                    <span class="icon material-icons">manage_accounts</span>
                    <span class="text">Paramètres du compte</span>
                </a>
            </li>

        </ul>

    </nav>


</aside>
@once
    <script>
        document.addEventListener('livewire:load', function () {
            if (!window.Livewire || window.tenaceSidebarCollapseStateHooked) return;
            window.tenaceSidebarCollapseStateHooked = true;

            var openMenusByComponent = new Map();
            var isSidebarComponent = function (component) {
                return component && component.el && component.el.matches('.sidebar');
            };

            // The sidebar polls for fresh badges. Keep the user's expanded
            // menus open when Livewire refreshes that component.
            window.Livewire.hook('message.sent', function (message, component) {
                if (!isSidebarComponent(component)) return;
                openMenusByComponent.set(component.id, Array.from(component.el.querySelectorAll('.navigation .collapse.show'))
                    .map(function (menu) { return menu.id; }));
            });

            window.Livewire.hook('message.processed', function (message, component) {
                if (!isSidebarComponent(component) || !openMenusByComponent.has(component.id)) return;

                var openIds = openMenusByComponent.get(component.id);
                openMenusByComponent.delete(component.id);
                component.el.querySelectorAll('.navigation .collapse[id]').forEach(function (menu) {
                    menu.classList.remove('collapsing');
                    menu.style.height = '';
                    menu.classList.toggle('show', openIds.includes(menu.id));
                    var trigger = component.el.querySelector('a[href="#' + menu.id + '"]');
                    if (trigger) trigger.setAttribute('aria-expanded', openIds.includes(menu.id) ? 'true' : 'false');
                });
            });
        });

        window.addEventListener('stock-notification-read', function () {
            var aside = document.querySelector('.sidebar[wire\\:id]');
            if (!aside || !window.Livewire) return;
            var component = window.Livewire.find(aside.getAttribute('wire:id'));
            if (component) component.call('refreshStockBadges');
        });

        if (!window.tenaceCartCountListener) {
            window.tenaceCartCountListener = true;
            window.addEventListener('cart-count-updated', function (event) {
                document.querySelectorAll('.js-cart-count').forEach(function (badge) {
                    badge.textContent = event.detail.count;
                });
            });
        }
    </script>
@endonce
