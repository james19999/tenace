@extends('layouts.admin')


@section('content')
@include('dashboard.partials.new-year-2027')

    <div class="dashboard-page">
        @if (Auth::user()->user_type !== 'LVS')
            <div class="dashboard-welcome">
                <div class="dashboard-welcome-copy">
                    <span class="dashboard-welcome-eyebrow">TENACOS · ESPACE DE PILOTAGE</span>
                    <h1>Bonjour {{ Auth::user()->name }}</h1>
                    <p>Voici un aperçu de l’activité et des commandes à suivre.</p>
                </div>
                <div class="dashboard-datetime" aria-label="Date et heure locales">
                    <div class="dashboard-date-icon"><span class="material-icons" aria-hidden="true">calendar_month</span></div>
                    <div class="dashboard-date-copy">
                        <span id="dashboard-current-date">{{ now()->locale('fr')->translatedFormat('l d F Y') }}</span>
                        <strong id="dashboard-current-time">{{ now()->format('H:i:s') }}</strong>
                        <small>Heure locale · Lomé</small>
                    </div>
                    <span class="dashboard-live-dot" aria-hidden="true"></span>
                </div>
            </div>
        @endif

        @include('employees.partials.shop-daily-performance-compact')

    <div class="row dashboard-content">
        @if (Auth::user()->user_type == 'ADMINUSER')
            <div class="col-12 col-sm-6 col-md-6 col-lg-3 dashboard-kpi-revenue">
                <div class="card shadow">
                    <div class="card-body">
                        <div class="row">
                            <div class="col">
                                <h5 class="text-uppercase text-muted mb-0 card-title">Chiffre d’affaires boutique du jour</h5><span
                                    style="font-size: 130%" class="h1 font-weight-bold mb-0">{{ number_format((float) $totalDeliveredTodayAmount, 0, ',', ' ') }} XOF</span>
                                <small class="d-block text-muted mt-2">Commandes boutique livrées</small>
                            </div>
                            <div class="col-auto col">
                                <div>
                                    <button class="btn btn-transparent-primary btn-lg btn-circle">

                                        <img src="{{ asset('assets/images/money.png') }}" width="40" height="40"
                                            alt="" srcset="">

                                    </button>


                                </div>
                            </div>
                        </div>
                        {{-- <p class="mt-3 mb-0 text-sm">

                    <span class="text-nowrap">this month</span>
                    <span class="text-success float-right ml-2"> <i class="fa fa-arrow-up"></i>
                        8%</span>
                </p> --}}
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-6 col-lg-3 dashboard-kpi-revenue">
                <div class="card shadow">
                    <div class="card-body">
                        <div class="row">
                            <div class="col">
                                <h5 class="text-uppercase text-muted mb-0 card-title">Chiffre d’affaires boutique · semaine</h5>
                                <span style="font-size: 130%" class="h1 font-weight-bold mb-0">{{ number_format((float) $totalOrdersThisWeek, 0, ',', ' ') }} XOF</span>
                                <small class="d-block text-muted mt-2">Commandes boutique livrées</small>
                            </div>
                            <div class="col-auto col">
                                <div class="btn btn-transparent-primary btn-lg btn-circle">
                                    <img src="{{ asset('assets/images/hb.png') }}" width="40" height="40" alt="">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-6 col-lg-3 dashboard-kpi-orders">
                <div class="card shadow">
                    <div class="card-body">
                        <div class="row">
                            <div class="col">
                                <h5 class="text-uppercase text-muted mb-0 card-title">Total des commandes</h5><span
                                    style="font-size: 130%" class="h1 font-weight-bold mb-0">{{ $Orderall }}</span>
                            </div>
                            <div class="col-auto col">
                                <div>
                                    <button class="btn btn-transparent-primary btn-lg btn-circle">

                                        <img src="{{ asset('assets/images/ord.png') }}" width="40" height="40"
                                            alt="" srcset="">

                                    </button>
                                </div>
                            </div>
                        </div>
                        {{-- <p class="mt-3 mb-0 text-sm">

                    <span class="text-nowrap ">since last month</span>
                    <span class="text-success float-right ml-2">
                        <i class="fa fa-arrow-up"></i>
                        3.48%</span>
                </p> --}}
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-6 col-lg-3 dashboard-kpi-orders">
                <div class="card shadow">
                    <div class="card-body">
                        <div class="row">
                            <div class="col">
                                <h5 class="text-uppercase text-muted mb-0 card-title">Commandes en cours aujourd’hui</h5><span
                                    style="font-size: 130%" class="h1 font-weight-bold mb-0">{{ $Ordered }}</span>
                            </div>
                            <div class="col-auto col">
                                <div>
                                    <button class="btn btn-transparent-primary btn-lg btn-circle">
                                        <img src="{{ asset('assets/images/ords.png') }}" width="40" height="40"
                                            alt="" srcset="">

                                    </button>
                                </div>
                            </div>
                        </div>
                        {{-- <p class="mt-3 mb-0 text-sm">
                    <span class="text-nowrap">since last month</span>
                    <span class="text-danger float-right ml-2"> <i class="fa fa-arrow-down"></i>
                        3.48%</span>
                </p> --}}
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-6 col-lg-3 dashboard-kpi-orders">
                <div class="card shadow">
                    <div class="card-body">
                        <div class="row">
                            <div class="col">
                                <h5 class="text-uppercase text-muted mb-0 card-title">Commandes livrées aujourd’hui</h5><span
                                    style="font-size: 130%" class="h1 font-weight-bold mb-0">{{ $Orderdelivered }}</span>
                            </div>
                            <div class="col-auto col">
                                <div>
                                    <button class="btn btn-transparent-primary btn-lg btn-circle">
                                        <img src="{{ asset('assets/images/reciv.png') }}" width="40" height="40"
                                            alt="" srcset="">
                                    </button>
                                </div>
                            </div>
                        </div>
                        {{-- <p class="mt-3 mb-0 text-sm">
                    <span class="text-nowrap">since last month</span>
                    <span class="text-danger float-right ml-2"> <i class="fa fa-arrow-down"></i>
                        3.48%</span>
                </p> --}}
                    </div>
                </div>
            </div>

            @include('dashboard.partials.order-status-cards')


            <div class="col-12 col-sm-6 col-md-6 col-lg-3 dashboard-kpi-revenue">
                <div class="card shadow">
                    <div class="card-body">
                        <div class="row">
                            <div class="col">
                <h5 class="text-uppercase text-muted mb-0 card-title">Chiffre d’affaires annuel boutique</h5><span
                                    style="font-size: 130%" class="h1 font-weight-bold mb-0">{{ number_format((float) $totalCommandes, 0, ',', ' ') }}
                                    XOF</span>
                            </div>
                            <div class="col-auto col">
                                <div>
                                    <button class="btn btn-transparent-primary btn-lg btn-circle">

                                        <img src="{{ asset('assets/images/chi.png') }}" width="40" height="40"
                                            alt="" srcset="">

                                    </button>


                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-6 col-lg-3 dashboard-kpi-revenue">
                <div class="card shadow">
                    <div class="card-body">
                        <h5 class="text-uppercase text-muted mb-0 card-title">Chiffre d’affaires total livré · année</h5>
                        <span style="font-size: 130%" class="h1 font-weight-bold mb-0">{{ number_format((float) $totalChiffreAffairesAnnuel, 0, ',', ' ') }} XOF</span>
                        <small class="d-block text-muted mt-2">Boutique + grossiste · produits grossistes hors frais de livraison</small>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-6 col-lg-3 dashboard-kpi-revenue">
                <div class="card shadow">
                    <div class="card-body">
                        <h5 class="text-uppercase text-muted mb-0 card-title">Chiffre d’affaires grossiste livré · année</h5>
                        <span style="font-size: 130%" class="h1 font-weight-bold mb-0">{{ number_format((float) $totalWholesaleCommandes, 0, ',', ' ') }} XOF</span>
                        <small class="d-block text-muted mt-2">Produits livrés, hors frais de livraison</small>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-6 col-lg-3 dashboard-kpi-revenue">
                <div class="card shadow">
                    <div class="card-body">
                        <h5 class="text-uppercase text-muted mb-0 card-title">Chiffre d’affaires grossiste livré · semaine</h5>
                        <span style="font-size: 130%" class="h1 font-weight-bold mb-0">{{ number_format((float) $totalWholesaleOrdersThisWeek, 0, ',', ' ') }} XOF</span>
                        <small class="d-block text-muted mt-2">Produits livrés cette semaine, hors frais de livraison</small>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-6 col-lg-3 dashboard-kpi-other">
                <a href="{{ route('rupture') }}">

                    <div class="card shadow">
                        <div class="card-body">
                            <div class="row">
                                <div class="col">
                                    <h5 class="text-uppercase text-muted mb-0 card-title">Produits en rupture</h5><span
                                        style="font-size: 130%"
                                        class="h1 font-weight-bold mb-0">{{ $rupture }}</span>
                                </div>
                                <div class="col-auto col">
                                    <div>
                                        <button class="btn btn-transparent-primary btn-lg btn-circle">
                                            <img src="{{ asset('assets/images/rup.png') }}" width="40"
                                                height="40" alt="" srcset="">
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            <a href="{{ route('finance.expenses.index') }}" class="col-12 col-sm-6 col-md-6 col-lg-3 dashboard-kpi-revenue dashboard-kpi-link">
                <div class="card shadow"><div class="card-body"><div class="row align-items-center">
                    <div class="col"><h5 class="text-uppercase text-muted mb-2 card-title">Dépenses payées cette année</h5><span class="h1 font-weight-bold mb-0">{{ number_format((float) $expensesPaidThisYear, 0, ',', ' ') }} F</span>@if(($historicalExpensesThisYear ?? 0) > 0)<small class="d-block text-muted mt-1">dont {{ number_format((float) $historicalExpensesThisYear, 0, ',', ' ') }} F du registre historique</small>@endif</div>
                    <div class="col-auto"><span class="material-icons dashboard-kpi-icon dashboard-kpi-icon-expense" aria-hidden="true">payments</span></div>
                </div></div></div>
            </a>
            <a href="{{ route('finance.expenses.index') }}" class="col-12 col-sm-6 col-md-6 col-lg-3 dashboard-kpi-orders dashboard-kpi-link">
                <div class="card shadow"><div class="card-body"><div class="row align-items-center">
                    <div class="col"><h5 class="text-uppercase text-muted mb-2 card-title">Dépenses à valider</h5><span class="h1 font-weight-bold mb-0">{{ number_format((int) $expensesAwaitingDecision, 0, ',', ' ') }}</span></div>
                    <div class="col-auto"><span class="material-icons dashboard-kpi-icon dashboard-kpi-icon-pending" aria-hidden="true">pending_actions</span></div>
                </div></div></div>
            </a>
            <a href="{{ route('finance.suppliers.index') }}" class="col-12 col-sm-6 col-md-6 col-lg-3 dashboard-kpi-revenue dashboard-kpi-link">
                <div class="card shadow"><div class="card-body"><div class="row align-items-center">
                    <div class="col"><h5 class="text-uppercase text-muted mb-2 card-title">Factures fournisseurs à payer</h5><span class="h1 font-weight-bold mb-0">{{ number_format((float) $supplierInvoicesDue, 0, ',', ' ') }} F</span></div>
                    <div class="col-auto"><span class="material-icons dashboard-kpi-icon dashboard-kpi-icon-supplier" aria-hidden="true">receipt_long</span></div>
                </div></div></div>
            </a>

            @if(!empty($yearEndStats))
                @php
                    $ye = $yearEndStats;
                    $yeFmt = fn ($v) => number_format((int) $v, 0, ',', ' ');
                    $yeRemaining = max(0, $ye['envelope_total'] - $ye['envelope_delivered_total']);
                    $yeProgress = $ye['envelope_total'] > 0 ? (int) round($ye['envelope_delivered_total'] * 100 / $ye['envelope_total']) : 0;
                @endphp
                <a href="{{ route('year-end-rewards.index') }}" class="col-12 dashboard-kpi-revenue dashboard-kpi-link dashboard-kpi-mystery">
                    <div class="card shadow"><div class="card-body">
                        <div class="row align-items-center">
                            <div class="col">
                                <h5 class="text-uppercase text-muted mb-2 card-title">Boîte mystère {{ \App\Support\YearEndRewardCatalog::YEAR }} · enveloppes à remettre</h5>
                                <span class="h1 font-weight-bold mb-0">{{ $yeFmt($ye['envelope_total']) }} F</span>
                                <small class="d-block text-muted mt-1">{{ $ye['envelope_count'] }} enveloppe{{ $ye['envelope_count'] > 1 ? 's' : '' }} pour {{ $ye['beneficiaries'] }} bénéficiaire{{ $ye['beneficiaries'] > 1 ? 's' : '' }}@if($ye['pending'] > 0) · <b class="text-warning">{{ $ye['pending'] }} attribution{{ $ye['pending'] > 1 ? 's' : '' }} à valider</b>@endif</small>
                            </div>
                            <div class="col-auto"><span class="material-icons dashboard-kpi-icon dashboard-kpi-icon-mystery" aria-hidden="true">redeem</span></div>
                        </div>
                        <div class="ye-card-stats">
                            <div><small>Déjà remis</small><b>{{ $yeFmt($ye['envelope_delivered_total']) }} F</b><span>{{ $ye['envelope_delivered_count'] }}/{{ $ye['envelope_count'] }} enveloppes</span></div>
                            <div><small>Reste à remettre</small><b>{{ $yeFmt($yeRemaining) }} F</b><span>à prévoir dans la sous-caisse</span></div>
                            <div><small>Paniers de vivres</small><b>{{ $ye['food_count'] }}</b><span>{{ $ye['food_delivered_count'] }} remis</span></div>
                            <div><small>Boîtes ouvertes</small><b>{{ $ye['opened_boxes'] }}/{{ $ye['beneficiaries'] }}</b><span>{{ $ye['retreat_count'] }} à la retraite</span></div>
                        </div>
                        <div class="ye-card-progress" role="progressbar" aria-valuenow="{{ $yeProgress }}" aria-valuemin="0" aria-valuemax="100" aria-label="Enveloppes remises : {{ $yeProgress }} %"><span style="width:{{ $yeProgress }}%"></span></div>
                    </div></div>
                </a>
                <style>
                .dashboard-kpi-icon-mystery{background:#fae9e7;color:#a33e39}
                html[data-app-theme="dark"] .dashboard-kpi-icon-mystery{background:#3a2727;color:#ff9b93}
                .ye-card-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-top:14px}
                .ye-card-stats>div{display:grid;gap:2px;padding:9px 12px;border:1px solid var(--app-border,#e9ecef);border-radius:10px}
                .ye-card-stats small{color:var(--app-muted,#8898aa);font-size:10.5px;font-weight:800;letter-spacing:.04em;text-transform:uppercase}
                .ye-card-stats b{font-size:17px}
                .ye-card-stats span{color:var(--app-muted,#8898aa);font-size:11.5px}
                .ye-card-progress{height:5px;margin-top:12px;border-radius:999px;background:var(--app-border,#e9ecef);overflow:hidden}
                .ye-card-progress span{display:block;height:100%;background:#a33e39}
                @media(max-width:767px){.ye-card-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
                </style>
            @endif

            <div class="w-100 dashboard-kpi-analytics-break"></div>

            <div class="col-12 col-sm-12 col-md-12 col-lg-6 dashboard-kpi-analytics">
                <div class="card shadow">
                    <div class="card-body">

                        <h3 class="card-title mb-4 float-sm-left">{{ $chart1->options['chart_title'] }}</h3>


                        <div>
                            {!! $chart1->renderHtml() !!}
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-12 col-md-12 col-lg-6 dashboard-kpi-analytics">
                <div class="card shadow">
                    <div class="card-body">
                        <div class="dashboard-expense-heading">
                            <div><h3 class="card-title">Dépenses payées par mois</h3><p>Sur les 12 derniers mois · règlements enregistrés dans la caisse</p></div>
                            <span class="dashboard-expense-badge">F CFA</span>
                        </div>
                        <div class="dashboard-expense-total"><small>Total payé sur 12 mois</small><strong>{{ number_format((float) $expensesLast12Months, 0, ',', ' ') }} F</strong></div>
                        <div class="dashboard-expense-chart" role="img" aria-label="Dépenses réellement payées par mois en F CFA, sur les douze derniers mois">
                            {!! $chart2->renderHtml() !!}
                        </div>

                    </div>
                </div>
            </div>
            <div class="col-12 col-md-12 col-lg-6 dashboard-kpi-analytics">
                <div class="card shadow">
                    <div class="card-body">
                        <h3 class="card-title mb-4">{{ $chart3->options['chart_title'] }}</h3>


                        {!! $chart3->renderHtml() !!}
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-12 col-md-12 col-lg-6 dashboard-kpi-analytics">
                <div class="card shadow">
                    <div class="card-body">
                        <h3 class="card-title mb-4">{{ $chart4->options['chart_title'] }}</h3>
                        {!! $chart4->renderHtml() !!}
                    </div>
                </div>
            </div>

            @include('dashboard.partials.orders-tabs')
        @elseif (Auth::user()->user_type == 'MNG')
            {{-- DASHBOARD MANAGER --}}
            <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                <div class="card shadow">
                    <div class="card-body">
                        <div class="row">
                            <div class="col">
                                <h5 class="text-uppercase text-muted mb-0 card-title">Chiffre d’affaires du jour</h5>
                                <span style="font-size: 130%" class="h1 font-weight-bold mb-0">{{ number_format((float) $OrderdeAmount, 0, ',', ' ') }} XOF</span>
                            </div>
                            <div class="col-auto col">
                                <div class="btn btn-transparent-primary btn-lg btn-circle">
                                    <img src="{{ asset('assets/images/money.png') }}" width="40" height="40" alt="">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                <div class="card shadow">
                    <div class="card-body">
                        <div class="row">
                            <div class="col">
                                <h5 class="text-uppercase text-muted mb-0 card-title">Chiffre d’affaires hebdomadaire</h5>
                                <span style="font-size: 130%" class="h1 font-weight-bold mb-0">{{ number_format((float) $totalOrdersThisWeek, 0, ',', ' ') }} XOF</span>
                                <small class="d-block text-muted mt-2">Commandes livrées cette semaine · boutique et tournées</small>
                            </div>
                            <div class="col-auto col">
                                <div class="btn btn-transparent-primary btn-lg btn-circle">
                                    <img src="{{ asset('assets/images/hb.png') }}" width="40" height="40" alt="">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                <div class="card shadow">
                    <div class="card-body">
                        <h5 class="text-uppercase text-muted mb-0 card-title">Ventes grossistes livrées aujourd’hui</h5>
                        <span style="font-size: 130%" class="h1 font-weight-bold mb-0">{{ number_format((float) $wholesaleDeliveredTodayAmount, 0, ',', ' ') }} XOF</span>
                        <small class="d-block text-muted mt-2">Produits uniquement, hors frais de livraison</small>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                <div class="card shadow">
                    <div class="card-body">
                        <div class="row">
                            <div class="col">
                                <h5 class="text-uppercase text-muted mb-0 card-title">Total des commandes</h5><span
                                    style="font-size: 130%" class="h1 font-weight-bold mb-0">{{ $Orderall }}</span>
                            </div>
                            <div class="col-auto col">
                                <div>
                                    <button class="btn btn-transparent-primary btn-lg btn-circle">
                                        <img src="{{ asset('assets/images/ord.png') }}" width="40" height="40" alt="">
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                <div class="card shadow">
                    <div class="card-body">
                        <div class="row">
                            <div class="col">
                                <h5 class="text-uppercase text-muted mb-0 card-title">Commandes en cours aujourd’hui</h5><span
                                    style="font-size: 130%" class="h1 font-weight-bold mb-0">{{ $Ordered }}</span>
                            </div>
                            <div class="col-auto col">
                                <div>
                                    <button class="btn btn-transparent-primary btn-lg btn-circle">
                                        <img src="{{ asset('assets/images/ords.png') }}" width="40" height="40" alt="">
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                <div class="card shadow">
                    <div class="card-body">
                        <div class="row">
                            <div class="col">
                                <h5 class="text-uppercase text-muted mb-0 card-title">Commandes livrées aujourd’hui</h5><span
                                    style="font-size: 130%" class="h1 font-weight-bold mb-0">{{ $Orderdelivered }}</span>
                            </div>
                            <div class="col-auto col">
                                <div>
                                    <button class="btn btn-transparent-primary btn-lg btn-circle">
                                        <img src="{{ asset('assets/images/reciv.png') }}" width="40" height="40" alt="">
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @include('dashboard.partials.order-status-cards')
            <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                <a href="{{ route('rupture') }}">
                    <div class="card shadow">
                        <div class="card-body">
                            <div class="row">
                                <div class="col">
                                    <h5 class="text-uppercase text-muted mb-0 card-title">Produits en rupture </h5><span
                                        style="font-size: 130%; color: black"
                                        class="h1 font-weight-bold mb-0">{{ $rupture }}</span>
                                </div>
                                <div class="col-auto col">
                                    <div>
                                        <button class="btn btn-transparent-primary btn-lg btn-circle">
                                            <img src="{{ asset('assets/images/rup.png') }}" width="40" height="40" alt="">
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            @include('dashboard.partials.orders-tabs')
        @elseif (Auth::user()->user_type == 'SCR')
            {{-- DASHBOARD SECRETAIRE (Commandes en cours, livrées, annulées, rupture) --}}
            <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                <div class="card shadow">
                    <div class="card-body">
                        <div class="row">
                            <div class="col">
                                <h5 class="text-uppercase text-muted mb-0 card-title">Commades en cours</h5><span
                                    style="font-size: 130%" class="h1 font-weight-bold mb-0">{{ $Ordered }}</span>
                            </div>
                            <div class="col-auto col">
                                <div>
                                    <button class="btn btn-transparent-primary btn-lg btn-circle">
                                        <img src="{{ asset('assets/images/ords.png') }}" width="40" height="40" alt="">
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                <div class="card shadow">
                    <div class="card-body">
                        <div class="row">
                            <div class="col">
                                <h5 class="text-uppercase text-muted mb-0 card-title">Commades livrées</h5><span
                                    style="font-size: 130%" class="h1 font-weight-bold mb-0">{{ $Orderdelivered }}</span>
                            </div>
                            <div class="col-auto col">
                                <div>
                                    <button class="btn btn-transparent-primary btn-lg btn-circle">
                                        <img src="{{ asset('assets/images/reciv.png') }}" width="40" height="40" alt="">
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                <div class="card shadow">
                    <div class="card-body">
                        <div class="row">
                            <div class="col">
                                <h5 class="text-uppercase text-muted mb-0 card-title">Commandes annulées</h5><span
                                    style="font-size: 130%" class="h1 font-weight-bold mb-0 text-danger">{{ $Ordercanceled }}</span>
                            </div>
                            <div class="col-auto col">
                                <div>
                                    <button class="btn btn-transparent-primary btn-lg btn-circle">
                                        <img src="{{ asset('assets/images/out.png') }}" width="40" height="40" alt="">
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                <a href="{{ route('rupture') }}">
                    <div class="card shadow">
                        <div class="card-body">
                            <div class="row">
                                <div class="col">
                                    <h5 class="text-uppercase text-muted mb-0 card-title">Produits en rupture </h5><span
                                        style="font-size: 130%; color: black"
                                        class="h1 font-weight-bold mb-0">{{ $rupture }}</span>
                                </div>
                                <div class="col-auto col">
                                    <div>
                                        <button class="btn btn-transparent-primary btn-lg btn-circle">
                                            <img src="{{ asset('assets/images/rup.png') }}" width="40" height="40" alt="">
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            @include('dashboard.partials.orders-tabs')
        @elseif (Auth::user()->user_type == 'LVS')
            @livewire('card-livreur')
        @endif

        @if (Auth::user()->user_type == 'ADMINUSER')
            {!! $chart1->renderChartJsLibrary() !!}
            {!! $chart1->renderJs() !!}
            {!! $chart2->renderJs() !!}
            {!! $chart3->renderJs() !!}
            {!! $chart4->renderJs() !!}
            <script>
                (function () {
                    if (!window.Chart || !Chart.instances) return;
                    var dark = document.documentElement.getAttribute('data-app-theme') === 'dark';
                    var text = dark ? '#c5cbd4' : '#667085';
                    var grid = dark ? '#414a57' : '#e8edf2';
                    var surface = dark ? '#1e232b' : '#ffffff';
                    var palettes = {
                        rapport_mensuels: { color: dark ? '#69bd70' : '#177e15', fill: 'rgba(23,126,21,.58)' },
                        rapport_periodique: { color: dark ? '#ff8585' : '#a83232', fill: 'rgba(168,50,50,.14)' },
                        rapport_annuel: { color: dark ? '#74b9e8' : '#286b91', fill: 'rgba(40,107,145,.58)' },
                        depenses: { color: dark ? '#ff8d87' : '#be4b46', fill: dark ? 'rgba(255,141,135,.72)' : 'rgba(190,75,70,.72)' }
                    };
                    var pieColors = dark
                        ? ['#69bd70','#5ca9e6','#f4bd50','#ff8585','#b58ae8','#55c5c3','#f08bb4','#a6c85a']
                        : ['#177e15','#2879b9','#e3a52f','#bd4646','#8057ad','#198c8a','#d65b8b','#729c2d'];
                    if (Chart.defaults && Chart.defaults.global) {
                        Chart.defaults.global.defaultFontColor = text;
                        Chart.defaults.global.defaultFontFamily = "-apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif";
                    }
                    Object.keys(Chart.instances).forEach(function (key) {
                        var chart = Chart.instances[key];
                        if (!chart || !chart.config || !chart.options) return;
                        var type = chart.config.type;
                        var datasets = chart.config.data && chart.config.data.datasets || [];
                        var label = String((datasets[0] && datasets[0].label) || '').toLowerCase()
                            .normalize('NFD').replace(/[\u0300-\u036f]/g, '');
                        var isExpenseChart = label.indexOf('depense') !== -1;
                        var palette = isExpenseChart
                            ? palettes.depenses
                            : (label.indexOf('periodique') !== -1
                            ? palettes.rapport_periodique
                            : (label.indexOf('annuel') !== -1 ? palettes.rapport_annuel : palettes.rapport_mensuels));
                        datasets.forEach(function (dataset) {
                            if (type === 'pie' || type === 'doughnut' || type === 'polarArea') {
                                dataset.backgroundColor = (chart.config.data.labels || []).map(function (_, index) { return pieColors[index % pieColors.length]; });
                                dataset.borderColor = surface;
                                dataset.borderWidth = 2;
                                dataset.hoverBorderColor = surface;
                            } else if (type === 'line') {
                                dataset.borderColor = palette.color;
                                dataset.backgroundColor = palette.fill;
                                dataset.pointBackgroundColor = palette.color;
                                dataset.pointBorderColor = surface;
                                dataset.pointBorderWidth = 2;
                                dataset.pointRadius = 3;
                                dataset.pointHoverRadius = 5;
                                dataset.borderWidth = 3;
                                dataset.lineTension = .3;
                                dataset.fill = true;
                            } else {
                                dataset.backgroundColor = palette.fill;
                                dataset.borderColor = palette.color;
                                dataset.hoverBackgroundColor = palette.color;
                                dataset.borderWidth = isExpenseChart ? 1 : 2;
                                dataset.borderRadius = isExpenseChart ? 5 : 0;
                            }
                        });
                        chart.options.responsive = true;
                        chart.options.legend = chart.options.legend || {};
                        if (isExpenseChart) chart.options.legend.display = false;
                        chart.options.legend.labels = chart.options.legend.labels || {};
                        chart.options.legend.labels.fontColor = text;
                        chart.options.legend.labels.padding = 16;
                        chart.options.tooltips = chart.options.tooltips || {};
                        chart.options.tooltips.backgroundColor = dark ? '#303742' : '#252b35';
                        chart.options.tooltips.titleFontColor = '#ffffff';
                        chart.options.tooltips.bodyFontColor = '#ffffff';
                        if (isExpenseChart) {
                            chart.options.tooltips.callbacks = chart.options.tooltips.callbacks || {};
                            chart.options.tooltips.callbacks.label = function (tooltipItem) {
                                var amount = Number(tooltipItem.yLabel || 0);
                                return 'Dépenses payées : ' + new Intl.NumberFormat('fr-FR').format(amount) + ' F CFA';
                            };
                        }
                        var scales = chart.options.scales || {};
                        ['xAxes', 'yAxes'].forEach(function (axisName) {
                            (scales[axisName] || []).forEach(function (axis) {
                                axis.ticks = axis.ticks || {};
                                axis.ticks.fontColor = text;
                                if (isExpenseChart && axisName === 'yAxes') {
                                    axis.ticks.callback = function (value) {
                                        return new Intl.NumberFormat('fr-FR', { notation: 'compact', maximumFractionDigits: 1 }).format(value) + ' F';
                                    };
                                }
                                axis.gridLines = axis.gridLines || {};
                                axis.gridLines.color = grid;
                                axis.gridLines.zeroLineColor = dark ? '#657080' : '#ccd4dd';
                            });
                        });
                        chart.update();
                    });
                })();
            </script>
        @endif

    </div>

    <style>
        .dashboard-page{--dash-red:#861b1b;--dash-ink:#282b35;--dash-muted:#777d89;padding:6px 0 28px;color:var(--dash-ink)}
        .dashboard-welcome{position:relative;display:flex;align-items:center;justify-content:space-between;gap:22px;overflow:hidden;margin:6px 0 22px;padding:23px 25px;border:1px solid #eadfdd;border-radius:17px;background:linear-gradient(110deg,#fff 0%,#fff 62%,#fbf0ee 100%);box-shadow:0 8px 25px rgba(71,32,30,.045)}
        .dashboard-welcome:after{position:absolute;right:270px;bottom:-100px;width:230px;height:230px;border:1px solid rgba(134,27,27,.06);border-radius:50%;content:"";pointer-events:none}
        .dashboard-welcome-copy,.dashboard-datetime{position:relative;z-index:1}.dashboard-welcome-eyebrow{display:block;margin-bottom:7px;color:var(--dash-red);font-size:10px;font-weight:850;letter-spacing:.15em}
        .dashboard-welcome h1{margin:0;color:var(--dash-ink);font-size:clamp(25px,3vw,34px);font-weight:850;letter-spacing:-.7px;line-height:1.15}
        .dashboard-welcome-copy p{margin:7px 0 0;color:var(--dash-muted);font-size:13px}
        .dashboard-datetime{display:flex;align-items:center;gap:12px;min-width:226px;padding:12px 15px;border:1px solid rgba(134,27,27,.1);border-radius:13px;background:rgba(255,255,255,.88);box-shadow:0 5px 16px rgba(50,30,30,.04)}
        .dashboard-date-icon{display:grid;place-items:center;width:42px;height:42px;flex:0 0 42px;border-radius:12px;background:#f8eaea;color:var(--dash-red)}
        .dashboard-date-copy{display:flex;min-width:0;flex-direction:column;gap:2px}.dashboard-date-copy span{color:#686e7a;font-size:11px;font-weight:700;text-transform:capitalize}
        .dashboard-date-copy strong{color:var(--dash-ink);font-size:23px;font-variant-numeric:tabular-nums;letter-spacing:.02em;line-height:1.15}
        .dashboard-date-copy small{color:#9297a1;font-size:10px}.dashboard-live-dot{align-self:flex-start;width:7px;height:7px;flex:0 0 7px;margin:2px 0 0 auto;border-radius:50%;background:#48a36b;box-shadow:0 0 0 4px rgba(72,163,107,.12)}
        .dashboard-content{row-gap:4px}.dashboard-content>.col-12>.card,.dashboard-content>.col-12>a>.card{height:calc(100% - 12px);margin-top:12px;border:1px solid #e8e9ed;border-radius:12px;box-shadow:0 5px 18px rgba(33,38,48,.04)!important;transition:transform .18s ease,box-shadow .18s ease}
        .dashboard-content>.dashboard-kpi-revenue{order:1}
        .dashboard-content>.dashboard-kpi-orders{order:3}
        .dashboard-content>.dashboard-kpi-other{order:4}
        .dashboard-content>.dashboard-kpi-analytics-break{order:5}.dashboard-content>.dashboard-kpi-analytics{order:6}
        .dashboard-content>.col-12>.card:hover,.dashboard-content>.col-12>a>.card:hover{transform:translateY(-2px);box-shadow:0 9px 22px rgba(33,38,48,.08)!important}
        .dashboard-content>.col-12>.card .card-body,.dashboard-content>.col-12>a>.card .card-body{padding:14px 15px}
        .dashboard-content .card-title{font-size:10px;letter-spacing:.04em;line-height:1.35}.dashboard-content .h1{font-size:clamp(19px,1.8vw,24px)!important;letter-spacing:-.45px}
        .dashboard-content>.col-12>a{display:block;height:100%;text-decoration:none}
        .dashboard-content>.dashboard-kpi-link{display:block;height:100%;color:inherit;text-decoration:none}
        .dashboard-content>.dashboard-status-kpi>.card{height:calc(100% - 12px);margin-top:12px;border:1px solid #e8e9ed;background:#fff}
        .dashboard-status-kpi .card-body{display:flex;align-items:center;justify-content:space-between;gap:10px;min-height:105px}
        .dashboard-status-kpi-copy{min-width:0}.dashboard-status-kpi-copy .card-title{margin:0 0 5px!important}.dashboard-status-kpi-copy .h1{margin:0;color:#282b35;font-size:clamp(22px,2vw,29px)!important;font-variant-numeric:tabular-nums}
        .dashboard-status-kpi-copy small{display:block;margin-top:3px;color:#858c98;font-size:10px}
        .dashboard-status-kpi-icon{display:grid;place-items:center;flex:none;width:43px;height:43px;background:#f7eeee;color:#861b1b;font-size:23px}
        .dashboard-status-kpi.is-canceled .dashboard-status-kpi-icon{background:#fbefee;color:#a33e39}.dashboard-status-kpi.is-progress .dashboard-status-kpi-icon{background:#eaf1fb;color:#4269a0}.dashboard-status-kpi.is-waiting .dashboard-status-kpi-icon{background:#fff4df;color:#a46a13}.dashboard-status-kpi.is-delivered .dashboard-status-kpi-icon{background:#eaf5ed;color:#237443}
        .dashboard-kpi-icon{display:grid;place-items:center;width:42px;height:42px;border-radius:11px;font-size:23px}
        .dashboard-kpi-icon-expense{background:#fae9e7;color:#a33e39}.dashboard-kpi-icon-pending{background:#fff3dc;color:#a66a10}.dashboard-kpi-icon-supplier{background:#e8effa;color:#4169a1}
        html[data-app-theme="dark"] .dashboard-kpi-icon-expense{background:#3a2727;color:#ff9b93}html[data-app-theme="dark"] .dashboard-kpi-icon-pending{background:#393124;color:#f1bd68}html[data-app-theme="dark"] .dashboard-kpi-icon-supplier{background:#252f3c;color:#91b3e8}
        @media(max-width:767.98px){.dashboard-page{padding-top:0}.dashboard-welcome{align-items:stretch;flex-direction:column;margin:5px 0 15px;padding:18px;border-radius:13px;gap:15px}.dashboard-welcome:after{right:-110px;bottom:-150px}.dashboard-welcome h1{font-size:25px}.dashboard-welcome-copy p{font-size:12px;line-height:1.5}.dashboard-datetime{min-width:0;width:100%;padding:10px 12px}.dashboard-date-icon{width:38px;height:38px;flex-basis:38px}.dashboard-date-copy strong{font-size:21px}.dashboard-content>.col-12>.card .card-body,.dashboard-content>.col-12>a>.card .card-body{padding:12px}.dashboard-content .card-title{font-size:10px}.dashboard-content .h1{font-size:19px!important}}

        /* Flat, square dashboard styling. */
        .dashboard-welcome{overflow:visible;margin-top:4px;padding:20px 22px;border-radius:0;background:#fff;box-shadow:none}
        .dashboard-welcome:after{display:none}
        .dashboard-welcome h1{line-height:1.25}
        .dashboard-welcome-copy p{line-height:1.6}
        .dashboard-datetime{border-radius:0;background:#fff;box-shadow:none}
        .dashboard-date-icon{border-radius:0;background:#f7eeee}
        .dashboard-live-dot{border-radius:0;box-shadow:none}
        .dashboard-content>.col-12>.card,.dashboard-content>.col-12>a>.card{border-radius:0;box-shadow:none!important;transition:border-color .15s ease}
        .dashboard-content>.col-12>.card:hover,.dashboard-content>.col-12>a>.card:hover{transform:none;border-color:#c7b7b6;box-shadow:none!important}
        .dashboard-content>.col-12>.card .card-body,.dashboard-content>.col-12>a>.card .card-body{padding:16px}
        .dashboard-content .card-title{margin-bottom:9px!important;color:#6c7380;font-size:10px;font-weight:800;letter-spacing:.07em;line-height:1.5}
        .dashboard-content .h1{display:block;line-height:1.25;overflow-wrap:anywhere}
        .dashboard-content .btn-circle{display:grid;width:46px;height:46px;place-items:center;padding:8px;border-radius:0;background:#f7eeee}
        .dashboard-content .btn-circle img{width:28px!important;height:28px!important;object-fit:contain}
        .dashboard-content>.col-12>a{color:inherit}
        .dashboard-expense-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:12px}.dashboard-expense-heading .card-title{margin:0!important;color:var(--dash-ink)!important;font-size:15px!important;font-weight:850!important;letter-spacing:0!important}.dashboard-expense-heading p{margin:4px 0 0;color:var(--dash-muted);font-size:11px;line-height:1.45}.dashboard-expense-badge{flex:none;padding:5px 8px;border:1px solid #ecd8d6;background:#fbf1f0;color:#a33e39;font-size:10px;font-weight:850;letter-spacing:.04em}.dashboard-expense-total{display:flex;align-items:baseline;justify-content:space-between;gap:10px;margin:0 0 8px;padding:9px 11px;border-left:3px solid #be4b46;background:#fbf4f3}.dashboard-expense-total small{color:#777d89;font-size:10px;font-weight:750}.dashboard-expense-total strong{color:#9e3833;font-size:17px;font-variant-numeric:tabular-nums}.dashboard-expense-chart{position:relative;min-height:250px}.dashboard-expense-chart canvas{display:block;width:100%!important;max-height:270px}
        .dashboard-order-tabs .nav-link{border-radius:0!important}
        .dashboard-order-tabs .badge,.dashboard-orders-table .badge,.dashboard-orders-table .btn,.dashboard-content .pagination .page-link{border-radius:0!important}
        .dashboard-orders-table{border-collapse:collapse}
        @media(max-width:767.98px){.dashboard-expense-heading .card-title{font-size:14px!important}.dashboard-expense-total strong{font-size:15px}.dashboard-expense-chart{min-height:220px}}
        .dashboard-orders-table th,.dashboard-orders-table td{padding:12px 13px;vertical-align:middle}
        html[data-app-theme="dark"] .dashboard-welcome { background:#1e232b !important; border-color:#373f4b !important; }
        html[data-app-theme="dark"] .dashboard-welcome h1,
        html[data-app-theme="dark"] .dashboard-date-copy strong { color:#edf1f5 !important; }
        html[data-app-theme="dark"] .dashboard-welcome-copy p,
        html[data-app-theme="dark"] .dashboard-date-copy span,
        html[data-app-theme="dark"] .dashboard-date-copy small { color:#a8b1bd !important; }
        html[data-app-theme="dark"] .dashboard-welcome-eyebrow { color:color-mix(in srgb,var(--app-primary) 45%,#fff) !important; }
        html[data-app-theme="dark"] .dashboard-datetime { background:#171b21 !important; border-color:#373f4b !important; }
        html[data-app-theme="dark"] .dashboard-date-icon,
        html[data-app-theme="dark"] .dashboard-content .btn-circle { background:#252b34 !important; color:var(--app-primary) !important; }
        html[data-app-theme="dark"] .dashboard-content .card-title { color:#a8b1bd !important; }
        html[data-app-theme="dark"] .dashboard-content .h1 { color:#edf1f5 !important; }
        html[data-app-theme="dark"] .dashboard-content > .col-12 > .card,
        html[data-app-theme="dark"] .dashboard-content > .col-12 > a > .card { background:#1e232b !important; border-color:#373f4b !important; }
        html[data-app-theme="dark"] .dashboard-content>.dashboard-status-kpi>.card{background:#1e232b;border-color:#373f4b}.dashboard-status-kpi .dashboard-status-kpi-copy .h1{color:#282b35}html[data-app-theme="dark"] .dashboard-status-kpi .dashboard-status-kpi-copy .h1{color:#edf1f5}
        @media(max-width:767.98px){
            .dashboard-welcome{margin:4px 0 14px;padding:16px}
            .dashboard-datetime{width:100%;min-width:0}
            .dashboard-content>.col-12>.card .card-body,.dashboard-content>.col-12>a>.card .card-body{padding:13px}
            .dashboard-order-tabs{gap:0}
        }
        @media(max-width:575.98px){
            .dashboard-content>.col-12.col-sm-6.col-md-6.col-lg-3{flex:0 0 50%;max-width:50%;padding-right:6px;padding-left:6px}
            .dashboard-content .btn-circle{width:36px;height:36px;padding:5px}
            .dashboard-content .btn-circle img{width:24px!important;height:24px!important}
            .dashboard-content .card-title{font-size:9px}
            .dashboard-content .h1{font-size:17px!important}
        }
    </style>
    <script>
        (function () {
            var dateNode = document.getElementById('dashboard-current-date');
            var timeNode = document.getElementById('dashboard-current-time');
            if (!dateNode || !timeNode) return;
            var dateFormatter = new Intl.DateTimeFormat('fr-FR', { timeZone: 'Africa/Lome', weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' });
            var timeFormatter = new Intl.DateTimeFormat('fr-FR', { timeZone: 'Africa/Lome', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
            function updateDashboardClock() {
                var now = new Date();
                dateNode.textContent = dateFormatter.format(now);
                timeNode.textContent = timeFormatter.format(now);
            }
            updateDashboardClock();
            window.setInterval(updateDashboardClock, 1000);
        })();
    </script>
    </div>

@endsection
