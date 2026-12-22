@extends('layouts.admin')

@section('content')
<main class="fsip-page">
    <a class="fsip-back" href="{{ route('fair-sales-imports.index') }}">← Retour aux imports</a>
    <header class="fsip-hero"><div><span>APERÇU · {{ $shop->name }} · {{ \Carbon\Carbon::parse($payload['sale_date'])->format('d/m/Y') }}</span><h1>Vérifie les ventes avant validation</h1><p>{{ $payload['file_name'] }} · Aucun chiffre d’affaires n’est encore ajouté.</p></div></header>

    @if($errors->any())<div class="fsip-alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    @if(session('success'))<div class="fsip-success">{{ session('success') }}</div>@endif
    <section class="fsip-stats"><article><span>Transactions</span><strong>{{ $summary['transactions'] }}</strong></article><article><span>Lignes produits</span><strong>{{ $summary['lines'] }}</strong></article><article class="is-total"><span>Chiffre d’affaires à valider</span><strong id="fairSalesTotal">{{ number_format($summary['total'], 0, ',', ' ') }} F</strong></article><article class="{{ $summary['price_mismatches'] || $summary['line_mismatches'] ? 'is-warning' : 'is-ok' }}"><span>Prix à vérifier</span><strong>{{ $summary['price_mismatches'] + $summary['line_mismatches'] }}</strong><small>{{ $summary['price_mismatches'] }} PU différents du catalogue · {{ $summary['line_mismatches'] }} totaux différents de quantité × PU</small></article></section>

    @if($summary['duplicate_refs']->isNotEmpty())<div class="fsip-alert"><b>Références déjà validées :</b> {{ $summary['duplicate_refs']->implode(', ') }}. Corrige ou retire ces ventes avant de continuer.</div>@endif
    @if($summary['invalid_rows'] > 0)<div class="fsip-alert">{{ $summary['invalid_rows'] }} ligne(s) sont regroupées en premier dans « Produits à identifier ». Choisis le bon produit sur chaque ligne avant de valider.</div>@endif

    <form method="POST" action="{{ route('fair-sales-imports.confirm') }}" id="fairSalesConfirmForm">
        @csrf<input type="hidden" name="token" value="{{ $token }}">
        <section class="fsip-card"><div class="fsip-card-head"><div><h2>Détail à contrôler</h2><p>Tu peux corriger le produit, le PU et le montant ligne par ligne. Les lignes avec un écart restent visibles.</p></div><div class="fsip-actions">
            @if($summary['invalid_rows'] > 0)
                <button class="fsip-save" type="submit" formaction="{{ route('fair-sales-imports.mappings') }}">Enregistrer les produits sans valider les commandes</button>
            @endif
            <button class="fsip-submit" type="submit" {{ $summary['duplicate_refs']->isNotEmpty() ? 'disabled' : '' }}>Valider les {{ $summary['transactions'] }} commandes</button>
        </div></div>
            <div class="fsip-table-wrap"><table class="fsip-table"><thead><tr><th>Référence</th><th>Client / téléphone</th><th>Produit</th><th>Qté</th><th>PU fiche</th><th>Prix catalogue</th><th>Total ligne</th><th>Paiement</th></tr></thead><tbody>
            @foreach($rowGroups as $group)
                @if($group['rows']->isNotEmpty())
                    <tr class="fsip-group-row {{ $group['unmatched'] ? 'is-unmatched' : 'is-matched' }}"><th colspan="8">{{ $group['label'] }} · {{ $group['rows']->count() }} ligne(s)</th></tr>
                @endif
                @foreach($group['rows'] as $index => $row)
                <tr class="{{ $group['unmatched'] ? 'fsip-unmatched-row' : '' }}">
                    <td><b>{{ $row['transaction_ref'] }}</b><small>Ligne {{ $row['source_row'] }}</small></td>
                    <td>{{ $row['customer_name'] ?: 'Client foire' }}<small>{{ $row['customer_phone'] }}</small></td>
                    <td>
                        <select name="lines[{{ $index }}][product_id]" required>
                            @if(! $row['product_id'] || ! $products->contains('id', (int) $row['product_id']))
                                <option value="" selected>Choisir un produit…</option>
                            @endif
                            @foreach($products as $product)
                                <option value="{{ $product->id }}" {{ (int) $row['product_id'] === (int) $product->id ? 'selected' : '' }}>{{ $product->name }} · {{ number_format((int) $product->price, 0, ',', ' ') }} F</option>
                            @endforeach
                        </select>
                    </td>
                    <td><input type="number" min="1" max="10000" name="lines[{{ $index }}][quantity]" value="{{ $row['quantity'] }}" required></td>
                    <td><input type="number" min="0" name="lines[{{ $index }}][unit_price]" value="{{ $row['unit_price'] }}" required class="{{ ! $row['price_matches'] ? 'has-warning' : '' }}"></td>
                    <td>
                        {{ number_format($row['catalog_price'], 0, ',', ' ') }} F
                        @if(! $row['price_matches'])
                            <small class="fsip-warn">PU à vérifier</small>
                        @endif
                    </td>
                    <td>
                        <input type="number" min="0" name="lines[{{ $index }}][line_total]" value="{{ $row['line_total'] }}" required class="{{ ! $row['line_matches'] ? 'has-warning' : '' }}">
                        @if(! $row['line_matches'])
                            <small class="fsip-warn">Qté × PU ≠ total</small>
                        @endif
                    </td>
                    <td>{{ $row['payment_method'] }}</td>
                </tr>
                @endforeach
            @endforeach
            </tbody></table></div>
            <div class="fsip-confirm-bottom"><div><b>À la validation :</b> les commandes seront enregistrées comme livrées et payées au {{ \Carbon\Carbon::parse($payload['sale_date'])->format('d/m/Y') }}. Elles compteront dans le chiffre d’affaires. Aucun mouvement de stock ne sera créé.</div><button class="fsip-submit" id="fairSalesConfirmButton" type="submit" {{ $summary['duplicate_refs']->isNotEmpty() ? 'disabled' : '' }}>Confirmer l’import · {{ number_format($summary['total'], 0, ',', ' ') }} F</button></div>
        </section>
    </form>
