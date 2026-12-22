@extends('layouts.admin')

@section('content')
<main class="fsi-page">
    <header class="fsi-hero"><div><span>VENTES HISTORIQUES · FOIRE</span><h1>Importer les ventes de la foire</h1><p>Chaque fiche passe par un aperçu des produits, des prix et du chiffre d’affaires avant validation.</p></div><a class="fsi-button is-light" href="{{ route('fair-sales-imports.template') }}"><span class="material-icons" aria-hidden="true">download</span>Télécharger le modèle CSV</a></header>

    @if(session('success'))<div class="fsi-flash is-ok" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="fsi-flash is-error" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif

    <section class="fsi-card">
        <div class="fsi-section-head"><span class="material-icons" aria-hidden="true">upload_file</span><div><h2>Nouvelle fiche</h2><p>Choisis la boutique et la date commune aux ventes, puis charge le CSV rempli.</p></div></div>
        <form class="fsi-upload" method="POST" action="{{ route('fair-sales-imports.preview') }}" enctype="multipart/form-data">
            @csrf
            <label>Boutique<select name="shop_location_id" required>@foreach($shops as $shop)<option value="{{ $shop->id }}" @selected((int) old('shop_location_id', $defaultShopId) === (int) $shop->id)>{{ $shop->name }}</option>@endforeach</select></label>
            <label>Date des ventes<input type="date" name="sale_date" value="{{ old('sale_date', '2026-12-13') }}" required></label>
            <label class="fsi-file">Fiche CSV<input type="file" name="file" accept=".csv,text/csv" required><small>Format CSV, séparateur point-virgule, maximum 10 Mo.</small></label>
            <button class="fsi-button" type="submit"><span class="material-icons" aria-hidden="true">preview</span>Analyser la fiche</button>
        </form>
        <p class="fsi-note"><b>À cette étape, rien n’est ajouté aux commandes ni au chiffre d’affaires.</b> L’aperçu signale les prix différents du catalogue et permet de corriger le produit, le prix ou le total avant validation. Les téléphones vides sont remplacés par 99 96 36 36. Pour distinguer les numéros répétés entre feuilles, préfixe-les avec la feuille, par exemple <code>WA0295-20</code>. Si le numéro est absent, laisse la référence vide : une référence unique sera créée pour cette ligne afin qu’elle reste une vente séparée.</p>
    </section>

    <section class="fsi-card">
        <div class="fsi-section-head"><span class="material-icons" aria-hidden="true">share</span><div><h2>Correspondances partagées à reprendre</h2><p>Les correspondances enregistrées sont visibles par les administrateurs autorisés pour la boutique concernée.</p></div></div>
        @if($drafts->isEmpty())
            <div class="fsi-empty">Aucune correspondance enregistrée en attente.</div>
        @else
            <div class="fsi-table-wrap"><table class="fsi-table"><thead><tr><th>Fiche</th><th>Boutique</th><th>Date des ventes</th><th>Transactions</th><th>Lignes</th><th>Enregistrée par</th><th>Action</th></tr></thead><tbody>
                @foreach($drafts as $draft)
                    <tr><td><b>{{ $draft['file_name'] }}</b></td><td>{{ $draft['shop_name'] }}</td><td>{{ $draft['sale_date'] ? \Carbon\Carbon::parse($draft['sale_date'])->format('d/m/Y') : '—' }}</td><td>{{ $draft['transaction_count'] }}</td><td>{{ $draft['line_count'] }}</td><td>{{ $draft['saved_by'] }}<small>{{ \Carbon\Carbon::parse($draft['saved_at'])->format('d/m/Y H:i') }}</small></td><td><a class="fsi-button" href="{{ route('fair-sales-imports.saved-preview', ['token' => $draft['token']]) }}">Reprendre l’aperçu</a></td></tr>
                @endforeach
            </tbody></table></div>
        @endif
    </section>

    <section class="fsi-card">
        <div class="fsi-section-head"><span class="material-icons" aria-hidden="true">history</span><div><h2>Fiches validées</h2><p>Les ventes validées sont enregistrées comme commandes livrées et payées à la date choisie.</p></div></div>
        @if($imports->isEmpty())<div class="fsi-empty">Aucune fiche de foire validée pour le moment.</div>@else
            <div class="fsi-table-wrap"><table class="fsi-table"><thead><tr><th>Référence</th><th>Boutique</th><th>Date des ventes</th><th>Transactions</th><th>Lignes</th><th>Chiffre d’affaires</th><th>Validée par</th></tr></thead><tbody>
                @foreach($imports as $import)<tr><td><b>{{ $import->reference }}</b><small>{{ $import->file_name }}</small></td><td>{{ $import->shop_name }}</td><td>{{ \Carbon\Carbon::parse($import->sale_date)->format('d/m/Y') }}</td><td>{{ $import->transaction_count }}</td><td>{{ $import->line_count }}</td><td><b>{{ number_format((int) $import->sales_total, 0, ',', ' ') }} F</b></td><td>{{ $import->validator_name ?? '—' }}<small>{{ \Carbon\Carbon::parse($import->validated_at)->format('d/m/Y H:i') }}</small></td></tr>@endforeach
            </tbody></table></div>
        @endif
    </section>
