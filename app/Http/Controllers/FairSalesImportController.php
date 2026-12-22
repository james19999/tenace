<?php

namespace App\Http\Controllers;

use App\Models\Costumer;
use App\Models\Orders\Order;
use App\Models\Orders\OrderItem;
use App\Models\Product;
use App\Models\StockLocation;
use App\Models\User;
use App\Services\DailyShopPerformanceBonusService;
use App\Services\ShopSalesLocationResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FairSalesImportController extends Controller
{
    private const TEMP_DIR = 'fair-sales-imports';
    private const UNKNOWN_PHONE = '99963636';

    public function index(Request $request): View
    {
        $user = $request->user();
        $this->authorizeUser($user);

        $shops = $this->shopsFor($user);
        $imports = DB::table('fair_sales_imports as i')
            ->join('stock_locations as s', 's.id', '=', 'i.shop_location_id')
            ->leftJoin('users as u', 'u.id', '=', 'i.validated_by')
            ->when(! $user->isAdmin(), fn ($query) => $query->whereIn('i.shop_location_id', $shops->pluck('id')))
            ->orderByDesc('i.sale_date')->orderByDesc('i.id')
            ->limit(100)
            ->get(['i.*', 's.name as shop_name', 'u.name as validator_name']);
        $allowedShopIds = $shops->pluck('id')->map(fn ($id) => (int) $id)->all();
        $drafts = collect(Storage::disk('local')->files(self::TEMP_DIR))
            ->filter(fn (string $file): bool => str_ends_with($file, '.json'))
            ->map(function (string $file) use ($allowedShopIds, $shops): ?array {
                try {
                    $draft = json_decode((string) Storage::disk('local')->get($file), true, 512, JSON_THROW_ON_ERROR);
                } catch (\Throwable $exception) {
                    return null;
                }
                $shopId = (int) ($draft['shop_location_id'] ?? 0);
                if (empty($draft['mappings_saved_at']) || ! in_array($shopId, $allowedShopIds, true)) {
                    return null;
                }

                $rows = collect($draft['rows'] ?? []);
                return [
                    'token' => pathinfo($file, PATHINFO_FILENAME),
                    'file_name' => $draft['file_name'] ?? basename($file),
                    'shop_name' => $shops->firstWhere('id', $shopId)?->name ?? 'Boutique',
                    'sale_date' => $draft['sale_date'] ?? null,
                    'line_count' => $rows->count(),
                    'transaction_count' => $rows->pluck('transaction_ref')->unique()->count(),
                    'saved_by' => $draft['mappings_saved_by_name'] ?? '—',
                    'saved_at' => $draft['mappings_saved_at'],
                ];
            })
            ->filter()
            ->sortByDesc('saved_at')
            ->values();

        return view('fair-sales-imports.index', [
            'shops' => $shops,
            'imports' => $imports,
            'drafts' => $drafts,
            'defaultShopId' => $user->isAdmin() ? $shops->first()?->id : $shops->first()?->id,
        ]);
    }

    public function template(): StreamedResponse
    {
        $this->authorizeUser(request()->user());
        $headers = ['transaction_ref', 'customer_phone', 'customer_name', 'product_id', 'product_name', 'quantity', 'unit_price', 'line_total', 'payment_method'];

        return response()->streamDownload(function () use ($headers): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, $headers, ';');
            fclose($stream);
        }, 'modele-ventes-foire.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $this->authorizeUser($user);
        $data = $request->validate([
            'file' => ['required', 'file', 'max:10240', function (string $attribute, $value, $fail): void {
                if (! $value instanceof \Illuminate\Http\UploadedFile || strtolower($value->getClientOriginalExtension()) !== 'csv') {
                    $fail('Envoie le modèle rempli au format CSV (.csv).');
                }
            }],
            'sale_date' => ['required', 'date_format:Y-m-d'],
            'shop_location_id' => ['required', 'integer', 'exists:stock_locations,id'],
        ]);

        $shop = StockLocation::query()->whereKey($data['shop_location_id'])->where('type', 'shop')->where('is_active', true)->first();
        abort_unless($shop, 422, 'Choisis une boutique active.');
        $allowedShops = $this->shopsFor($user);
        abort_unless($allowedShops->contains('id', (int) $shop->id), 403);

        $parsed = $this->parseCsv($data['file']->getRealPath());
        $token = (string) Str::uuid();
        $fileHash = hash_file('sha256', $data['file']->getRealPath());
        $payload = [
            'user_id' => (int) $user->id,
            'file_name' => Str::limit($data['file']->getClientOriginalName(), 180, ''),
            'file_hash' => $fileHash,
            'shop_location_id' => (int) $shop->id,
            'sale_date' => $data['sale_date'],
            'rows' => $parsed,
        ];
        Storage::disk('local')->put(self::TEMP_DIR.'/'.$token.'.json', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $this->renderPreview($payload, $token);
    }

    public function saveMappings(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeUser($user);
        $data = $request->validate([
            'token' => ['required', 'uuid'],
            'lines' => ['required', 'array', 'min:1', 'max:2000'],
            'lines.*.product_id' => ['required', 'integer', 'exists:products,id'],
        ]);

        $path = self::TEMP_DIR.'/'.$data['token'].'.json';
        $payload = Storage::disk('local')->exists($path)
            ? json_decode((string) Storage::disk('local')->get($path), true)
            : null;
        if (! $payload || ! isset($payload['rows'])) {
            return redirect()->route('fair-sales-imports.index')->withErrors(['file' => 'Cet aperçu a expiré. Envoie à nouveau le fichier.']);
        }
        abort_unless($this->shopsFor($user)->contains('id', (int) $payload['shop_location_id']), 403);
        abort_unless(count($data['lines']) === count($payload['rows']), 422, 'Le contenu de l’aperçu a changé. Recharge le fichier.');

        foreach (array_values($payload['rows']) as $index => $row) {
            $product = Product::query()->findOrFail((int) $data['lines'][$index]['product_id']);
            $payload['rows'][$index]['product_id'] = (int) $product->id;
            $payload['rows'][$index]['product_name'] = $product->name;
        }
        $payload['mappings_saved_at'] = now()->toDateTimeString();
        $payload['mappings_saved_by'] = (int) $user->id;
        $payload['mappings_saved_by_name'] = $user->name;

        Storage::disk('local')->put($path, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return redirect()->route('fair-sales-imports.saved-preview', ['token' => $data['token']])
            ->with('success', 'Correspondances enregistrées. Aucune commande ni vente n’a été validée.');
    }

    public function savedPreview(Request $request, string $token): View|RedirectResponse
    {
        $user = $request->user();
        $this->authorizeUser($user);
        abort_unless(Str::isUuid($token), 404);

        $path = self::TEMP_DIR.'/'.$token.'.json';
        $payload = Storage::disk('local')->exists($path)
            ? json_decode((string) Storage::disk('local')->get($path), true)
            : null;
        if (! $payload || ! isset($payload['rows'])) {
            return redirect()->route('fair-sales-imports.index')->withErrors(['file' => 'Cet aperçu a expiré. Envoie à nouveau le fichier.']);
        }
        abort_unless($this->shopsFor($user)->contains('id', (int) $payload['shop_location_id']), 403);

        return $this->renderPreview($payload, $token);
    }

    private function renderPreview(array $payload, string $token): View
    {
        $parsed = $payload['rows'];
        $shop = StockLocation::query()->findOrFail((int) $payload['shop_location_id']);

        $productIds = collect($parsed)->pluck('product_id')->filter()->unique();
        $products = Product::query()->whereIn('id', $productIds)->get(['id', 'name', 'price'])->keyBy('id');
        $previewRows = collect($parsed)->map(function (array $row) use ($products): array {
            $product = $products->get((int) $row['product_id']);
            $row['product_name'] = $product?->name ?? ($row['product_name'] ?: 'Produit introuvable');
            $row['catalog_price'] = (int) ($product?->price ?? 0);
            $row['price_matches'] = $product && $row['unit_price'] === (int) $product->price;
            $row['line_matches'] = $row['line_total'] === ($row['quantity'] * $row['unit_price']);
            return $row;
        });

        $existingRefs = DB::table('fair_sales_import_lines')->whereIn('source_reference', $previewRows->pluck('transaction_ref')->unique())->pluck('source_reference')->flip();
        $duplicateRefs = $previewRows->pluck('transaction_ref')->unique()->filter(fn ($ref) => $existingRefs->has($ref))->values();
        $invalidRows = $previewRows->filter(fn (array $row): bool => ! $products->has((int) $row['product_id']));
        $recognizedRows = $previewRows->reject(fn (array $row): bool => ! $products->has((int) $row['product_id']));
        $summary = [
            'transactions' => $previewRows->pluck('transaction_ref')->unique()->count(),
            'lines' => $previewRows->count(),
            'total' => (int) $previewRows->sum('line_total'),
            'price_mismatches' => $previewRows->where('price_matches', false)->count(),
            'line_mismatches' => $previewRows->where('line_matches', false)->count(),
            'duplicate_refs' => $duplicateRefs,
            'invalid_rows' => $invalidRows->count(),
        ];

        return view('fair-sales-imports.preview', [
            'token' => $token,
            'payload' => $payload,
            'rowGroups' => [
                ['label' => 'Produits à identifier', 'rows' => $invalidRows, 'unmatched' => true],
                ['label' => 'Produits reconnus', 'rows' => $recognizedRows, 'unmatched' => false],
            ],
            'products' => Product::query()->orderBy('name')->get(['id', 'name', 'price']),
            'summary' => $summary,
            'shop' => $shop,
        ]);
    }

    public function confirm(Request $request, DailyShopPerformanceBonusService $bonuses): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeUser($user);
        $data = $request->validate([
            'token' => ['required', 'uuid'],
            'lines' => ['required', 'array', 'min:1', 'max:2000'],
            'lines.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'lines.*.unit_price' => ['required', 'integer', 'min:0', 'max:999999999'],
            'lines.*.line_total' => ['required', 'integer', 'min:0', 'max:999999999'],
        ]);
        $path = self::TEMP_DIR.'/'.$data['token'].'.json';
        $payload = Storage::disk('local')->exists($path) ? json_decode((string) Storage::disk('local')->get($path), true) : null;
        if (! $payload || ! isset($payload['rows'])) {
            return redirect()->route('fair-sales-imports.index')->withErrors(['file' => 'Cet aperçu a expiré. Envoie à nouveau le fichier.']);
        }
        abort_unless($this->shopsFor($user)->contains('id', (int) $payload['shop_location_id']), 403);
        abort_unless(count($data['lines']) === count($payload['rows']), 422, 'Le contenu de l’aperçu a changé. Recharge le fichier.');
        if (DB::table('fair_sales_imports')->where('file_hash', $payload['file_hash'])->exists()) {
            return redirect()->route('fair-sales-imports.index')->withErrors(['file' => 'Cette fiche a déjà été importée.']);
        }

        $rows = [];
        foreach (array_values($payload['rows']) as $index => $original) {
            $override = $data['lines'][$index] ?? null;
            if (! is_array($override)) abort(422, 'Une ligne de l’aperçu est manquante.');
            $product = Product::query()->findOrFail((int) $override['product_id']);
            $rows[] = [
                ...$original,
                'product_id' => (int) $product->id,
                'product_name' => $product->name,
                'catalog_price' => (int) $product->price,
                'quantity' => (int) $override['quantity'],
                'unit_price' => (int) $override['unit_price'],
                'line_total' => (int) $override['line_total'],
            ];
        }

        $rows = collect($rows)->groupBy('transaction_ref')->flatMap(function ($transactionRows) {
            return $transactionRows->groupBy('product_id')->map(function ($sameProductRows) {
                $first = $sameProductRows->first();
                $quantity = (int) $sameProductRows->sum('quantity');
                $lineTotal = (int) $sameProductRows->sum('line_total');
                return [
                    ...$first,
                    'quantity' => $quantity,
                    'unit_price' => $quantity > 0 ? (int) round($lineTotal / $quantity) : (int) $first['unit_price'],
                    'line_total' => $lineTotal,
                ];
            });
        })->values()->all();

        $references = collect($rows)->pluck('transaction_ref')->unique();
        $conflicts = DB::table('fair_sales_import_lines')->whereIn('source_reference', $references)->pluck('source_reference');
        if ($conflicts->isNotEmpty()) {
            return redirect()->route('fair-sales-imports.index')->withErrors(['file' => 'Certaines références de vente ont déjà été validées : '.$conflicts->unique()->implode(', ').'. Corrige les références ou retire les doublons avant de renvoyer le fichier.']);
        }

        $importId = DB::transaction(function () use ($user, $payload, $rows): int {
            $now = now();
            $importId = DB::table('fair_sales_imports')->insertGetId([
                'reference' => 'FOIRE-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
                'file_name' => $payload['file_name'],
                'file_hash' => $payload['file_hash'],
                'shop_location_id' => $payload['shop_location_id'],
                'sale_date' => $payload['sale_date'],
                'transaction_count' => collect($rows)->pluck('transaction_ref')->unique()->count(),
                'line_count' => count($rows),
                'sales_total' => (int) collect($rows)->sum('line_total'),
                'imported_by' => $user->id,
                'validated_at' => $now,
                'validated_by' => $user->id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach (collect($rows)->groupBy('transaction_ref') as $sourceRef => $transactionRows) {
                $first = $transactionRows->first();
                $phone = preg_replace('/\s+/u', '', trim((string) ($first['customer_phone'] ?: self::UNKNOWN_PHONE)));
                $unknownPhone = $phone === self::UNKNOWN_PHONE;
                $customer = $unknownPhone ? null : Costumer::query()->whereRaw("REPLACE(phone, ' ', '') = ?", [$phone])->first();
                if (! $customer) {
                    $customer = Costumer::query()->create([
                        'name' => trim((string) $first['customer_name']) ?: ('Client foire '.$sourceRef),
                        'phone' => $phone,
                        'email' => null,
                        'adresse' => 'Vente à la foire',
                        'user_id' => $user->id,
                    ]);
                }

                $total = (int) $transactionRows->sum('line_total');
                $code = 'FOIRE-'.Str::upper(Str::random(8));
                while (Order::query()->where('code', $code)->exists()) $code = 'FOIRE-'.Str::upper(Str::random(8));
                $saleAt = \Illuminate\Support\Carbon::parse($payload['sale_date'])->setTime(12, 0);
                $order = Order::query()->create([
                    'costumer_id' => $customer->id,
                    'subtotal' => $total,
                    'tax' => 0,
                    'remis' => 0,
                    'total' => $total,
                    'montant' => $total,
                    'paid_amount' => $total,
                    'status' => 'delivered',
                    'status_order' => true,
                    'brouillon' => 1,
                    'type' => 'PU',
                    'is_wholesale' => false,
                    'code' => $code,
                    'time' => '12:00',
                    'date_order' => $payload['sale_date'],
                    'delivered_at' => $saleAt,
                    'order_by' => $user->id,
                    'created_user' => $user->id,
                    'motif' => 'Vente historique à la foire · '.$sourceRef,
                ]);

                foreach ($transactionRows as $row) {
                    OrderItem::query()->create([
                        'order_id' => $order->id,
                        'product_id' => $row['product_id'],
                        'quantity' => $row['quantity'],
                        'price' => $row['quantity'] > 0 ? $row['line_total'] / $row['quantity'] : $row['unit_price'],
                        'high_price' => 0,
                    ]);
                    DB::table('fair_sales_import_lines')->insert([
                        'import_id' => $importId,
                        'source_reference' => $sourceRef,
                        'order_id' => $order->id,
                        'product_id' => $row['product_id'],
                        'quantity' => $row['quantity'],
                        'catalog_unit_price' => $row['catalog_price'],
                        'recorded_unit_price' => $row['unit_price'],
                        'line_total' => $row['line_total'],
                        'payment_method' => $row['payment_method'] ?: 'cash',
                        'source_row' => $row['source_row'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                $order->payments()->create([
                    'stage' => 'at_order',
                    'method' => $this->normalisePaymentMethod((string) ($first['payment_method'] ?? 'cash')),
                    'amount' => $total,
                    'status' => 'collected',
                    'collected_by' => $user->id,
                    'collected_at' => $saleAt,
                    'confirmed_by' => $user->id,
                    'confirmed_at' => $saleAt,
                    'notes' => 'Vente historique importée depuis une fiche de foire · '.$sourceRef,
                ]);
            }

            return $importId;
        });

        Storage::disk('local')->delete($path);
        $shop = StockLocation::query()->findOrFail((int) $payload['shop_location_id']);
        $bonuses->refreshShopDay($shop, $payload['sale_date']);

        return redirect()->route('fair-sales-imports.index')->with('success', 'Import validé : '.count($rows).' ligne(s), '.collect($rows)->pluck('transaction_ref')->unique()->count().' commande(s), '.number_format((int) collect($rows)->sum('line_total'), 0, ',', ' ').' F ajoutés au chiffre d’affaires livré du '.$shop->name.'. Aucun mouvement de stock n’a été créé.');
    }

    private function parseCsv(string $path): array
    {
        $stream = fopen($path, 'r');
        if (! $stream) abort(422, 'Le fichier CSV ne peut pas être lu.');
        $headers = fgetcsv($stream, 0, ';');
        if (! is_array($headers)) abort(422, 'La fiche CSV est vide.');
        $headers = array_map(fn ($value) => trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $value)), $headers);
        $required = ['transaction_ref', 'customer_phone', 'customer_name', 'product_id', 'product_name', 'quantity', 'unit_price', 'line_total', 'payment_method'];
        if (array_diff($required, $headers)) abort(422, 'La fiche doit utiliser le modèle fourni avec les colonnes attendues.');
        $rows = [];
        $line = 1;
        while (($values = fgetcsv($stream, 0, ';')) !== false) {
            $line++;
            if (count($values) === 1 && trim((string) $values[0]) === '') continue;
            $row = array_combine($headers, array_pad($values, count($headers), ''));
            $ref = trim((string) $row['transaction_ref']);
            $quantity = $this->positiveInteger($row['quantity'] ?? null);
            $unitPrice = $this->nonNegativeInteger($row['unit_price'] ?? null);
            $lineTotal = $this->nonNegativeInteger($row['line_total'] ?? null);
            if ($quantity === null || $unitPrice === null || $lineTotal === null) abort(422, 'La ligne '.$line.' doit avoir une quantité et des montants entiers valides.');
            // The handwritten register number is not required. Give each unnumbered
            // source row its own reference so it can never be merged with another sale.
            if ($ref === '') $ref = 'AUTO-'.Str::upper((string) Str::uuid());
            $rows[] = [
                'transaction_ref' => Str::limit($ref, 100, ''),
                'customer_phone' => trim((string) $row['customer_phone']) ?: self::UNKNOWN_PHONE,
                'customer_name' => Str::limit(trim((string) $row['customer_name']), 150, ''),
                'product_id' => (int) $row['product_id'],
                'product_name' => Str::limit(trim((string) $row['product_name']), 180, ''),
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
                'payment_method' => Str::limit(trim((string) $row['payment_method']) ?: 'cash', 40, ''),
                'source_row' => $line,
            ];
        }
        fclose($stream);
        if ($rows === []) abort(422, 'Aucune vente exploitable dans la fiche.');
        return $rows;
    }

    private function positiveInteger(mixed $value): ?int
    {
        $value = preg_replace('/[\s,]/u', '', (string) $value);
        return ctype_digit($value) && (int) $value > 0 ? (int) $value : null;
    }

    private function nonNegativeInteger(mixed $value): ?int
    {
        $value = preg_replace('/[\s,]/u', '', (string) $value);
        return ctype_digit($value) ? (int) $value : null;
    }

    private function normalisePaymentMethod(string $value): string
    {
        $method = Str::lower(Str::ascii(trim($value)));
        if (str_contains($method, 'flooz') || str_contains($method, 'tmoney') || str_contains($method, 'mobile')) {
            return 'mobile_money';
        }
        if (str_contains($method, 'cheque') || str_contains($method, 'virement')) {
            return 'manual';
        }
        return 'cash';
    }

    private function shopsFor(?User $user)
    {
        if (! $user) abort(403);
        if ($user->isAdmin()) {
            return StockLocation::query()->where('type', 'shop')->where('is_active', true)
                ->whereRaw('LOWER(name) NOT LIKE ?', ['%grossiste%'])->whereRaw('LOWER(code) NOT LIKE ?', ['%grossiste%'])->orderBy('name')->get();
        }
        $shop = app(ShopSalesLocationResolver::class)->forUser($user, false);
        return $shop ? collect([$shop]) : collect();
    }

    private function authorizeUser(?User $user): void
    {
        abort_unless($user && in_array($user->user_type, [User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_SECRETARY], true), 403);
    }
}
