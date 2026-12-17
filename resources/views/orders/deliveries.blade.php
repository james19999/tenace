@extends('layouts.admin')

@section('content')
@php
    $isCourierViewer = auth()->user()?->user_type === 'LVS';
    $fmt = fn ($value) => number_format((float) $value, 0, ',', ' ');
    $leader = $annualRanking->first();
    $leaderDeliveries = max(1, (int) ($leader->total_deliveries ?? 1));
    $myRank = $annualRanking->search(fn ($row) => (int) $row->id === $viewerId);
    $countryQuery = $canSelectDeliveryCountry ? ['country_code' => $selectedCountry ?? 'ALL'] : [];
    $champion = $annualRanking->first();
    $runnerUp = $annualRanking->get(1);
    $championInitials = $champion ? collect(preg_split('/\s+/', trim($champion->name)))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') : '';
    $championShare = $champion && $annualRanking->sum('total_deliveries') > 0 ? round($champion->total_deliveries / $annualRanking->sum('total_deliveries') * 100) : 0;
    $championIsMe = $champion && (int) $champion->id === $viewerId;
    $medals = [1 => ['label' => 'Or', 'class' => 'is-gold'], 2 => ['label' => 'Argent', 'class' => 'is-silver'], 3 => ['label' => 'Bronze', 'class' => 'is-bronze']];
