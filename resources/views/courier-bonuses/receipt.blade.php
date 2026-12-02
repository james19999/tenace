<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reçus de prime {{ $item->receipt_number }}</title>
    <style>
        *{box-sizing:border-box}body{margin:0;padding:24px;background:#eef0f3;color:#252a34;font:14px/1.45 Arial,sans-serif}.receipt-toolbar{max-width:850px;margin:0 auto 14px;display:flex;justify-content:space-between;align-items:center;gap:12px}.receipt-toolbar a,.receipt-toolbar button{padding:10px 15px;border:1px solid #7f1d1d;background:#7f1d1d;color:#fff;text-decoration:none;font-weight:700;cursor:pointer}.receipt-sheet{max-width:850px;margin:0 auto 20px;padding:28px 34px;background:#fff;border:1px solid #d8dbe1}.receipt-copy-label{display:flex;justify-content:space-between;gap:12px;padding-bottom:12px;border-bottom:2px solid #7f1d1d;color:#7f1d1d;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase}.receipt-sheet h1{margin:18px 0 4px;font-size:25px}.receipt-subtitle{margin:0;color:#667085}.receipt-number{margin:18px 0;padding:11px 13px;background:#f7f4f3;font-weight:800}.receipt-facts{display:grid;grid-template-columns:1fr 1fr;border-top:1px solid #e5e7eb}.receipt-facts div{padding:12px;border-bottom:1px solid #e5e7eb}.receipt-facts span{display:block;color:#697386;font-size:11px}.receipt-facts strong{display:block;margin-top:4px;font-size:15px}.receipt-amount{margin:18px 0;padding:17px;border:1px solid #d9c5c4;text-align:center}.receipt-amount span{display:block;color:#697386;font-size:11px;font-weight:700;text-transform:uppercase}.receipt-amount strong{display:block;margin-top:4px;color:#7f1d1d;font-size:29px}.receipt-confirmation{margin:16px 0;color:#4b5563}.receipt-signatures{display:grid;grid-template-columns:1fr 1fr;gap:28px;margin-top:38px}.receipt-signatures div{min-height:75px;padding-top:10px;border-top:1px solid #858b96}.receipt-signatures strong,.receipt-signatures span{display:block}.receipt-signatures span{margin-top:3px;color:#697386;font-size:11px}.receipt-footer{margin-top:22px;padding-top:10px;border-top:1px solid #e5e7eb;color:#697386;font-size:10px;text-align:center}
        @media print{ @page{size:A4;margin:12mm}body{padding:0;background:#fff}.receipt-toolbar{display:none}.receipt-sheet{max-width:none;margin:0;padding:7mm 8mm;border:1px solid #bbb;break-after:page;page-break-after:always}.receipt-sheet:last-child{break-after:auto;page-break-after:auto}.receipt-sheet h1{font-size:21px}.receipt-facts div{padding:9px}.receipt-amount{margin:13px 0;padding:12px}.receipt-signatures{margin-top:27px} }
        @media(max-width:600px){body{padding:10px}.receipt-sheet{padding:18px}.receipt-facts{grid-template-columns:1fr}.receipt-signatures{gap:18px}.receipt-copy-label{font-size:9px}}
    </style>
</head>
<body>
    <div class="receipt-toolbar"><a href="{{ route('employees.self-service') }}">Retour à mon espace</a><button type="button" onclick="window.print()">Imprimer les deux bons</button></div>
    @foreach(['LIVREUR' => 'Exemplaire du livreur', 'SOCIÉTÉ' => 'Exemplaire de la société'] as $copy => $copyLabel)
        <main class="receipt-sheet">
            <div class="receipt-copy-label"><span>TENACE TOGO · AKA</span><span>{{ $copyLabel }}</span></div>
            <h1>Reçu de paiement de prime</h1>
            <p class="receipt-subtitle">Prime hebdomadaire des livreurs</p>
            <div class="receipt-number">Reçu N° {{ $item->receipt_number }} · Copie {{ $copy }}</div>
            <section class="receipt-facts">
                <div><span>Livreur bénéficiaire</span><strong>{{ $item->courier_name }}</strong></div>
                <div><span>Téléphone</span><strong>{{ $item->courier_phone ?: 'Non renseigné' }}</strong></div>
                <div><span>Période de prime</span><strong>Du {{ \Carbon\Carbon::parse($item->week_start)->format('d/m/Y') }} au {{ \Carbon\Carbon::parse($item->week_end)->format('d/m/Y') }}</strong></div>
                <div><span>Date et heure du paiement</span><strong>{{ \Carbon\Carbon::parse($item->handled_at)->format('d/m/Y à H:i') }}</strong></div>
                <div><span>Payé par</span><strong>{{ $item->cashier_name ?: 'Caissier général' }}</strong></div>
                <div><span>Mode de paiement</span><strong>Espèces · Caisse générale</strong></div>
            </section>
            <div class="receipt-amount"><span>Montant reçu</span><strong>{{ number_format((int) $item->amount,0,',',' ') }} F CFA</strong></div>
            <p class="receipt-confirmation">Je reconnais avoir reçu le montant indiqué ci-dessus au titre de ma prime hebdomadaire. Le paiement a été enregistré par la caisse générale.</p>
            <div class="receipt-signatures"><div><strong>Signature du livreur</strong><span>{{ $item->courier_name }}</span></div><div><strong>Signature du caissier général</strong><span>{{ $item->cashier_name ?: 'TENACE TOGO · AKA' }}</span></div></div>
            <div class="receipt-footer">Document généré par le système de gestion TENACE TOGO · Référence {{ $item->receipt_number }}</div>
        </main>
    @endforeach
</body>
</html>