</main>
<style>
.fsi-page{max-width:1500px;margin:0 auto;padding:24px;color:#273142}.fsi-hero{display:flex;align-items:center;justify-content:space-between;gap:20px;padding:25px 28px;background:linear-gradient(115deg,#701515,#a22d29);color:#fff}.fsi-hero>div>span{font-size:11px;font-weight:850;letter-spacing:.12em;color:#f3dada}.fsi-hero h1{margin:8px 0;font-size:clamp(25px,3vw,36px);font-weight:850}.fsi-hero p{margin:0;color:#f4dddd}.fsi-card{margin-top:18px;padding:22px;background:#fff;border:1px solid #e1e5eb}.fsi-section-head{display:flex;align-items:center;gap:12px;margin-bottom:18px}.fsi-section-head>.material-icons{display:grid;place-items:center;width:42px;height:42px;background:#f8eeee;color:#861b1b;font-size:22px}.fsi-section-head h2{margin:0 0 3px;font-size:20px;font-weight:850}.fsi-section-head p{margin:0;color:#758194;font-size:13px}.fsi-upload{display:grid;grid-template-columns:1fr 1fr 1.5fr auto;align-items:end;gap:12px}.fsi-upload label{display:grid;gap:6px;font-size:13px;font-weight:750}.fsi-upload input,.fsi-upload select{min-width:0;width:100%;min-height:44px;padding:9px 11px;border:1px solid #d7dde5;background:#fff;color:#354052;font:inherit;font-weight:500}.fsi-upload .fsi-file small{color:#788396;font-size:11px;font-weight:500}.fsi-button{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:44px;padding:10px 15px;border:0;background:#861b1b;color:#fff;font-weight:800;text-decoration:none;cursor:pointer;white-space:nowrap}.fsi-button .material-icons{font-size:19px}.fsi-button.is-light{background:#fff;color:#861b1b}.fsi-note{margin:17px 0 0;padding:13px 15px;background:#f8f5f4;color:#637083;font-size:12px;line-height:1.55}.fsi-note b{color:#394355}.fsi-flash{margin-top:14px;padding:12px 15px;border:1px solid}.fsi-flash.is-ok{border-color:#c8e1cf;background:#edf8f0;color:#27603a}.fsi-flash.is-error{border-color:#edcdca;background:#fff4f3;color:#8b2924}.fsi-empty{padding:24px;border:1px dashed #dbe1e8;color:#758194;text-align:center}.fsi-table-wrap{overflow-x:auto}.fsi-table{width:100%;border-collapse:collapse;min-width:740px}.fsi-table th,.fsi-table td{padding:12px 11px;border-bottom:1px solid #e8ebef;text-align:left;vertical-align:top}.fsi-table th{background:#f5f6f8;color:#657184;font-size:11px;text-transform:uppercase}.fsi-table td{font-size:13px}.fsi-table td small{display:block;margin-top:4px;color:#798497;font-size:11px}@media(max-width:900px){.fsi-upload{grid-template-columns:1fr 1fr}.fsi-upload .fsi-file{grid-column:1/-1}.fsi-upload button{justify-self:start}}@media(max-width:600px){.fsi-page{padding:12px}.fsi-hero{align-items:flex-start;flex-direction:column;padding:20px}.fsi-hero h1{font-size:26px}.fsi-card{padding:15px}.fsi-upload{grid-template-columns:1fr}.fsi-upload .fsi-file{grid-column:auto}.fsi-upload button{width:100%}.fsi-section-head{align-items:flex-start}}
</style>
@endsection