@endphp
<div class="col-12 courier-workspace rk-page">
    <header class="rk-hero">
        <div class="rk-hero-copy">
            <span class="rk-kicker">TENACOS · LIVRAISONS</span>
            <h1>Classement des livreurs {{ $selectedYear }}</h1>
            <p>Le meilleur livreur de l’année est celui qui a livré le plus de commandes. En cas d’égalité, on compare le nombre d’articles livrés, puis les jours de travail.</p>
        </div>
        <form method="GET" action="{{ route('show-deliveries') }}" class="rk-filters">
            @if ($canSelectYear)
                <label>Année
                    <select name="year" class="form-control" onchange="this.form.submit()">
                        @foreach ($yearOptions as $year)
                            <option value="{{ $year }}" @selected($selectedYear === $year)>{{ $year }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
            @if ($canSelectDeliveryCountry)
                <label>Pays
                    <select name="country_code" class="form-control" onchange="this.form.submit()">
                        <option value="ALL" @selected($selectedCountry === null)>Tous les pays</option>
                        @foreach ($countryOptions as $code => $country)
                            <option value="{{ $code }}" @selected($selectedCountry === $code)>{{ $country['label'] }}</option>
                        @endforeach
                    </select>
                </label>
            @else
                <span class="rk-country">{{ $countryOptions[$selectedCountry]['label'] ?? 'Pays non configuré' }}</span>
            @endif
        </form>
    </header>

    @if ($isCourierViewer)
        <a class="rk-mystery" href="{{ route('employee-mystery-box.index') }}">
            <span class="rk-mystery-gift material-icons" aria-hidden="true">redeem</span>
            <span class="rk-mystery-copy"><small>MA BOÎTE MYSTÈRE — RÉCOMPENSES 2026</small><strong>Ta récompense de fin d’année t’attend</strong><span>La Direction Générale a préparé une récompense pour chaque livreur actif. Découvre-la dans ta boîte mystère.</span></span>
            <span class="rk-mystery-cta">Découvrir <span class="material-icons" aria-hidden="true">arrow_forward</span></span>
        </a>
    @endif


    @if ($isCourierViewer && $myRank !== false)
        @php($me = $annualRanking[$myRank])
        <section class="rk-me">
            <span class="rk-me-rank">{{ $myRank + 1 }}<sup>{{ $myRank === 0 ? 'er' : 'e' }}</sup></span>
            <div><strong>Ta place en {{ $selectedYear }}</strong><span>{{ $fmt($me->total_deliveries) }} commande(s) livrée(s) · {{ $fmt($me->total_units) }} article(s) · {{ $me->active_days }} jour(s) actif(s)</span>
                @if ($myRank > 0)
                    @php($ahead = $annualRanking[$myRank - 1])
                    <small>Encore {{ $fmt(max(1, $ahead->total_deliveries - $me->total_deliveries + ($ahead->total_deliveries === $me->total_deliveries ? 1 : 0))) }} livraison(s) pour dépasser {{ $ahead->name }}.</small>
                @else
                    <small>Tu es le meilleur livreur de l’année. Garde ta place !</small>
                @endif
            </div>
        </section>
    @endif

    @if ($annualRanking->isEmpty())
        <section class="courier-section-panel">
            <div class="courier-empty"><span class="material-icons" aria-hidden="true">emoji_events</span><strong>Aucune livraison en {{ $selectedYear }}</strong><p>Le classement apparaîtra dès qu’une livraison sera confirmée.</p></div>
        </section>
    @else
        <section class="rk-champion {{ $championIsMe ? 'is-me' : '' }}" aria-label="Meilleur livreur {{ $selectedYear }}">
            <span class="rk-champion-rays" aria-hidden="true"></span>
            <span class="rk-champion-sparkles" aria-hidden="true"></span>
            <div class="rk-champion-badge">
                <span class="rk-champion-crown material-icons" aria-hidden="true">workspace_premium</span>
                <span class="rk-champion-avatar">{{ $championInitials ?: '★' }}</span>
                <span class="rk-champion-ribbon">N°1</span>
            </div>
            <div class="rk-champion-body">
                <small>{{ $selectedYear === (int) now()->year ? 'Meilleur livreur de l’année · en tête' : 'Meilleur livreur de l’année '.$selectedYear }}</small>
                <h2>{{ $champion->name }}@if($championIsMe) <em>C’est toi !</em>@endif</h2>
                <p>
                    @if ($runnerUp)
                        @php($lead = $champion->total_deliveries - $runnerUp->total_deliveries)
                        {{ $lead > 0 ? $fmt($lead).' livraison(s) d’avance sur '.$runnerUp->name.'.' : 'À égalité de livraisons avec '.$runnerUp->name.', départagé par les articles livrés.' }}
                    @else
                        Seul livreur classé cette année.
                    @endif
                    {{ $championShare }} % de toutes les livraisons de l’année.
                </p>
                <div class="rk-champion-stats">
                    <div class="is-main"><strong>{{ $fmt($champion->total_deliveries) }}</strong><span>commandes livrées</span></div>
                    <div><strong>{{ $fmt($champion->total_units) }}</strong><span>articles</span></div>
                    <div><strong>{{ $champion->active_days }}</strong><span>jours actifs</span></div>
                    <div><strong>{{ number_format($champion->average_per_day, 1, ',', ' ') }}</strong><span>livraisons / jour</span></div>
                </div>
            </div>
        </section>

        @if ($annualRanking->count() > 1)
            <section class="rk-podium" aria-label="Suite du podium {{ $selectedYear }}">
                @foreach ($annualRanking->slice(1, 2) as $row)
                    @php($rank = $loop->iteration + 1)
                    <article class="rk-podium-card {{ $medals[$rank]['class'] }} {{ (int) $row->id === $viewerId ? 'is-me' : '' }}">
                        <div class="rk-medal"><span class="material-icons" aria-hidden="true">military_tech</span><b>{{ $rank }}</b></div>
                        <div class="rk-podium-info">
                            <small>{{ $rank }}<sup>e</sup> · médaille {{ strtolower($medals[$rank]['label']) }}</small>
                            <h3>{{ $row->name }}@if((int) $row->id === $viewerId) <em>(toi)</em>@endif</h3>
                            <span>{{ $fmt($row->total_units) }} article(s) · {{ $row->active_days }} jour(s) actif(s)</span>
                        </div>
                        <strong class="rk-podium-total">{{ $fmt($row->total_deliveries) }}<span>livraisons</span></strong>
                    </article>
                @endforeach
            </section>
        @endif

        <section class="courier-section-panel rk-table-panel" id="classement-complet">
            <div class="courier-panel-heading"><div><h2>Classement complet {{ $selectedYear }}</h2><p>Les valeurs utilisées pour classer chaque livreur.</p></div><span class="courier-count">{{ $annualRanking->count() }}</span></div>
            <div class="table-responsive">
                <table class="table rk-table">
                    <thead><tr><th>Rang</th><th>Livreur</th><th>Commandes livrées</th><th>Articles</th><th>Jours actifs</th><th>Moyenne / jour</th><th>Dernière livraison</th></tr></thead>
                    <tbody>
                        @foreach ($rankingPage as $row)
                            <tr class="{{ (int) $row->id === $viewerId ? 'is-me' : '' }}">
                                <td data-label="Rang"><span class="rk-rank {{ $medals[$row->rank]['class'] ?? '' }}">{{ $row->rank }}</span></td>
                                <td data-label="Livreur" class="rk-name-cell"><strong>{{ $row->name }}</strong></td>
                                <td data-label="Commandes livrées" class="rk-bar-cell"><strong>{{ $fmt($row->total_deliveries) }}</strong><span class="rk-bar"><i style="width: {{ round($row->total_deliveries / $leaderDeliveries * 100, 1) }}%"></i></span></td>
                                <td data-label="Articles">{{ $fmt($row->total_units) }}</td>
                                <td data-label="Jours actifs">{{ $row->active_days }}</td>
                                <td data-label="Moyenne / jour">{{ number_format($row->average_per_day, 1, ',', ' ') }}</td>
                                <td data-label="Dernière livraison">{{ $row->last_delivery_at ? \Carbon\Carbon::parse($row->last_delivery_at)->format('d/m/Y') : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($rankingPage->hasPages())
                <div class="rk-pagination">
                    <span>Livreurs {{ $rankingPage->firstItem() }} à {{ $rankingPage->lastItem() }} sur {{ $rankingPage->total() }}</span>
                    {{ $rankingPage->onEachSide(1)->links('pagination::bootstrap-4') }}
                </div>
            @endif
            <p class="rk-criteria"><span class="material-icons" aria-hidden="true">info</span>Ordre du classement : 1) commandes livrées, 2) articles livrés, 3) jours actifs. Seuls les livreurs actifs et les commandes confirmées « livrée » dans l’année comptent.</p>
        </section>
    @endif

    <section class="courier-section-panel">
        <div class="courier-panel-heading"><div><h2>Cette semaine</h2><p>Commandes livrées par jour depuis lundi, du plus grand au plus petit total.</p></div><span class="courier-count">{{ count($formatted) }}</span></div>
        @if (count($formatted) === 0)
            <div class="courier-empty"><span class="material-icons" aria-hidden="true">leaderboard</span><strong>Aucune livraison cette semaine</strong><p>Le classement de la semaine apparaîtra dès qu’une livraison sera confirmée.</p></div>
        @else
            <div class="courier-ranking-grid">
                @foreach ($formatted as $userId => $user)
                    <article class="courier-ranking-card {{ (int) $userId === $viewerId ? 'rk-week-me' : '' }}">
                        <div class="courier-ranking-head"><span class="courier-rank-number">{{ $loop->iteration }}</span><strong class="courier-ranking-name">{{ $user['name'] }}</strong><div class="courier-ranking-total"><strong>{{ $user['total_deliveries'] }}</strong><span>livraison(s)</span></div></div>
                        <div class="courier-week-grid" aria-label="Livraisons par jour pour {{ $user['name'] }}">
                            <div class="courier-week-day"><span>Lun</span><strong>{{ $user['days']['Monday'] }}</strong></div>
                            <div class="courier-week-day"><span>Mar</span><strong>{{ $user['days']['Tuesday'] }}</strong></div>
                            <div class="courier-week-day"><span>Mer</span><strong>{{ $user['days']['Wednesday'] }}</strong></div>
                            <div class="courier-week-day"><span>Jeu</span><strong>{{ $user['days']['Thursday'] }}</strong></div>
                            <div class="courier-week-day"><span>Ven</span><strong>{{ $user['days']['Friday'] }}</strong></div>
                            <div class="courier-week-day"><span>Sam</span><strong>{{ $user['days']['Saturday'] }}</strong></div>
                            <div class="courier-week-day"><span>Dim</span><strong>{{ $user['days']['Sunday'] }}</strong></div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</div>

