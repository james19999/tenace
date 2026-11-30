<div class="product-cart-page">
    @if ($isPartner)
        @include('partners.orders.cart')
    @else
    @php
        $cartItems = Cart::instance('cart')->content();
        $cartSubtotal = (float) Cart::instance('cart')->subtotal(2, '.', '');
        $customerMode = old('costumer_id');
        $isCommercialManager = $isCommercialManager ?? false;
    @endphp

    <style>
        .product-cart-page{--cart-wine:#861b1b;--cart-ink:#272a35;--cart-muted:#747b89;--cart-line:#e7e9ee;--cart-bg:#f5f6f8;color:var(--cart-ink);width:100%;max-width:100%;min-width:0;padding:8px 0 34px}
        .product-cart-page *{box-sizing:border-box}
        .cart-shell{width:100%;max-width:1440px;min-width:0;margin:0 auto;padding:0 20px}
        .cart-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;margin:8px 0 24px}
        .cart-eyebrow{color:var(--cart-wine);font-size:12px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;margin:0 0 7px}
        .cart-heading h1{font-size:clamp(27px,3vw,38px);font-weight:800;line-height:1.12;margin:0;color:var(--cart-ink)}
        .cart-heading p{color:var(--cart-muted);margin:8px 0 0;font-size:15px}
        .cart-back-link{display:inline-flex;align-items:center;gap:8px;color:var(--cart-wine);font-weight:700;text-decoration:none;white-space:nowrap}
        .cart-alert{border:0;border-radius:12px;padding:14px 16px;margin:0 0 18px}
        .cart-stock-notice{margin:0 0 16px;padding:12px 15px;border-left:4px solid #c28b24;background:#fff8e8;color:#6f5119;font-size:13px;font-weight:650;line-height:1.5}
        .cart-layout{display:grid;width:100%;min-width:0;grid-template-columns:minmax(0,1.55fr) minmax(310px,.8fr);align-items:start;gap:22px}
        .cart-main,.cart-sidebar{min-width:0;display:grid;gap:18px}
        .cart-panel{width:100%;max-width:100%;min-width:0;background:#fff;border:1px solid var(--cart-line);border-radius:16px;box-shadow:0 8px 26px rgba(33,38,48,.045);overflow:hidden}
        .cart-panel-head{padding:19px 22px 16px;border-bottom:1px solid var(--cart-line);display:flex;align-items:center;justify-content:space-between;gap:12px}
        .cart-panel-head h2{font-size:17px;line-height:1.3;font-weight:800;margin:0}
        .cart-panel-head p{font-size:13px;color:var(--cart-muted);margin:4px 0 0}
        .cart-step{display:inline-grid;place-items:center;flex:0 0 32px;width:32px;height:32px;border-radius:10px;background:#f8eaea;color:var(--cart-wine);font-size:13px;font-weight:800}
        .cart-panel-body{padding:20px 22px}
        .cart-order-category{margin:0 0 18px;border-left:5px solid var(--cart-wine)}
        .cart-order-category .cart-panel-body{display:grid;grid-template-columns:minmax(220px,.8fr) minmax(280px,1.2fr);align-items:center;gap:18px}
        .cart-order-category-copy strong{display:block;font-size:15px;font-weight:800}
        .cart-order-category-copy small{display:block;margin-top:5px;color:var(--cart-muted);font-size:12px;line-height:1.5}
        .cart-order-category .form-control{height:46px;border:1px solid #dfe2e8;border-radius:8px;font-weight:750}
        .cart-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
        .cart-field{min-width:0}.cart-field.full{grid-column:1/-1}
        .cart-field.expedition-city-field{grid-column:1/-1}
        .cart-city-custom-label{display:block;margin:10px 0 6px!important;color:#555c69!important;font-size:12px!important;font-weight:700!important}
        .cart-field.anonymous-customer-help{padding:12px 14px;border-left:3px solid var(--cart-wine);background:#f8f3f3;color:#5f626c;font-size:12px;line-height:1.5}
        .cart-customer-create-actions{display:flex;flex-wrap:nowrap;align-items:stretch;gap:6px;margin-top:7px;width:100%;max-width:100%}
        .cart-customer-mode{display:inline-flex;flex:1 1 0;min-width:0;align-items:center;justify-content:center;gap:6px;min-height:36px;padding:6px 9px;border:1px solid #d8dce3;background:#fff;color:#505765;font-size:11px;font-weight:700;white-space:nowrap;cursor:pointer}
        .cart-customer-mode:hover,.cart-customer-mode.is-selected{border-color:var(--cart-wine);background:#f8eeee;color:var(--cart-wine)}
        .cart-customer-mode .material-icons{flex:0 0 auto;font-size:16px}
        .cart-customer-anonymize{display:inline-flex;align-items:center;gap:7px;margin-top:9px;padding:8px 11px;border:1px solid #d9dde5;background:#fff;color:#575d69;font-size:12px;font-weight:750;cursor:pointer}
        .cart-customer-anonymize:hover{border-color:var(--cart-wine);background:#fbf3f3;color:var(--cart-wine)}
        .cart-customer-anonymize[hidden]{display:none!important}
        .cart-anonymize-dialog{width:min(520px,calc(100vw - 28px));max-width:520px;padding:0;border:1px solid #d9dde5;background:#fff;color:var(--cart-ink);box-shadow:0 22px 70px rgba(25,30,40,.25)}
        .cart-anonymize-dialog::backdrop{background:rgba(26,30,38,.56)}
        .cart-anonymize-dialog-head{display:flex;align-items:center;justify-content:space-between;padding:18px 20px;border-bottom:1px solid var(--cart-line)}
        .cart-anonymize-dialog-icon{display:grid;place-items:center;width:42px;height:42px;background:#f8eeee;color:var(--cart-wine)}
        .cart-anonymize-dialog .cart-anonymize-dialog-head .cart-anonymize-dialog-close{display:grid;flex:0 0 40px;place-items:center;width:40px;min-width:40px;height:40px;margin:0;padding:0;border:1px solid var(--cart-line);background:#fff;color:#555;font-size:24px;font-weight:400;line-height:1;white-space:nowrap;overflow:hidden;cursor:pointer}
        .cart-anonymize-dialog .cart-anonymize-dialog-head .cart-anonymize-dialog-close:hover{border-color:var(--cart-wine);background:#f8eeee;color:var(--cart-wine)}
        .cart-anonymize-dialog-content{padding:20px}
        .cart-anonymize-dialog-content h2{margin:0 0 9px;font-size:20px;font-weight:800}
        .cart-anonymize-dialog-content p{margin:0;color:var(--cart-muted);font-size:14px;line-height:1.6}
        .cart-anonymize-dialog-warning{margin-top:14px;padding:12px;border-left:3px solid #bd8a28;background:#fbf7ee;color:#66552f;font-size:12px;line-height:1.5}
        .cart-anonymize-progress{margin:16px 20px 0;padding:13px;border:1px solid var(--cart-line);background:#f7f8fa}
        .cart-anonymize-progress[hidden]{display:none!important}
        .cart-anonymize-progress progress{display:block;width:100%;height:12px;margin-bottom:8px;accent-color:var(--cart-wine)}
        .cart-anonymize-progress-text{display:block;color:#4d5360;font-size:12px;font-weight:750}
        .cart-anonymize-progress-error{color:#a52727}
        .cart-anonymize-dialog-actions{display:flex;justify-content:flex-end;gap:9px;padding:15px 20px;border-top:1px solid var(--cart-line)}
        .cart-anonymize-dialog-actions button{min-height:42px;padding:9px 14px;border:1px solid var(--cart-line);background:#fff;color:#4d5360;font-size:13px;font-weight:750;cursor:pointer}
        .cart-anonymize-dialog-actions .cart-anonymize-confirm{border-color:var(--cart-wine);background:var(--cart-wine);color:#fff}
        .cart-field[hidden]{display:none!important}
        .cart-field label{display:block;color:#454a56;font-size:13px;font-weight:700;margin:0 0 7px}
        .cart-optional{margin-left:5px;color:var(--cart-muted);font-size:11px;font-weight:500}
        .cart-field .form-control{height:45px;border:1px solid #dfe2e8;border-radius:9px;box-shadow:none;color:var(--cart-ink);font-size:14px;max-width:100%}
        .cart-field .select2-container{width:100%!important}
        .cart-field .select2-container--default .select2-selection--single{height:45px;border:1px solid #dfe2e8;border-radius:9px}
        .cart-field .select2-container--default .select2-selection--single .select2-selection__rendered{padding:8px 12px;color:var(--cart-ink);line-height:27px}
        .cart-field .select2-container--default .select2-selection--single .select2-selection__arrow{height:43px;right:7px}
        .cart-field textarea.form-control{height:auto;min-height:88px;padding:11px 13px;resize:vertical}
        .cart-field .form-control:focus{border-color:#bd7777;box-shadow:0 0 0 3px rgba(134,27,27,.09)}
        .cart-help{display:block;color:var(--cart-muted);font-size:12px;line-height:1.45;margin-top:6px}
        .cart-field-error{display:block;color:#bd2525;font-size:12px;margin-top:5px}
        .cart-subsection{border-top:1px solid var(--cart-line);margin-top:20px;padding-top:18px}
        .cart-subsection-title{font-size:13px;font-weight:800;color:#535967;margin:0 0 14px}
        .cart-table-wrap{width:100%;max-width:100%;min-width:0;overflow-x:auto;overscroll-behavior-x:contain}
        .cart-table{width:100%;border-collapse:collapse;min-width:620px}
        .cart-table th{background:#f7f8fa;color:#6e7480;font-size:11px;letter-spacing:.06em;text-transform:uppercase;font-weight:800;padding:12px 14px;text-align:left;border-bottom:1px solid var(--cart-line)}
        .cart-table td{padding:14px;border-bottom:1px solid #edf0f3;vertical-align:middle;font-size:14px}
        .cart-table tr:last-child td{border-bottom:0}
        .cart-product{display:flex;align-items:center;gap:12px;min-width:0}
        .cart-product-thumb{width:46px;height:46px;flex:0 0 46px;border-radius:10px;display:grid;place-items:center;background:#f8eeee;color:var(--cart-wine);overflow:hidden}
        .cart-product-thumb img{width:100%;height:100%;object-fit:cover}
        .cart-product-placeholder{font-size:22px}
        .cart-product-placeholder[hidden]{display:none}
        .cart-product-name{font-weight:750;color:var(--cart-ink);line-height:1.35;overflow-wrap:anywhere}
        .cart-product-meta{font-size:12px;color:var(--cart-muted);margin-top:3px}
        .cart-price{white-space:nowrap;font-weight:650}.cart-price-stack{display:flex;flex-direction:column;align-items:flex-start;gap:2px}.cart-price-old{color:#8b919d;font-size:11px;font-weight:500}.cart-price-current{color:#26764d;font-weight:800}.cart-price-discount{color:#26764d;font-size:10px;font-weight:650}
        .cart-quantity{display:inline-flex;align-items:center;border:1px solid var(--cart-line);border-radius:9px;overflow:hidden;white-space:nowrap}
        .cart-quantity button{width:32px;height:32px;border:0;background:#f7f8fa;color:#4e5360;font-weight:800}
        .cart-quantity button:disabled{opacity:.42;cursor:not-allowed}
        .cart-quantity span{min-width:34px;text-align:center;font-weight:750}
        .cart-quantity input{width:62px;height:34px;padding:0 4px;border:0;border-left:1px solid var(--cart-line);border-right:1px solid var(--cart-line);outline:0;text-align:center;font:inherit;font-weight:750;color:var(--cart-ink);appearance:textfield;-moz-appearance:textfield}
        .cart-quantity input::-webkit-inner-spin-button,.cart-quantity input::-webkit-outer-spin-button{-webkit-appearance:none;margin:0}
        .cart-remove{border:0;background:#fff1f1;color:#ad2929;border-radius:8px;width:34px;height:34px}
        .cart-empty{padding:42px 22px;text-align:center}
        .cart-empty-icon{width:58px;height:58px;margin:0 auto 14px;border-radius:18px;background:#f8eeee;color:var(--cart-wine);display:grid;place-items:center}
        .cart-empty h3{font-size:18px;font-weight:800;margin:0 0 6px}.cart-empty p{color:var(--cart-muted);margin:0 auto 18px;max-width:390px;font-size:14px}
        .cart-empty a,.cart-primary-btn{display:inline-flex;justify-content:center;align-items:center;gap:9px;background:var(--cart-wine);border:1px solid var(--cart-wine);color:white!important;border-radius:10px;padding:11px 16px;font-weight:750;text-decoration:none}
        .cart-summary{position:sticky;top:18px}
        .cart-summary .cart-panel-body{padding:20px}
        .cart-summary-line{display:flex;justify-content:space-between;align-items:flex-start;gap:14px;padding:10px 0;color:#656b78;font-size:14px}
        .cart-summary-line strong{color:var(--cart-ink);text-align:right;white-space:nowrap}
        .cart-summary-promotion{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:4px 0 8px;padding:11px 12px;border:1px solid #d8eadb;border-radius:9px;background:#f2faf3;color:#285e35;font-size:13px}.cart-summary-promotion-copy{display:flex;align-items:flex-start;gap:8px;min-width:0}.cart-summary-promotion .material-icons{font-size:18px;line-height:1.2}.cart-summary-promotion-copy strong,.cart-summary-promotion-copy small{display:block}.cart-summary-promotion-copy strong{font-size:13px}.cart-summary-promotion-copy small{margin-top:3px;color:#52715a;font-size:11px;line-height:1.4}.cart-summary-promotion>strong{white-space:nowrap;font-size:13px}
        .cart-summary-line.total{border-top:1px solid var(--cart-line);margin-top:8px;padding-top:16px;color:var(--cart-ink);font-size:16px;font-weight:800}
        .cart-summary-line.total strong{font-size:21px;color:var(--cart-wine)}
        .cart-summary-note{padding:11px 12px;background:#f8f8fa;border-radius:9px;color:var(--cart-muted);font-size:12px;line-height:1.5;margin-top:12px}
        .cart-primary-btn{width:100%;margin-top:16px;min-height:48px;font-size:15px;cursor:pointer}
        .cart-primary-btn:disabled{opacity:.48;cursor:not-allowed}
        .cart-submit-spinner{display:inline-block;width:18px;height:18px;flex:0 0 18px;border:2px solid rgba(255,255,255,.45);border-top-color:#fff;border-radius:50%;animation:cart-submit-spin .7s linear infinite}
        .cart-submit-spinner[hidden]{display:none}
        .cart-primary-btn[aria-busy="true"]{opacity:.88;cursor:wait}
        @keyframes cart-submit-spin{to{transform:rotate(360deg)}}
        .cart-paid-field{margin-top:14px;padding:13px;border:1px solid #f0c7c7;background:#fff8f8}
        .cart-paid-field label{display:block;margin:0 0 7px;color:#861b1b;font-size:12px;font-weight:800}
        .cart-paid-field .form-control{height:42px;border:1px solid #dfb9b9;border-radius:0}
        .cart-paid-field small{display:block;margin-top:6px;color:var(--cart-muted);font-size:11px;line-height:1.4}
        .cart-balance-line{color:#861b1b;font-weight:800}
        .cart-balance-line strong{color:#861b1b!important}
        .cart-mobile-submit{display:none}
        @media(max-width:991px){.cart-layout{grid-template-columns:minmax(0,1fr) 300px;gap:15px}.cart-shell{padding:0}.cart-panel-head,.cart-panel-body{padding-left:17px;padding-right:17px}}
        @media(max-width:767px){.product-cart-page{padding-top:0}.cart-shell{padding:0}.cart-heading{align-items:flex-start;margin:8px 0 18px}.cart-heading p{font-size:13px}.cart-back-link{font-size:13px}.cart-layout{grid-template-columns:minmax(0,1fr);gap:14px}.cart-summary{position:static}.cart-sidebar{order:2}.cart-main{order:1}.cart-panel{border-radius:13px}.cart-panel-head{padding:15px}.cart-panel-body{padding:16px}.cart-order-category .cart-panel-body{grid-template-columns:minmax(0,1fr);gap:12px}.cart-form-grid{grid-template-columns:minmax(0,1fr);gap:13px}.cart-field,.cart-field.full{grid-column:1/-1;width:100%;max-width:100%}.cart-field .form-control{width:100%;height:43px}.cart-customer-create-actions{gap:6px}.cart-customer-mode{min-height:42px;padding:6px 7px;font-size:11px;line-height:1.2;white-space:normal;text-align:center}.cart-table{min-width:580px}.cart-summary .cart-panel-body{padding:16px}.cart-primary-btn{margin-top:12px}}
        @media(max-width:480px){.cart-heading{display:block}.cart-back-link{margin-top:12px}.cart-heading h1{font-size:27px}.cart-form-grid{grid-template-columns:minmax(0,1fr)}.cart-field.full{grid-column:auto}.cart-panel-head h2{font-size:15px}.cart-panel-head p{font-size:12px}.cart-table th,.cart-table td{padding:11px 10px}.cart-product-thumb{width:40px;height:40px;flex-basis:40px}.cart-empty{padding:32px 16px}}
        @media(max-width:380px){.cart-customer-create-actions{gap:4px}.cart-customer-mode{gap:4px;padding:5px;font-size:10px}.cart-customer-mode .material-icons{font-size:14px}}
        /* Surfaces nettes et carrées, cohérentes avec le reste de l'application. */
        .product-cart-page .cart-panel{border-radius:0;box-shadow:none;border-color:#d9dde5}
        .product-cart-page .cart-alert,.product-cart-page .cart-step,
        .product-cart-page .cart-field .form-control,
        .product-cart-page .cart-field .select2-container--default .select2-selection--single,
        .product-cart-page .cart-product-thumb,.product-cart-page .cart-quantity,
        .product-cart-page .cart-remove,.product-cart-page .cart-empty-icon,
        .product-cart-page .cart-empty a,.product-cart-page .cart-primary-btn,
        .product-cart-page .cart-summary-note{border-radius:0}
        .product-cart-page .cart-panel-head{background:#fff}
        .product-cart-page .cart-table th{background:#f1f3f6}
        .product-cart-page .cart-quantity{border-color:#d9dde5}
        .product-cart-page .cart-remove{border:1px solid #f0d2d2}
        .product-cart-page .cart-primary-btn,.product-cart-page .cart-empty a{min-height:46px;letter-spacing:.01em}
        @media(max-width:767px){.product-cart-page .cart-shell{padding-left:0;padding-right:0}.product-cart-page .cart-panel-head,.product-cart-page .cart-panel-body{padding-left:14px;padding-right:14px}}
        @media(max-width:767px){
            .product-cart-page .cart-table-wrap{overflow-x:hidden}
            .product-cart-page .cart-table{display:block;width:100%;min-width:0}
            .product-cart-page .cart-table thead{display:none}
            .product-cart-page .cart-table tbody{display:grid;width:100%}
            .product-cart-page .cart-table tbody tr{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:2px 12px;padding:10px 14px;border-bottom:1px solid var(--cart-line)}
            .product-cart-page .cart-table tbody tr:last-child{border-bottom:0}
            .product-cart-page .cart-table td{display:flex;min-width:0;align-items:flex-start;flex-direction:column;gap:4px;padding:8px 2px;border:0;white-space:normal;font-size:12px}
            .product-cart-page .cart-table td:first-child{grid-column:1/-1;display:block;padding-bottom:10px;border-bottom:1px solid #edf0f3}
            .product-cart-page .cart-product{width:100%;min-width:0;gap:10px}
            .product-cart-page .cart-product>div:last-child{min-width:0}
            .product-cart-page .cart-table td:nth-child(2)::before{content:"Prix unitaire"}
            .product-cart-page .cart-table td:nth-child(3)::before{content:"Quantité"}
            .product-cart-page .cart-table td:nth-child(4)::before{content:"Total"}
            .product-cart-page .cart-table td:nth-child(2)::before,.product-cart-page .cart-table td:nth-child(3)::before,.product-cart-page .cart-table td:nth-child(4)::before{color:var(--cart-muted);font-size:10px;font-weight:700}
            .product-cart-page .cart-table td:nth-child(5){grid-column:2;grid-row:3;align-items:flex-end;justify-content:flex-end}
            .product-cart-page .cart-table .cart-price{font-size:13px}
        }
    </style>

    <div class="cart-shell">
        <div class="cart-heading">
            <div>
                <p class="cart-eyebrow">{{ $isCommercialManager ? 'Ventes grossistes' : 'Gestion des commandes' }}</p>
                <h1>{{ $isCommercialManager ? 'Panier grossiste' : 'Panier de commande' }}</h1>
                <p>Vérifie les articles et les informations de livraison avant validation.</p>
            </div>
            <a class="cart-back-link" href="{{ route('product') }}"><span class="material-icons" aria-hidden="true">arrow_back</span>Retour au catalogue</a>
        </div>

        @if (Session::has('error'))
            <div class="alert alert-danger cart-alert"><strong>{{ session('error') }}</strong></div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger cart-alert"><ul class="mb-0">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>
        @endif
        @if($stockNotice !== '')<div class="cart-stock-notice" role="alert" aria-live="assertive">{{ $stockNotice }}</div>@endif

        @if (Session::has('messages'))
            <div class="alert alert-success cart-alert"><strong>{{ session('messages') }}</strong></div>
        @endif

        <form method="POST" action="{{ route('palceorder') }}" id="product-cart-order-form">
            @csrf

            @unless ($isCommercialManager)<section class="cart-panel cart-order-category" aria-labelledby="cart-order-category-title">
                <div class="cart-panel-body">
                    <div class="cart-order-category-copy">
                        <strong id="cart-order-category-title">Type de commande détecté automatiquement</strong>
                        <small>Le type grossiste est activé dès qu’un produit atteint un seuil de quantité configuré.</small>
                    </div>
                    <div class="cart-order-category-copy" aria-live="polite">
                        <strong>{{ $isWholesaleOrder ? 'Commande grossiste détectée' : 'Commande classique' }}</strong>
                        <small>{{ $isWholesaleOrder ? 'Tarifs par quantité et stock de la boutique grossiste appliqués.' : 'Le prix normal reste appliqué jusqu’à ce qu’un seuil grossiste soit atteint.' }}</small>
                    </div>
                    @if($promotionSummary !== '')<div class="cart-order-category-copy" aria-live="polite"><strong>Promotion</strong><small>{{ $promotionSummary }}</small></div>@endif
                </div>
            </section>@endunless
            <input type="hidden" name="is_wholesale" value="{{ $isWholesaleOrder ? 1 : 0 }}">

            <div class="cart-layout">
                <main class="cart-main">
                    <section class="cart-panel" aria-labelledby="cart-products-title">
                        <div class="cart-panel-head">
                            <div><h2 id="cart-products-title">Articles de la commande</h2><p>{{ $cartItems->count() }} référence(s) · {{ Cart::instance('cart')->count() }} article(s)</p></div>
                            <span class="cart-step">01</span>
                        </div>

                        @if ($cartItems->count() > 0)
                            <div class="cart-table-wrap">
                                <table class="cart-table">
                                    <thead><tr><th>Produit</th><th>Prix unitaire</th><th>Quantité</th><th>Total</th><th><span class="sr-only">Actions</span></th></tr></thead>
                                    <tbody>
                                        @foreach ($cartItems as $items)
                                            @php
                                                $productImage = $items->model->img ?? null;
                                                $minimumWholesaleQuantity = $isCommercialManager
                                                    ? (int) $items->model->quantityPriceTiers()->min('min_quantity')
                                                    : 1;
                                                $productImageUrl = null;
                                                if ($productImage) {
                                                    if (\Illuminate\Support\Str::startsWith($productImage, ['http://', 'https://', '/'])) {
                                                        $productImageUrl = $productImage;
                                                    } elseif (\Illuminate\Support\Str::startsWith($productImage, ['image/', 'storage/'])) {
                                                        $productImageUrl = asset($productImage);
                                                    } else {
                                                        $productImageUrl = url('image/' . ltrim($productImage, '/'));
                                                    }
                                                }
                                            @endphp
                                            <tr wire:key="cart-row-{{ $items->rowId }}">
                                                <td>
                                                    <div class="cart-product">
                                                        <div class="cart-product-thumb">
                                                            @if ($productImageUrl)
                                                                <img src="{{ $productImageUrl }}" alt="{{ $items->model->name ?? 'Produit' }}" loading="lazy" onerror="this.remove();var fallback=this.parentElement.querySelector('[data-product-placeholder]');if(fallback)fallback.hidden=false;">
                                                            @endif
                                                            <span class="material-icons cart-product-placeholder" data-product-placeholder aria-hidden="true" @if ($productImageUrl) hidden @endif>inventory_2</span>
                                                        </div>
                                                        <div><div class="cart-product-name">{{ $items->model->name ?? 'Produit' }}</div><div class="cart-product-meta">Réf. {{ $items->id }}</div></div>
                                                    </div>
                                                </td>
                                                <td class="cart-price">
                                                    @if(isset($cartRegularUnitPrices[$items->id]))
                                                        <span class="cart-price-stack">
                                                            <s class="cart-price-old">{{ number_format((float) $cartRegularUnitPrices[$items->id], 0, ',', ' ') }} F</s>
                                                            <strong class="cart-price-current">{{ number_format((float) $items->price, 0, ',', ' ') }} F</strong>
                                                            <small class="cart-price-discount">{{ $cartPromotionLabels[$items->id] ?? 'Prix promotionnel' }}</small>
                                                        </span>
                                                    @else
                                                        {{ number_format((float) $items->price, 0, ',', ' ') }} F
                                                    @endif
                                                </td>
                                                <td>
                                                    <div class="cart-quantity" aria-label="Quantité">
                                                        @unless ($isCommercialManager)<button type="button" aria-label="Diminuer la quantité" wire:click.prevent="decrement('{{ $items->rowId }}')" @disabled($items->qty <= 1)>−</button>@endunless
                                                        <input type="number" min="{{ max(1, $minimumWholesaleQuantity) }}" max="{{ max((int) $items->qty, $this->availableShopQuantity($items->model)) }}" value="{{ $items->qty }}" aria-label="Quantité de {{ $items->model->name ?? 'produit' }}" wire:input.debounce.400ms="setQuantity('{{ $items->rowId }}', $event.target.value)">
                                                        @unless ($isCommercialManager)<button type="button" aria-label="Augmenter la quantité" wire:click.prevent="increment('{{ $items->rowId }}')" wire:loading.attr="disabled" wire:target="increment('{{ $items->rowId }}')">+</button>@endunless
                                                    </div>
                                                    @if ($isCommercialManager)<small class="cart-help">Modification par quantité, minimum {{ $minimumWholesaleQuantity }} unités.</small>@endif
                                                </td>
                                                <td class="cart-price">
                                                    @if(isset($cartRegularUnitPrices[$items->id]))
                                                        <span class="cart-price-stack">
                                                            <s class="cart-price-old">{{ number_format((float) $cartRegularUnitPrices[$items->id] * (int) $items->qty, 0, ',', ' ') }} F</s>
                                                            <strong class="cart-price-current">{{ number_format((float) $items->price * (int) $items->qty, 0, ',', ' ') }} F</strong>
                                                        </span>
                                                    @else
                                                        {{ number_format((float) $items->price * (int) $items->qty, 0, ',', ' ') }} F
                                                    @endif
                                                </td>
                                                <td><button type="button" class="cart-remove" title="Retirer le produit" aria-label="Retirer {{ $items->model->name ?? 'le produit' }}" wire:click.prevent="destroy('{{ $items->rowId }}')"><span class="material-icons" aria-hidden="true">delete_outline</span></button></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="cart-empty">
                                <div class="cart-empty-icon"><span class="material-icons" aria-hidden="true">shopping_bag</span></div>
                                <h3>Ton panier est encore vide</h3>
                                <p>Choisis des produits dans le catalogue pour commencer à préparer cette commande.</p>
                                <a href="{{ route('product') }}"><span class="material-icons" aria-hidden="true">inventory_2</span>Voir les produits</a>
                            </div>
                        @endif
                    </section>

                    <section class="cart-panel" aria-labelledby="cart-customer-title" wire:ignore>
                        <div class="cart-panel-head"><div><h2 id="cart-customer-title">Cliente et livraison</h2><p>Les champs nécessaires à la préparation de la commande.</p></div><span class="cart-step">02</span></div>
                        <div class="cart-panel-body">
                            <div class="cart-form-grid">
                                <div class="cart-field full">
                                    <label for="order-costumer-id">Cliente</label>
                                    <div wire:ignore>
                                        <select id="order-costumer-id" class="js-customer-search form-control" data-ajax-url="{{ route('costumer.search') }}" name="costumer_id" style="width:100%">
                                            <option value="" @selected(old('costumer_id', '') === '')>Rechercher ou choisir un client</option>
                                            <option value="anonymous" @selected(old('costumer_id') === 'anonymous')>Client anonyme · générer un identifiant</option>
                                            @if ($selectedCostumer)<option value="{{ $selectedCostumer->id }}" selected>{{ $selectedCostumer->name }} | {{ $selectedCostumer->phone }}</option>@endif
                                        </select>
                                    </div>
                                    <div class="cart-customer-create-actions" role="group" aria-label="Option client anonyme">
                                        <button type="button" class="cart-customer-mode" data-customer-mode="anonymous" aria-pressed="false"><span class="material-icons" aria-hidden="true">visibility_off</span>Client anonyme</button>
                                    </div>
                                    @if(in_array(auth()->user()?->user_type, ['ADMINUSER', 'MNG'], true) && $hasNamedCustomers)
                                        <button type="button" class="cart-customer-anonymize" data-open-anonymize-dialog><span class="material-icons" aria-hidden="true">group_off</span>Anonymiser tous les clients existants</button>
                                        <small class="cart-help">Le nom de chaque fiche et son affichage dans les anciennes commandes seront remplacés par un identifiant CL-… Les coordonnées de livraison seront conservées.</small>
                                        <dialog class="cart-anonymize-dialog" id="cartAnonymizeDialog" aria-labelledby="cartAnonymizeTitle" aria-describedby="cartAnonymizeDescription">
                                            <div class="cart-anonymize-dialog-head"><span class="cart-anonymize-dialog-icon material-icons" aria-hidden="true">group_off</span><button type="button" class="cart-anonymize-dialog-close" data-close-anonymize-dialog aria-label="Fermer">×</button></div>
                                            <div class="cart-anonymize-dialog-content"><h2 id="cartAnonymizeTitle">Anonymiser tous les clients ?</h2><p id="cartAnonymizeDescription">Le nom de chaque fiche client nominative sera remplacé par un identifiant CL-… Les commandes passées afficheront également ce nouvel identifiant.</p><div class="cart-anonymize-dialog-warning">Les numéros de téléphone et les adresses seront conservés pour permettre les livraisons. Cette action concerne toutes les fiches clients existantes.</div></div>
                                            <div class="cart-anonymize-progress" data-anonymize-progress hidden role="status" aria-live="polite"><progress max="100" value="0" data-anonymize-progress-bar></progress><span class="cart-anonymize-progress-text" data-anonymize-progress-text>Préparation de la synchronisation…</span></div>
                                            <div class="cart-anonymize-dialog-actions"><button type="button" data-close-anonymize-dialog>Annuler</button><button type="button" class="cart-anonymize-confirm" data-start-anonymization>Confirmer l’anonymisation</button></div>
                                        </dialog>
                                    @endif
                                    @error('costumer_id')<span class="cart-field-error">{{ $message }}</span>@enderror
                                </div>

                                <div class="cart-field new-customer-field" @if ($customerMode !== 'anonymous') hidden @endif><label for="phone">Téléphone</label><input type="text" class="form-control" id="phone" name="phone" placeholder="Numéro de téléphone" value="{{ old('phone') }}">@error('phone')<span class="cart-field-error">{{ $message }}</span>@enderror</div>
                                <div class="cart-field full"><label for="delivery-address">Adresse de livraison <span class="cart-optional">Facultatif</span></label><textarea class="form-control" id="delivery-address" name="delivery_address" rows="2" maxlength="1000" placeholder="Ville, quartier, rue ou repère…">{{ old('delivery_address') }}</textarea>@error('delivery_address')<span class="cart-field-error">{{ $message }}</span>@enderror<small class="cart-help">Cette adresse s’applique uniquement à cette commande. Laisse le champ vide pour utiliser l’adresse enregistrée sur la fiche cliente.</small></div>
                                <div class="cart-field full"><label for="delivery-location-url">Position Google Maps <span class="cart-optional">Facultatif</span></label><input class="form-control" id="delivery-location-url" type="url" name="delivery_location_url" maxlength="2048" value="{{ old('delivery_location_url') }}" placeholder="Lien de position ou repère Google Maps">@error('delivery_location_url')<span class="cart-field-error">{{ $message }}</span>@enderror<small class="cart-help">Ajoute le lien partagé par la cliente pour que le système estime quels livreurs sont les plus proches.</small>
                                    @include('orders.partials.delivery-location-search', ['addressInputId' => 'delivery-address', 'mapUrlInputId' => 'delivery-location-url', 'countrySelectId' => 'shipping-country', 'countryCode' => 'TG'])
                                </div>
                                <div class="cart-field full"><label for="delivery-phone">Téléphone à appeler pour cette livraison <span class="cart-optional">Facultatif</span></label><input class="form-control" id="delivery-phone" type="tel" name="delivery_phone" maxlength="50" value="{{ old('delivery_phone') }}" placeholder="Laisse vide pour utiliser le numéro de la cliente">@error('delivery_phone')<span class="cart-field-error">{{ $message }}</span>@enderror<small class="cart-help">Tu peux indiquer un autre numéro si la cliente demande d’être jointe sur celui-ci. Il ne modifie pas sa fiche.</small></div>
                                <div class="cart-field full anonymous-customer-help" hidden>Le nom ne sera pas demandé. Un identifiant client sera généré automatiquement ; seul le téléphone est nécessaire. L’adresse de livraison reste facultative.</div>
                                <div class="cart-field full"><label for="tax">Frais de livraison (F CFA) <span class="text-danger">*</span></label><input type="number" min="0" step="1" class="form-control" id="tax" name="tax" value="{{ old('tax', 0) }}" data-has-old-value="{{ old('tax') !== null ? '1' : '0' }}" placeholder="0">@error('tax')<span class="cart-field-error">{{ $message }}</span>@enderror</div>
                                <div class="cart-field full"><label for="delivery-mode">Mode de livraison <span class="text-danger">*</span></label><select class="form-control" id="delivery-mode" name="delivery_mode"><option value="local" @selected(old('delivery_mode', 'local') === 'local')>Livraison locale</option><option value="expedition" @selected(old('delivery_mode') === 'expedition')>Expédition vers une autre ville / un autre pays</option></select>@error('delivery_mode')<span class="cart-field-error">{{ $message }}</span>@enderror</div>
                                <div class="cart-field expedition-field" data-expedition-field @if(old('delivery_mode', 'local') !== 'expedition') hidden @endif><label for="transport-company">Transporteur / moyen de transport <span class="text-danger">*</span></label><select class="form-control js-transport-company" id="transport-company" name="transport_company" data-placeholder="Choisir ou saisir un transporteur"><option value="">Choisir ou saisir un transporteur</option>
                                    @foreach($transportCompanies as $transportCompany)<option value="{{ $transportCompany }}" @selected(old('transport_company') === $transportCompany)>{{ $transportCompany }}</option>@endforeach
                                    @if(old('transport_company') && ! $transportCompanies->contains(old('transport_company')))
                                        <option value="{{ old('transport_company') }}" selected>{{ old('transport_company') }}</option>
                                    @endif
                                </select><small class="cart-help">Les transporteurs déjà créés sont proposés. Tu peux aussi saisir un nouveau nom : il sera enregistré automatiquement.</small>@error('transport_company')<span class="cart-field-error">{{ $message }}</span>@enderror</div>
                                <div class="cart-field expedition-field" data-expedition-field @if(old('delivery_mode', 'local') !== 'expedition') hidden @endif><label for="shipping-country">Pays de destination <span class="text-danger">*</span></label><select class="form-control js-country-search" id="shipping-country" name="shipping_country" style="width:100%" onchange="window.refreshProductCartShippingCities(this)"><option value="">Choisir un pays</option>@foreach(\App\Support\WestAfricaShippingCatalog::countries() as $countryCode => $countryData)<option value="{{ $countryCode }}" @selected(old('shipping_country') === $countryCode)>{{ $countryData['label'] }}</option>@endforeach</select>@error('shipping_country')<span class="cart-field-error">{{ $message }}</span>@enderror</div>
                                <div class="cart-field expedition-field expedition-city-field" data-expedition-field @if(old('delivery_mode', 'local') !== 'expedition') hidden @endif>
                                    <label for="shipping-city">Ville de destination <span class="text-danger">*</span></label>
                                    <select class="form-control" id="shipping-city" name="shipping_city" data-selected-city="{{ old('shipping_city') }}" data-cities-url-template="{{ route('shipping.cities', ['country' => '__COUNTRY__']) }}" required>
                                        <option value="">Choisis d’abord un pays</option>
                                        @if(old('shipping_city'))<option value="{{ old('shipping_city') }}" selected>{{ old('shipping_city') }}</option>@endif
                                    </select>
                                    <label class="cart-city-custom-label" for="shipping-city-custom">Ville absente de la liste ?</label>
                                    <input type="text" class="form-control" id="shipping-city-custom" placeholder="Saisis le nom de la ville" autocomplete="off">
                                    <small class="cart-help" data-shipping-city-status>Choisis une suggestion ou saisis une autre ville dans le champ ci-dessus.</small>
                                    @error('shipping_city')<span class="cart-field-error">{{ $message }}</span>@enderror
                                </div>
                            </div>

                            <div class="cart-subsection" wire:ignore><p class="cart-subsection-title">Planification et détails</p>
                                <div class="cart-form-grid">
                                    <div class="cart-field"><label for="date_order">Date de livraison <span class="text-danger">*</span></label><input type="date" class="form-control" id="date_order" name="date_order" value="{{ old('date_order', now()->toDateString()) }}">@error('date_order')<span class="cart-field-error">{{ $message }}</span>@enderror</div>
                                    <div class="cart-field"><label for="time">Heure de livraison <span class="text-danger">*</span></label><input type="time" name="time" id="time" value="{{ old('time') }}" class="form-control">@error('time')<span class="cart-field-error">{{ $message }}</span>@enderror</div>
                                    <div class="cart-field"><label for="order-type">Type de commande</label><select name="type" id="order-type" class="form-control"><option value="PU" @selected(old('type', 'PU') === 'PU')>Publique</option><option value="PR" @selected(old('type') === 'PR')>Privée</option></select>@error('type')<span class="cart-field-error">{{ $message }}</span>@enderror</div>
                                    <div class="cart-field"><label for="remise">Remise (%)</label><input type="number" min="0" max="100" step="1" class="form-control" id="remise" name="remis" placeholder="0" value="{{ old('remis', 0) }}" data-has-old-value="{{ old('remis') !== null ? '1' : '0' }}">@error('remis')<span class="cart-field-error">{{ $message }}</span>@enderror</div>
                                    <div class="cart-field"><label for="customer-follow-up-at">Prochaine relance cliente <span class="text-danger">*</span></label><input type="datetime-local" class="form-control" id="customer-follow-up-at" name="follow_up_at" data-delay-days="{{ $defaultFollowUpDays }}" value="{{ old('follow_up_at', $defaultFollowUpAt) }}" required>@error('follow_up_at')<span class="cart-field-error">{{ $message }}</span>@enderror</div>
                                    <div class="cart-field full"><label for="avis">Commentaire (facultatif)</label><textarea name="avis" id="avis" placeholder="Informations utiles pour la préparation ou la livraison" class="form-control" rows="3">{{ old('avis') }}</textarea>@error('avis')<span class="cart-field-error">{{ $message }}</span>@enderror</div>
                                </div>
                                <small class="cart-help">La prochaine relance est proposée {{ $defaultFollowUpDays }} jours après la livraison. Tu peux la modifier.</small>
                            </div>
                        </div>
                    </section>
                </main>

                <aside class="cart-sidebar">
                    <section class="cart-panel cart-summary" aria-labelledby="cart-summary-title">
                        <div class="cart-panel-head"><div><h2 id="cart-summary-title">Résumé de la commande</h2><p>Montants avant confirmation.</p></div><span class="cart-step">03</span></div>
                        <div class="cart-panel-body">
                            @if($promotionDiscountAmount > 0)
                                <div class="cart-summary-promotion" role="status"><span class="cart-summary-promotion-copy"><span class="material-icons" aria-hidden="true">local_offer</span><span><strong>Promotion appliquée</strong><small>Économie incluse dans le sous-total</small></span></span><strong>− {{ number_format($promotionDiscountAmount, 0, ',', ' ') }} F</strong></div>
                            @endif
                            <div class="cart-summary-line"><span>{{ $promotionDiscountAmount > 0 ? 'Sous-total après promotion' : 'Sous-total des articles' }}</span><strong id="cart-subtotal-display" data-subtotal="{{ number_format($cartSubtotal, 2, '.', '') }}">{{ number_format($cartSubtotal, 0, ',', ' ') }} F</strong></div>
                            <div class="cart-summary-line"><span>Remise <span id="cart-discount-rate">({{ (int) old('remis', 0) }} %)</span></span><strong id="cart-discount-display">− {{ number_format($cartSubtotal * min(100, max(0, (int) old('remis', 0))) / 100, 0, ',', ' ') }} F</strong></div>
                            <div class="cart-summary-line"><span>Livraison</span><strong id="cart-delivery-display">{{ number_format((float) old('tax', 0), 0, ',', ' ') }} F</strong></div>
                            <div class="cart-summary-line total"><span>Total estimé</span><strong id="cart-total-display">{{ number_format($cartSubtotal * (1 - min(100, max(0, (int) old('remis', 0))) / 100) + (float) old('tax', 0), 0, ',', ' ') }} F</strong></div>
                            <div class="cart-paid-field"><label for="paid_amount">Déjà encaissé en espèces (F CFA)</label><input type="number" min="0" step="1" class="form-control" id="paid_amount" name="paid_amount" value="{{ old('paid_amount', 0) }}" data-has-old-value="{{ old('paid_amount') !== null ? '1' : '0' }}"><small>Indique l’avance déjà reçue. Le solde sera enregistré automatiquement en espèces à la validation finale de la commande.</small>@error('paid_amount')<span class="cart-field-error">{{ $message }}</span>@enderror</div>
                            <div class="cart-summary-line cart-balance-line"><span>Reste à encaisser</span><strong id="cart-balance-display">{{ number_format(max(0, $cartSubtotal * (1 - min(100, max(0, (int) old('remis', 0))) / 100) + (float) old('tax', 0) - (float) old('paid_amount', 0)), 0, ',', ' ') }} F</strong></div>
                            <div class="cart-summary-note">Le total inclut les frais de livraison et la remise saisie. Vérifie le numéro, l’adresse et la date avant validation.</div>
                            <button type="submit" class="cart-primary-btn" aria-busy="false" @disabled($cartItems->isEmpty())><span class="material-icons" aria-hidden="true">check_circle</span><span class="cart-submit-spinner" aria-hidden="true" hidden></span><span class="cart-submit-label">Valider la commande</span></button>
                        </div>
                    </section>
                </aside>
            </div>
        </form>
    </div>

    <script>
        (function () {
            var root = (document.currentScript && document.currentScript.closest('.product-cart-page'))
                || document.querySelector('.product-cart-page');
            if (!root) return;

            var deliveryDate = root.querySelector('#date_order');
            var followUpDate = root.querySelector('#customer-follow-up-at');
            var storageKey = 'tenacos-product-cart-pricing';
            var cartIsEmpty = {{ $cartItems->isEmpty() ? 'true' : 'false' }};
            var manuallyChanged = false;
            var updatingFromDeliveryDate = false;
            var delayDays = parseInt(followUpDate && followUpDate.getAttribute('data-delay-days'), 10) || 14;

            var deliveryMode = root.querySelector('#delivery-mode');
            var expeditionFields = Array.from(root.querySelectorAll('[data-expedition-field]'));
            var shippingCountry = root.querySelector('#shipping-country');
            var shippingCity = root.querySelector('#shipping-city');
            var shippingCityCustom = root.querySelector('#shipping-city-custom');
            var shippingCityStatus = root.querySelector('[data-shipping-city-status]');
            var shippingCitiesUrlTemplate = shippingCity ? (shippingCity.getAttribute('data-cities-url-template') || '') : '';
            var shippingCitiesRequest = 0;

            function updateExpeditionFields() {
                var isExpedition = deliveryMode && deliveryMode.value === 'expedition';
                expeditionFields.forEach(function (field) { field.hidden = !isExpedition; });
                expeditionFields.forEach(function (field) {
                    var input = field.querySelector('input, select');
                    if (input) input.required = isExpedition;
                });
            }

            function updateShippingCities(selectedCity, selectedCountryCode) {
                var currentRoot = document.querySelector('.product-cart-page');
                if (currentRoot) {
                    root = currentRoot;
                    shippingCountry = root.querySelector('#shipping-country');
                    shippingCity = root.querySelector('#shipping-city');
                    shippingCityCustom = root.querySelector('#shipping-city-custom');
                    shippingCityStatus = root.querySelector('[data-shipping-city-status]');
                    shippingCitiesUrlTemplate = shippingCity ? (shippingCity.getAttribute('data-cities-url-template') || '') : '';
                }
                if (!shippingCountry || !shippingCity) return;
                if (selectedCountryCode) shippingCountry.value = selectedCountryCode;
                var countryCode = (shippingCountry.value || '').toUpperCase();

                // Ne pas recharger inutilement si les villes de ce pays sont déjà chargées
                var currentlyLoadedCountry = shippingCity.getAttribute('data-loaded-country');
                if (countryCode && countryCode === currentlyLoadedCountry && shippingCity.options.length > 1) {
                    if (selectedCity) shippingCity.value = selectedCity;
                    return;
                }

                if (!countryCode) {
                    shippingCity.removeAttribute('data-loaded-country');
                    shippingCity.replaceChildren(new Option('Choisis d’abord un pays', ''));
                    shippingCity.disabled = true;
                    if (shippingCityStatus) shippingCityStatus.textContent = 'Choisis un pays puis sélectionne une ville ou saisis-la dans le champ ci-dessus.';
                    return;
                }

                var citiesUrl = shippingCitiesUrlTemplate
                    ? shippingCitiesUrlTemplate.replace('__COUNTRY__', encodeURIComponent(countryCode))
                    : '';
                if (!citiesUrl) return;

                shippingCity.setAttribute('data-cities-url', citiesUrl);
                shippingCity.disabled = true;
                shippingCity.replaceChildren(new Option('Chargement des villes…', ''));
                if (shippingCityStatus) shippingCityStatus.textContent = 'Chargement des villes du pays sélectionné…';
                if (shippingCityCustom && !selectedCity) shippingCityCustom.value = '';
                var requestId = ++shippingCitiesRequest;

                function applyCityOptions(cities) {
                    var currentRoot = document.querySelector('.product-cart-page');
                    if (currentRoot) {
                        shippingCity = currentRoot.querySelector('#shipping-city');
                        shippingCityCustom = currentRoot.querySelector('#shipping-city-custom');
                    }
                    if (!shippingCity) return;
                    shippingCity.setAttribute('data-loaded-country', countryCode);
                    var manuallyEnteredCity = shippingCityCustom ? shippingCityCustom.value.trim() : '';
                    shippingCity.replaceChildren(new Option(cities.length ? 'Choisir une ville' : 'Aucune ville proposée', ''));
                    cities.forEach(function (city) { shippingCity.add(new Option(city.text, city.id)); });
                    var cityToSelect = manuallyEnteredCity || selectedCity;
                    if (cityToSelect && !Array.from(shippingCity.options).some(function (option) { return option.value.toLocaleLowerCase() === cityToSelect.toLocaleLowerCase(); })) {
                        var customOption = new Option(cityToSelect, cityToSelect, true, true);
                        customOption.dataset.customCity = '1';
                        shippingCity.add(customOption);
                    }
                    if (cityToSelect) {
                        var matchedOption = Array.from(shippingCity.options).find(function (option) { return option.value.toLocaleLowerCase() === cityToSelect.toLocaleLowerCase(); });
                        if (matchedOption) shippingCity.value = matchedOption.value;
                    }
                    shippingCity.disabled = false;
                    if (shippingCityStatus) shippingCityStatus.textContent = cities.length
                        ? 'Choisis une suggestion ou saisis une autre ville dans le champ ci-dessus.'
                        : 'Aucune suggestion disponible pour ce pays : saisis la ville dans le champ ci-dessus.';
                }
                fetch(citiesUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                    .then(function (response) {
                        if (!response.ok) throw new Error('Chargement des villes impossible');
                        return response.json();
                    })
                    .then(function (data) {
                        if (requestId !== shippingCitiesRequest || countryCode !== (shippingCountry.value || '').toUpperCase()) return;
                        var cities = data.results || [];
                        applyCityOptions(cities);
                    })
                    .catch(function () {
                        if (requestId !== shippingCitiesRequest) return;
                        applyCityOptions([]);
                    });
            }

            window.refreshProductCartShippingCities = function (countrySelect) {
                var countryCode = countrySelect && countrySelect.value ? String(countrySelect.value).toUpperCase() : '';
                updateShippingCities('', countryCode);
            };

            if (deliveryMode) {
                deliveryMode.addEventListener('change', updateExpeditionFields);
                updateExpeditionFields();
            }
            if (shippingCountry) {
                shippingCountry.addEventListener('change', function () {
                    updateShippingCities('', this.value);
                });
                shippingCountry.addEventListener('cart-shipping-country-changed', function () {
                    updateShippingCities('', this.value);
                });
                if (window.jQuery) {
                    window.jQuery(shippingCountry).on('select2:select select2:clear', function () {
                        updateShippingCities('', this.value);
                    });
                }
            }
            if (shippingCountry && shippingCity) {
                var initialCountry = (shippingCountry.value || '').toUpperCase();
                var initialCity = shippingCity.getAttribute('data-selected-city') || '';
                if (initialCountry) {
                    updateShippingCities(initialCity, initialCountry);
                }
            }
            if (shippingCity && shippingCityCustom) {
                shippingCity.addEventListener('change', function () {
                    if (!shippingCity.selectedOptions[0]?.dataset.customCity) shippingCityCustom.value = '';
                });
                shippingCityCustom.addEventListener('input', function () {
                    var cityName = shippingCityCustom.value.trim();
                    if (!cityName) {
                        var selected = shippingCity.selectedOptions[0];
                        if (selected && selected.dataset.customCity) {
                            selected.remove();
                            shippingCity.value = '';
                        }
                        return;
                    }
                    var option = Array.from(shippingCity.options).find(function (item) { return item.value.toLocaleLowerCase() === cityName.toLocaleLowerCase(); });
                    if (!option) {
                        option = new Option(cityName, cityName);
                        option.dataset.customCity = '1';
                        shippingCity.add(option);
                    }
                    shippingCity.value = option.value;
                });
            }

            if (followUpDate && deliveryDate) {
                followUpDate.addEventListener('input', function () { if (!updatingFromDeliveryDate) manuallyChanged = true; });
                deliveryDate.addEventListener('change', function () {
                    if (manuallyChanged || !deliveryDate.value) return;
                    var parts = deliveryDate.value.split('-').map(Number);
                    var nextDate = new Date(parts[0], parts[1] - 1, parts[2] + delayDays);
                    followUpDate.value = nextDate.getFullYear() + '-' + String(nextDate.getMonth() + 1).padStart(2, '0') + '-' + String(nextDate.getDate()).padStart(2, '0') + 'T09:00';
                    updatingFromDeliveryDate = true;
                    followUpDate.dispatchEvent(new Event('input', { bubbles: true }));
                    updatingFromDeliveryDate = false;
                });
            }

            function currentPricingInputs() {
                return {
                    discount: root.querySelector('#remise'),
                    delivery: root.querySelector('#tax'),
                    paid: root.querySelector('#paid_amount')
                };
            }

            function restorePricing(preserveOldValues) {
                var inputs = currentPricingInputs();
                var savedPricing = null;
                try { savedPricing = JSON.parse(sessionStorage.getItem(storageKey) || 'null'); } catch (error) {}
                if (!savedPricing) return;

                if (inputs.delivery && (!preserveOldValues || inputs.delivery.getAttribute('data-has-old-value') !== '1')) {
                    inputs.delivery.value = savedPricing.tax ?? inputs.delivery.value;
                }
                if (inputs.discount && (!preserveOldValues || inputs.discount.getAttribute('data-has-old-value') !== '1')) {
                    inputs.discount.value = savedPricing.remis ?? inputs.discount.value;
                }
                if (inputs.paid && (!preserveOldValues || inputs.paid.getAttribute('data-has-old-value') !== '1')) {
                    inputs.paid.value = savedPricing.paid ?? inputs.paid.value;
                }
            }

            function updateSummary() {
                var inputs = currentPricingInputs();
                var subtotalElement = root.querySelector('#cart-subtotal-display');
                var subtotal = Math.max(0, parseFloat(subtotalElement && subtotalElement.getAttribute('data-subtotal')) || 0);
                var discountRate = Math.min(100, Math.max(0, parseFloat(inputs.discount && inputs.discount.value) || 0));
                var delivery = Math.max(0, parseFloat(inputs.delivery && inputs.delivery.value) || 0);
                var paid = Math.max(0, parseFloat(inputs.paid && inputs.paid.value) || 0);
                var discount = subtotal * discountRate / 100;
                var total = Math.max(0, Math.round(subtotal - discount + delivery));
                var formatter = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 });
                root.querySelector('#cart-discount-rate').textContent = '(' + formatter.format(discountRate) + ' %)';
                root.querySelector('#cart-discount-display').textContent = '− ' + formatter.format(discount) + ' F';
                root.querySelector('#cart-delivery-display').textContent = formatter.format(delivery) + ' F';
                root.querySelector('#cart-total-display').textContent = formatter.format(total) + ' F';
                root.querySelector('#cart-balance-display').textContent = formatter.format(Math.max(0, total - paid)) + ' F';
                if (inputs.paid) inputs.paid.max = String(total);
                if (!cartIsEmpty && inputs.delivery && inputs.discount) {
                    try { sessionStorage.setItem(storageKey, JSON.stringify({ tax: inputs.delivery.value, remis: inputs.discount.value, paid: inputs.paid ? inputs.paid.value : '0' })); } catch (error) {}
                }
            }
            if (cartIsEmpty) {
                try { sessionStorage.removeItem(storageKey); } catch (error) {}
            } else {
                restorePricing(true);
            }
            root.addEventListener('input', function (event) {
                if (event.target.matches('#remise, #tax, #paid_amount')) updateSummary();
            });
            updateSummary();
            window.addEventListener('cart-count-updated', function () {
                window.setTimeout(function () {
                    restorePricing(false);
                    updateSummary();
                }, 0);
            });
            var orderForm = root.querySelector('#product-cart-order-form');
            if (orderForm) {
                var submitButton = orderForm.querySelector('.cart-primary-btn');
                var submitSpinner = submitButton && submitButton.querySelector('.cart-submit-spinner');
                var submitLabel = submitButton && submitButton.querySelector('.cart-submit-label');
                var submitInProgress = false;
                orderForm.addEventListener('submit', function (event) {
                    if (submitInProgress) {
                        event.preventDefault();
                        return;
                    }
                    submitInProgress = true;
                    if (submitButton) {
                        submitButton.disabled = true;
                        submitButton.setAttribute('aria-busy', 'true');
                    }
                    if (submitSpinner) submitSpinner.hidden = false;
                    if (submitLabel) submitLabel.textContent = 'Validation en cours…';
                    try { sessionStorage.removeItem(storageKey); } catch (error) {}
                });
            }

            function toggleNewCustomerFields(selectionOverride) {
                var customerSelect = root.querySelector('#order-costumer-id');
                var selection = selectionOverride !== undefined && selectionOverride !== null
                    ? String(selectionOverride)
                    : (customerSelect ? customerSelect.value : '');
                var isAnonymous = selection === 'anonymous';
                root.querySelectorAll('.new-customer-field').forEach(function (field) {
                    field.hidden = !isAnonymous;
                });
                var anonymousHelp = root.querySelector('.anonymous-customer-help');
                if (anonymousHelp) anonymousHelp.hidden = !isAnonymous;
                root.querySelectorAll('.cart-customer-mode').forEach(function (button) {
                    var selected = button.getAttribute('data-customer-mode') === selection;
                    button.classList.toggle('is-selected', selected);
                    button.setAttribute('aria-pressed', selected ? 'true' : 'false');
                });
            }
            function bindCustomerEvents() {
                var anonymizeDialog = root.querySelector('#cartAnonymizeDialog');
                var openAnonymizeDialog = root.querySelector('[data-open-anonymize-dialog]');
                if (anonymizeDialog && openAnonymizeDialog) {
                    openAnonymizeDialog.addEventListener('click', function () { anonymizeDialog.showModal(); });
                    var progressPanel = anonymizeDialog.querySelector('[data-anonymize-progress]');
                    var progressBar = anonymizeDialog.querySelector('[data-anonymize-progress-bar]');
                    var progressText = anonymizeDialog.querySelector('[data-anonymize-progress-text]');
                    var startButton = anonymizeDialog.querySelector('[data-start-anonymization]');
                    var closeButtons = anonymizeDialog.querySelectorAll('[data-close-anonymize-dialog]');
                    var footerCloseButtons = anonymizeDialog.querySelectorAll('.cart-anonymize-dialog-actions [data-close-anonymize-dialog]');
                    var isProcessingAnonymization = false;
                    closeButtons.forEach(function (button) {
                        button.addEventListener('click', function () {
                            if (!isProcessingAnonymization) anonymizeDialog.close();
                        });
                    });
                    anonymizeDialog.addEventListener('close', function () {
                        isProcessingAnonymization = false;
                        progressPanel.hidden = true;
                        progressPanel.classList.remove('cart-anonymize-progress-error');
                        progressBar.max = 100;
                        progressBar.value = 0;
                        progressBar.hidden = false;
                        progressText.textContent = 'Préparation de la synchronisation…';
                        startButton.hidden = false;
                        startButton.disabled = false;
                        startButton.textContent = 'Confirmer l’anonymisation';
                        closeButtons.forEach(function (button) { button.disabled = false; });
                        footerCloseButtons.forEach(function (button) { button.textContent = 'Annuler'; });
                    });
                    anonymizeDialog.addEventListener('cancel', function (event) {
                        if (isProcessingAnonymization) event.preventDefault();
                    });
                    anonymizeDialog.addEventListener('click', function (event) {
                        if (event.target === anonymizeDialog && !isProcessingAnonymization) anonymizeDialog.close();
                    });
                    startButton.addEventListener('click', async function () {
                        isProcessingAnonymization = true;
                        startButton.disabled = true;
                        closeButtons.forEach(function (button) { button.disabled = true; });
                        progressPanel.hidden = false;
                        progressPanel.classList.remove('cart-anonymize-progress-error');
                        progressText.textContent = 'Préparation de la synchronisation…';
                        progressBar.max = 100;
                        progressBar.value = 0;

                        var csrfToken = orderForm && orderForm.querySelector('input[name="_token"]')
                            ? orderForm.querySelector('input[name="_token"]').value
                            : '';
                        var endpoint = '{{ route('costumer.anonymize-all') }}';
                        var customerSelect = root.querySelector('#order-costumer-id');
                        var selectedCustomerId = customerSelect && /^\d+$/.test(customerSelect.value)
                            ? Number(customerSelect.value)
                            : null;
                        var postAction = async function (payload) {
                            var response = await fetch(endpoint, {
                                method: 'POST',
                                credentials: 'same-origin',
                                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                                body: JSON.stringify(payload)
                            });
                            var result = await response.json();
                            if (!response.ok) throw new Error(result.message || 'La synchronisation a échoué. Réessaie.');
                            return result;
                        };

                        try {
                            var state = await postAction({ action: 'start' });
                            var total = Number(state.total || 0);
                            var cursor = 0;
                            var processed = 0;
                            progressBar.max = Math.max(total, 1);
                            progressBar.value = 0;
                            if (total === 0) {
                                progressBar.hidden = true;
                                progressText.textContent = state.message || 'Tous les clients sont déjà anonymes.';
                            } else {
                                while (!state.done) {
                                    state = await postAction({
                                        action: 'batch', max_id: state.max_id, cursor: cursor,
                                        total: total, selected_customer_id: selectedCustomerId
                                    });
                                    cursor = Number(state.cursor || cursor);
                                    processed = Number(state.processed || 0);
                                    progressBar.value = Math.min(processed, total);
                                    progressText.textContent = 'Synchronisation des clients : ' + processed + ' / ' + total + ' (' + Math.round(processed * 100 / total) + '%)';
                                    if (!state.done && Number(state.remaining || 0) > 0 && cursor === 0) {
                                        throw new Error('La synchronisation est bloquée. Tu peux réessayer sans perdre les fiches déjà traitées.');
                                    }
                                    if (!state.done && Number(state.remaining || 0) > 0 && processed === total) {
                                        total = processed + Number(state.remaining);
                                        progressBar.max = total;
                                    }
                                }
                                progressText.textContent = processed + ' / ' + total + ' client(s) anonymisé(s). Synchronisation terminée.';
                                progressBar.value = progressBar.max;
                                if (state.selected_customer && customerSelect) {
                                    var selectedOption = Array.from(customerSelect.options).find(function (option) {
                                        return option.value === String(state.selected_customer.id);
                                    });
                                    if (selectedOption) {
                                        selectedOption.textContent = state.selected_customer.name + ' | ' + (state.selected_customer.phone || '');
                                        if (window.jQuery) window.jQuery(customerSelect).trigger('change.select2');
                                    }
                                }
                            }
                            isProcessingAnonymization = false;
                            closeButtons.forEach(function (button) { button.disabled = false; });
                            footerCloseButtons.forEach(function (button) { button.textContent = 'Fermer'; });
                            startButton.hidden = true;
                        } catch (error) {
                            progressPanel.classList.add('cart-anonymize-progress-error');
                            progressText.textContent = error.message || 'La synchronisation a échoué. Réessaie.';
                            startButton.disabled = false;
                            startButton.textContent = 'Réessayer';
                            closeButtons.forEach(function (button) { button.disabled = false; });
                            isProcessingAnonymization = false;
                        }
                    });
                }
                if (window.jQuery) {
                    var $root = window.jQuery(root);
                    $root.off('.cartCustomerMode');
                    $root.on('change.cartCustomerMode select2:clear.cartCustomerMode', '#order-costumer-id', function () {
                        toggleNewCustomerFields();
                    });
                    $root.on('select2:select.cartCustomerMode', '#order-costumer-id', function (event) {
                        var selectedId = event.params && event.params.data ? event.params.data.id : this.value;
                        if (selectedId !== undefined && selectedId !== null) {
                            window.jQuery(this).val(String(selectedId));
                        }
                        toggleNewCustomerFields(selectedId);
                    });
                    $root.on('click.cartCustomerMode', '.cart-customer-mode', function () {
                        var customerSelect = root.querySelector('#order-costumer-id');
                        if (!customerSelect) return;
                        window.jQuery(customerSelect).val(this.getAttribute('data-customer-mode')).trigger('change');
                        toggleNewCustomerFields();
                    });
                } else {
                    root.addEventListener('change', function (event) {
                        if (event.target.matches('#order-costumer-id')) toggleNewCustomerFields();
                    });
                    root.addEventListener('click', function (event) {
                        var button = event.target.closest('.cart-customer-mode');
                        var customerSelect = root.querySelector('#order-costumer-id');
                        if (!button || !customerSelect) return;
                        customerSelect.value = button.getAttribute('data-customer-mode');
                        customerSelect.dispatchEvent(new Event('change', { bubbles: true }));
                    });
                }
                toggleNewCustomerFields();
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', bindCustomerEvents, { once: true });
            } else {
                bindCustomerEvents();
            }
        })();
    </script>
    @endif
</div>