</main>
<style>
.fsip-page{max-width:1600px;margin:auto;padding:24px;color:#273142}.fsip-back{display:inline-block;margin-bottom:13px;color:#861b1b;font-weight:750;text-decoration:none}.fsip-hero{padding:22px 25px;background:linear-gradient(115deg,#701515,#a22d29);color:#fff}.fsip-hero span{font-size:11px;font-weight:850;letter-spacing:.1em}.fsip-hero h1{margin:7px 0;font-size:clamp(24px,3vw,34px);font-weight:850}.fsip-hero p{margin:0;color:#f2dddd}.fsip-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:15px 0}.fsip-stats article{min-width:0;padding:15px 17px;border:1px solid #e0e5eb;background:#fff}.fsip-stats span,.fsip-stats small{display:block;color:#768296;font-size:12px}.fsip-stats strong{display:block;margin-top:6px;color:#293343;font-size:clamp(20px,2vw,28px);font-weight:850;overflow-wrap:anywhere}.fsip-stats .is-total{border-top:3px solid #861b1b}.fsip-stats .is-total strong{color:#861b1b}.fsip-stats .is-warning{background:#fff9ed;border-color:#ead9b6}.fsip-stats .is-warning strong,.fsip-warn{color:#9b6410!important}.fsip-stats .is-ok{background:#f0f8f2;border-color:#cce2d2}.fsip-alert{margin:12px 0;padding:12px 15px;border:1px solid #e8c8c5;background:#fff3f2;color:#872924}.fsip-success{margin:12px 0;padding:12px 15px;border:1px solid #b9ddc6;background:#eef8f1;color:#28673c;font-weight:700}.fsip-card{padding:18px;background:#fff;border:1px solid #e0e5eb}.fsip-card-head{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:14px}.fsip-card-head h2{margin:0 0 3px;font-size:20px;font-weight:850}.fsip-card-head p{margin:0;color:#748093;font-size:12px}.fsip-actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap;justify-content:flex-end}.fsip-submit,.fsip-save{min-height:42px;padding:10px 15px;font-weight:800;cursor:pointer;white-space:nowrap}.fsip-submit{border:0;background:#861b1b;color:#fff}.fsip-save{border:1px solid #861b1b;background:#fff;color:#861b1b}.fsip-submit:disabled{opacity:.45;cursor:not-allowed}.fsip-table-wrap{overflow:auto}.fsip-table{width:100%;min-width:1050px;border-collapse:collapse}.fsip-table th,.fsip-table td{padding:10px;border-bottom:1px solid #e9edf1;text-align:left;vertical-align:middle}.fsip-table th{background:#f5f6f8;color:#687588;font-size:10px;letter-spacing:.04em;text-transform:uppercase}.fsip-table td{font-size:12px}.fsip-table td small{display:block;margin-top:4px;color:#7b8797;font-size:10px}.fsip-table select,.fsip-table input{min-height:36px;padding:6px 8px;border:1px solid #d9dfe6;background:#fff;color:#364253;font:inherit}.fsip-table select{width:230px;max-width:30vw}.fsip-table input[type=number]{width:88px}.fsip-table input.has-warning{border-color:#d19735;background:#fffaf0}.fsip-warn{font-weight:750}.fsip-group-row th{padding:12px 10px;font-size:12px;letter-spacing:0;text-transform:none}.fsip-group-row.is-unmatched th{background:#fff0e7;color:#9a3a13}.fsip-group-row.is-matched th{background:#eef4f0;color:#315d41}.fsip-unmatched-row{background:#fffaf6}.fsip-unmatched-row select{border-color:#bd6b36!important;box-shadow:0 0 0 1px #bd6b3630}.fsip-confirm-bottom{display:flex;align-items:center;justify-content:space-between;gap:18px;margin-top:15px;padding:14px;background:#f7f5f4;color:#637083;font-size:12px;line-height:1.5}.fsip-confirm-bottom>div{max-width:800px}.fsip-confirm-bottom b{color:#323d4d}@media(max-width:900px){.fsip-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:600px){.fsip-page{padding:12px}.fsip-hero{padding:18px}.fsip-card{padding:13px}.fsip-card-head,.fsip-confirm-bottom{align-items:stretch;flex-direction:column}.fsip-actions{width:100%;align-items:stretch}.fsip-actions>*{width:100%;white-space:normal}.fsip-card-head .fsip-submit,.fsip-confirm-bottom .fsip-submit{width:100%}.fsip-stats{gap:8px}.fsip-stats article{padding:12px}.fsip-stats small{line-height:1.4}}
</style>
<script>
(function(){var form=document.getElementById('fairSalesConfirmForm');if(!form)return;var totalNode=document.getElementById('fairSalesTotal');var button=document.getElementById('fairSalesConfirmButton');var format=function(n){return new Intl.NumberFormat('fr-FR').format(n)+' F'};var update=function(){var total=0;form.querySelectorAll('input[name$="[line_total]"]').forEach(function(input){total+=Number(input.value)||0});if(totalNode)totalNode.textContent=format(total);if(button)button.textContent='Confirmer l’import · '+format(total)};form.addEventListener('input',function(event){if(event.target.matches('input[name$="[line_total]"]'))update()})})();
</script>
@endsection