<style>
.rk-page{display:grid;grid-template-columns:minmax(0,1fr);gap:16px;min-width:0}
.rk-hero{display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:18px;padding:24px 26px;border-radius:16px;background:radial-gradient(ellipse at 10% 0,#7a1f1c 0,#3a0d0e 60%,#220708 100%);color:#fff;box-shadow:0 14px 34px #3a0d0c33}
.rk-kicker{display:block;margin-bottom:6px;color:#f3d08a;font-size:11px;font-weight:700;letter-spacing:.14em}
.rk-hero h1{margin:0 0 6px;color:#fff;font-size:26px;font-weight:800}
.rk-hero p{max-width:640px;margin:0;color:#f6e7e5;font-size:13.5px}
.rk-filters{display:flex;flex-wrap:wrap;gap:10px}
.rk-filters label{display:grid;gap:4px;margin:0;color:#f3d08a;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em}
.rk-filters select{min-width:150px;border:1px solid #ffffff33;background:#ffffff14;color:#fff}
.rk-filters select option{color:#222}
.rk-country{align-self:end;padding:8px 12px;border-radius:8px;background:#ffffff1a;font-size:13px}
.rk-mystery{display:flex;align-items:center;gap:16px;padding:16px 20px;border:1px solid #d6ae6355;border-radius:14px;background:radial-gradient(ellipse at 10% 50%,#5a1816 0,#2a0b0c 60%,#170708 100%);color:#fff;text-decoration:none!important;transition:transform .2s}
.rk-mystery:hover{transform:translateY(-2px);color:#fff}
.rk-mystery-gift{display:grid;place-items:center;width:48px;height:48px;border-radius:12px;background:linear-gradient(135deg,#f7dc9a,#c8963e);color:#4a1210;font-size:28px;animation:rk-bounce 2.4s ease-in-out infinite}
.rk-mystery-copy{display:grid;gap:2px;flex:1;min-width:0}
.rk-mystery .rk-mystery-copy small{color:#f3d08a!important;font-size:10px;font-weight:700;letter-spacing:.12em}
.rk-mystery .rk-mystery-copy strong{color:#fff!important;font-size:16px}
.rk-mystery .rk-mystery-copy span{color:#f1dcd9!important;font-size:12.5px}
.rk-mystery-cta{display:flex;align-items:center;gap:4px;padding:8px 14px;border-radius:999px;background:#f3d08a;color:#3a0d0e;font-weight:700;font-size:13px;white-space:nowrap}
.rk-mystery-cta .material-icons{font-size:17px}
@keyframes rk-bounce{0%,100%{transform:translateY(0) rotate(0)}50%{transform:translateY(-4px) rotate(-6deg)}}
.rk-me{display:flex;align-items:center;gap:16px;padding:14px 18px;border:2px solid #c8963e;border-radius:14px;background:color-mix(in srgb,#f3d08a 14%,var(--app-surface))}
.rk-me-rank,.rk-me .rk-me-rank sup{color:#f3d08a!important}.rk-me-rank{display:flex;align-items:center;justify-content:center;flex:0 0 auto;border-radius:50%!important;line-height:1;min-width:58px;height:58px;border-radius:50%;background:#3a0d0e;color:#f3d08a;font-size:22px;font-weight:800}
.rk-me-rank sup{font-size:11px}
.rk-me div{display:grid;gap:2px}
.rk-me strong{color:var(--app-text);font-size:15px}
.rk-me span{color:var(--app-text);font-size:13px}
.rk-me small{color:var(--app-muted);font-size:12px}
.rk-champion{position:relative;isolation:isolate;display:flex;align-items:center;gap:28px;overflow:hidden;padding:30px 32px;border:1px solid #e9c46a88;border-radius:20px;background:radial-gradient(ellipse at 18% 50%,#7a1f1c 0,#3a0d0e 55%,#1d0607 100%);color:#fff;box-shadow:0 22px 48px #3a0d0c47}
.rk-champion.is-me{outline:3px solid #f3d08a;outline-offset:3px}
.rk-champion-rays{position:absolute;z-index:-1;top:50%;left:110px;width:620px;height:620px;margin:-310px 0 0 -310px;background:repeating-conic-gradient(from 0deg,#f3d08a1f 0 9deg,transparent 9deg 22deg);border-radius:50%;animation:rk-spin 40s linear infinite;mask-image:radial-gradient(circle,#000 0,transparent 68%)}
.rk-champion-sparkles{position:absolute;z-index:-1;inset:0;background-image:radial-gradient(1.5px 1.5px at 62% 22%,#fff 50%,transparent),radial-gradient(1px 1px at 78% 70%,#f3d08a 50%,transparent),radial-gradient(2px 2px at 92% 30%,#f3d08acc 50%,transparent),radial-gradient(1px 1px at 48% 85%,#fffa 50%,transparent),radial-gradient(1.5px 1.5px at 85% 88%,#fff9 50%,transparent);animation:rk-twinkle 3s ease-in-out infinite}
.rk-champion-badge{position:relative;flex:0 0 auto;display:grid;place-items:center;width:150px;height:150px}
.rk-champion-crown{position:absolute;top:-12px;z-index:2;color:#f7d77b;font-size:46px;filter:drop-shadow(0 4px 8px #0008);animation:rk-float 3s ease-in-out infinite}
.rk-champion-avatar{display:grid;place-items:center;width:122px;height:122px;border:5px solid #f3d08a;border-radius:50%;background:linear-gradient(145deg,#f7dc9a,#c8963e 60%,#9a6a22);color:#3a0d0e;font-size:42px;font-weight:900;letter-spacing:.02em;box-shadow:0 0 0 8px #f3d08a26,0 0 40px #f3d08a66}
.rk-champion-ribbon{position:absolute;bottom:2px;padding:3px 14px;border-radius:999px;background:#f3d08a;color:#3a0d0e;font-size:13px;font-weight:900;box-shadow:0 4px 10px #0006}
.rk-champion-body{display:grid;gap:8px;min-width:0}
.rk-champion-body small{color:#f3d08a;font-size:12px;font-weight:800;letter-spacing:.12em;text-transform:uppercase}
.rk-champion-body h2{margin:0;color:#fff;font-size:34px;font-weight:900;line-height:1.1;overflow-wrap:anywhere}
.rk-champion-body h2 em{display:inline-block;margin-left:8px;padding:2px 10px;border-radius:999px;background:#f3d08a;color:#3a0d0e;font-size:13px;font-style:normal;vertical-align:middle}
.rk-champion-body p{margin:0;color:#f6e7e5;font-size:14px}
.rk-champion-stats{display:flex;flex-wrap:wrap;gap:10px;margin-top:6px}
.rk-champion-stats div{display:grid;min-width:110px;padding:10px 14px;border:1px solid #f3d08a40;border-radius:12px;background:#ffffff12}
.rk-champion-stats strong{color:#fff;font-size:22px;font-weight:900;line-height:1.1}
.rk-champion-stats span{color:#f1dcd9;font-size:11px}
.rk-champion-stats .is-main{background:linear-gradient(135deg,#f7dc9a,#c8963e);border-color:transparent}
.rk-champion-stats .is-main strong{color:#3a0d0e;font-size:28px}
.rk-champion-stats .is-main span{color:#4a1a12;font-weight:700}
@keyframes rk-spin{to{transform:rotate(360deg)}}
@keyframes rk-float{0%,100%{transform:translateY(0)}50%{transform:translateY(-5px)}}
@keyframes rk-twinkle{0%,100%{opacity:.5}50%{opacity:1}}
.rk-podium{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.rk-podium-card{display:flex;align-items:center;gap:14px;padding:14px 18px;border:1px solid var(--app-border);border-left:5px solid var(--rk-medal);border-radius:14px;background:var(--app-surface)}
.rk-podium-card.is-silver{--rk-medal:#9aa5b1}
.rk-podium-card.is-bronze{--rk-medal:#c07a43}
.rk-podium-card.is-me{outline:2px solid var(--app-primary);outline-offset:2px}
.rk-medal{position:relative;flex:0 0 auto;display:grid;place-items:center;width:48px;height:48px;border-radius:50%;background:radial-gradient(circle at 35% 30%,#fff8,transparent 55%),var(--rk-medal);color:#fff}
.rk-medal .material-icons{font-size:26px}
.rk-medal b{position:absolute;right:-4px;bottom:-4px;display:grid;place-items:center;width:22px;height:22px;border:2px solid var(--app-surface);border-radius:50%;background:#3a0d0e;color:#fff;font-size:11px}
.rk-podium-info{display:grid;gap:2px;flex:1;min-width:0}
.rk-podium-info small{color:var(--app-muted);font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.05em}
.rk-podium-info h3{margin:0;color:var(--app-text);font-size:16px;font-weight:800;overflow-wrap:anywhere}
.rk-podium-info h3 em{color:var(--app-primary);font-size:12px;font-style:normal}
.rk-podium-info span{color:var(--app-muted);font-size:12px}
.rk-podium-total{display:grid;text-align:right;color:var(--app-primary);font-size:24px;font-weight:800;line-height:1.1}
.rk-podium-total span{color:var(--app-muted);font-size:10px;font-weight:600}
.rk-table{margin:0}
.rk-table th{color:var(--app-muted);font-size:11px;text-transform:uppercase;letter-spacing:.04em;white-space:nowrap}
.rk-table td{vertical-align:middle;white-space:nowrap}
.rk-table tr.is-me td{background:color-mix(in srgb,#f3d08a 18%,var(--app-surface))}
.rk-rank{display:inline-grid;place-items:center;width:28px;height:28px;border-radius:50%;background:color-mix(in srgb,var(--app-text) 8%,var(--app-surface));font-weight:800;font-size:12px}
.rk-rank.is-gold{background:#d4a838;color:#fff}.rk-rank.is-silver{background:#9aa5b1;color:#fff}.rk-rank.is-bronze{background:#c07a43;color:#fff}
.rk-inactive{margin-left:6px;padding:1px 6px;border-radius:999px;background:color-mix(in srgb,var(--app-text) 8%,var(--app-surface));color:var(--app-muted);font-size:10px}
.rk-bar-cell{min-width:150px}
.rk-bar{display:block;height:6px;margin-top:4px;border-radius:999px;background:color-mix(in srgb,var(--app-text) 8%,var(--app-surface));overflow:hidden}
.rk-bar i{display:block;height:100%;border-radius:999px;background:linear-gradient(90deg,var(--app-primary),#c8963e)}
.rk-pagination{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;margin-top:12px}.rk-pagination>span{color:var(--app-muted);font-size:12px}.rk-pagination .pagination{margin:0}
.rk-criteria{display:flex;align-items:flex-start;gap:8px;margin:12px 0 0;color:var(--app-muted);font-size:12px}
.rk-criteria .material-icons{font-size:16px}
.rk-week-me{outline:2px solid var(--app-primary)}
@media(max-width:900px){.rk-podium{grid-template-columns:1fr}.rk-champion{flex-direction:column;text-align:center;padding:26px 18px}.rk-champion-rays{left:50%;top:110px}.rk-champion-stats{justify-content:center}}
@media(max-width:520px){.rk-champion-body h2{font-size:26px}.rk-champion-stats div{min-width:0;flex:1 1 40%}.rk-hero{padding:18px}.rk-hero h1{font-size:21px}.rk-mystery{flex-wrap:wrap}.rk-mystery-cta{margin-left:64px}}
@media(max-width:640px){
.rk-mystery{display:grid;grid-template-columns:48px minmax(0,1fr);gap:12px;padding:14px}
.rk-mystery-cta{grid-column:1/-1;justify-content:center;margin-left:0!important}
.rk-me{padding:12px;gap:12px}.rk-me-rank{min-width:48px;height:48px;font-size:18px}
.rk-champion-badge{width:120px;height:120px}.rk-champion-avatar{width:96px;height:96px;font-size:34px}
.rk-champion-stats{display:grid;grid-template-columns:1fr 1fr}.rk-champion-stats div{min-width:0}
.rk-podium-card{padding:12px}.rk-podium-total{font-size:20px}
.rk-table-panel .table-responsive{overflow:visible}
.rk-table thead{display:none}
.rk-table,.rk-table tbody{display:block}
.rk-table tr{display:grid;grid-template-columns:auto 1fr auto;gap:6px 10px;align-items:center;margin-bottom:10px;padding:12px;border:1px solid var(--app-border);border-radius:10px;background:var(--app-surface)}
.rk-table td{display:block;padding:0!important;border:0!important;white-space:normal}
.rk-table td[data-label="Rang"]{grid-row:1}
.rk-table td.rk-name-cell{grid-row:1;font-size:15px}
.rk-table td.rk-bar-cell{grid-column:1/-1;min-width:0}
.rk-table td.rk-bar-cell:before{content:attr(data-label)" : ";color:var(--app-muted);font-size:11px}
.rk-table td[data-label="Articles"],.rk-table td[data-label="Jours actifs"],.rk-table td[data-label="Moyenne / jour"],.rk-table td[data-label="Dernière livraison"]{font-size:12px}
.rk-table td[data-label="Articles"]:before,.rk-table td[data-label="Jours actifs"]:before,.rk-table td[data-label="Moyenne / jour"]:before,.rk-table td[data-label="Dernière livraison"]:before{content:attr(data-label);display:block;color:var(--app-muted);font-size:10px;font-weight:600}
.rk-table td[data-label="Articles"]{grid-column:1/2}.rk-table td[data-label="Jours actifs"]{grid-column:2/3}.rk-table td[data-label="Moyenne / jour"]{grid-column:3/4;text-align:right}
.rk-table td[data-label="Dernière livraison"]{grid-column:1/-1;padding-top:6px!important;border-top:1px solid var(--app-border)!important}
.rk-pagination{flex-direction:column;align-items:stretch}.rk-pagination .pagination{flex-wrap:wrap;justify-content:center}
}
</style>
@endsection
