<?php

namespace App\Http\Controllers\Livreurs;

use Carbon\Carbon;

use App\Models\User;
use App\Models\StockLocation;
use App\Models\Product;
use App\Traits\MyTrait;
use App\Traits\NewTrait;
use App\Models\Orders\Order;
use App\Models\Orders\OrderDeliveryPhoto;
use App\Models\OrderCourierHandoff;
use App\Models\CourierDocument;
use App\Models\OrderPayment;
use App\Models\CourierOrderCancellationRequest;
use App\Models\CustomerServiceCase;
use App\Models\CustomerServiceCaseArchiveAccessRequest;
use App\Notifications\CustomerServiceCaseNotification;
use App\Notifications\CourierCancellationRequestNotification;
use App\Notifications\CourierCancellationDecisionNotification;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\PourcentageCommission;
use App\Services\StockDeliveryService;
use App\Services\CourierWaitingRequestService;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Support\WestAfricaShippingCatalog;
use App\Services\Payments\FedaPayPaymentProcessor;
use App\Services\Payments\FedaPayService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class LivreurController extends Controller
{
    use MyTrait;
    use NewTrait;
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $users=User::where('user_type','LVS')->latest()->get();

        return view('livreurs.index',compact('users'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('livreurs.create', [
            'countries' => WestAfricaShippingCatalog::countries(),
            'shopLocations' => $this->shopLocations(),
            'defaultShopLocationId' => $this->defaultGeneralShopLocationId(),
        ]);
    }

    public function createCommercialManagerCourier()
    {
        abort_unless(in_array(auth()->user()?->user_type, [User::ROLE_ADMIN, User::ROLE_COMMERCIAL_MANAGER], true), 403);

        return view('livreurs.commercial-create');
    }

    public function storeCommercialManagerCourier(Request $request)
    {
        abort_unless(in_array($request->user()?->user_type, [User::ROLE_ADMIN, User::ROLE_COMMERCIAL_MANAGER], true), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:32', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'adresse' => ['nullable', 'string', 'max:255'],
        ]);

        $actor = $request->user();
        $shopLocationId = StockLocation::query()
            ->whereKey($actor->primary_stock_location_id)
            ->where('type', 'shop')
            ->where('is_active', true)
            ->value('id') ?? $this->defaultGeneralShopLocationId();

        User::query()->create([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'phone' => trim($data['phone']),
            'adresse' => filled($data['adresse'] ?? null) ? trim($data['adresse']) : null,
            'password' => Hash::make($data['password']),
            'user_type' => User::ROLE_LIVREUR,
            'active' => true,
            'country_code' => $actor->country_code ?: 'TG',
            'primary_stock_location_id' => $shopLocationId,
        ]);

        return redirect()->route('commercial-manager.couriers.create')
            ->with('success', 'Le compte livreur a été créé. Il peut maintenant se connecter et partager sa position.');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
         $data = $request->validate([
                 'name' => ['required', 'string', 'max:255'],
                 'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
                 'password' => ['required', 'string', 'min:8', 'confirmed'],
                 'adresse' => ['required', 'string'],
                 'phone' => ['required', 'string', 'max:32', 'unique:users,phone'],
                 'user_type' => ['required', 'in:LVS,VDS,CSA,MNG,SCR,CALLCENTER,ADMINUSER,COMPTABLE,RCM,INFO,INFOGRAPHISTE,VIDEASTE'],
                 'primary_stock_location_id' => ['nullable', 'integer', Rule::exists('stock_locations', 'id')->where(fn ($query) => $query->where('type', 'shop')->where('is_active', true))],
                 'country_code' => ['nullable', Rule::in(array_keys(WestAfricaShippingCatalog::countries()))],
                 'emergency_contact_name' => ['nullable', 'string', 'max:160'],
                 'emergency_contact_phone' => ['nullable', 'string', 'max:32'],
                 'identity_card_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
               ]);



               $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'adresse' => $data['adresse'],
                'phone' => $data['phone'],
                'user_type' => $data['user_type'],
                'primary_stock_location_id' => $data['user_type'] === User::ROLE_IT
                    ? null
                    : ($data['primary_stock_location_id'] ?? $this->defaultGeneralShopLocationId()),
                'country_code' => in_array($data['user_type'], ['LVS', 'PT'], true) ? ($data['country_code'] ?? null) : null,
                'emergency_contact_name' => $data['user_type'] === 'LVS' ? ($data['emergency_contact_name'] ?? null) : null,
                'emergency_contact_phone' => $data['user_type'] === 'LVS' ? ($data['emergency_contact_phone'] ?? null) : null,
               ]);

               if (! empty($data['identity_card_photo'])) {
                   $user->courierDocuments()->create([
                       'document_type' => 'identity_card',
                       'path' => $data['identity_card_photo']->store('courier-documents', 'local'),
                       'original_name' => $data['identity_card_photo']->getClientOriginalName(),
                       'uploaded_by' => $request->user()->id,
                   ]);
               }

         return redirect()->to(route('useradminlist', ['user_type' => $data['user_type']], false))
             ->with('messages', 'utilisateur créer');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
      $user=User::findOrfail($id);
      abort_unless($user->user_type === 'LVS', 404);

    //    $sum=Order::where('user_id',$id)->where('status','delivered')
    //     ->whereDate('created_at',Carbon::today())
    //     ->sum('total');

       $orde=Order::where('user_id',$id)->where('status','delivered')
        ->whereDate('updated_at',Carbon::today())
        ->get();

      return view('livreurs.show',compact('user','orde'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $users=User::findOrfail($id);

        return view('livreurs.edit', [
            'users' => $users->load('courierDocuments'),
            'countries' => WestAfricaShippingCatalog::countries(),
            'shopLocations' => $this->shopLocations(),
            'defaultShopLocationId' => $this->defaultGeneralShopLocationId(),
        ]);
    }

    public function showCourierDocument(string $userId, string $documentId)
    {
        $document = CourierDocument::query()->where('user_id', $userId)->findOrFail($documentId);
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return response()->file(Storage::disk('local')->path($document->path), [
            'Content-Disposition' => 'inline; filename="' . addslashes($document->original_name ?: basename($document->path)) . '"',
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {



        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'adresse' => ['required', 'string'],
            'phone' => ['required', 'string', 'max:32', Rule::unique('users', 'phone')->ignore($id)],
            'user_type' => ['required', 'in:LVS,PT,VDS,CSA,MNG,SCR,CALLCENTER,ADMINUSER,COMPTABLE,RCM,INFO,INFOGRAPHISTE,VIDEASTE'],
            'primary_stock_location_id' => ['nullable', 'integer', Rule::exists('stock_locations', 'id')->where(fn ($query) => $query->where('type', 'shop')->where('is_active', true))],
            'country_code' => ['nullable', Rule::in(array_keys(WestAfricaShippingCatalog::countries()))],
            'emergency_contact_name' => ['nullable', 'string', 'max:160'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:32'],
            'identity_card_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
          ]);
        $users=User::findOrfail($id);
        // Un livreur est désactivé chaque nuit : s'il change de métier, son compte
        // doit redevenir actif sinon il est exclu des calculs (objectif, bonus…).
        $leavesCourierRole = $users->user_type === User::ROLE_LIVREUR && $data['user_type'] !== User::ROLE_LIVREUR;

        $users->update([
           ...($leavesCourierRole ? ['active' => true] : []),
           'name' => $data['name'],
           'email' => $data['email'],
           'adresse' => $data['adresse'],
           'phone' => $data['phone'],
           'user_type' => $data['user_type'],
           'primary_stock_location_id' => $data['user_type'] === User::ROLE_IT
               ? null
               : ($data['primary_stock_location_id'] ?? $this->defaultGeneralShopLocationId()),
           'country_code' => in_array($data['user_type'], ['LVS', 'PT'], true) ? ($data['country_code'] ?? null) : null,
           'emergency_contact_name' => $data['user_type'] === 'LVS' ? ($data['emergency_contact_name'] ?? null) : null,
           'emergency_contact_phone' => $data['user_type'] === 'LVS' ? ($data['emergency_contact_phone'] ?? null) : null,
          ]);

        if (! empty($data['identity_card_photo'])) {
            $users->courierDocuments()->create([
                'document_type' => 'identity_card',
                'path' => $data['identity_card_photo']->store('courier-documents', 'local'),
                'original_name' => $data['identity_card_photo']->getClientOriginalName(),
                'uploaded_by' => $request->user()->id,
            ]);
        }

         return redirect()->route('livreurs.index')->with('messages','utilisateur modifier');

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        User::destroy($id);


        return redirect()->back()->with('messages','utilisateur supprimer');

    }


    public function user_admin_list(Request $request){
        $userType = $request->query('user_type', 'LVS');
        $allowedTypes = ['LVS', 'PT', 'VDS', 'CSA', 'MNG', 'SCR', 'CALLCENTER', 'ADMINUSER', 'COMPTABLE', 'RCM', User::ROLE_IT, User::ROLE_GRAPHIC_DESIGNER, User::ROLE_VIDEOGRAPHER];
        if (! in_array($userType, $allowedTypes, true)) {
            $userType = 'LVS';
        }
        $users = User::where('user_type', $userType)->latest()->get();
        return view('users.index', compact('users', 'userType'));
    }

    private function shopLocations()
    {
        return StockLocation::query()->where('type', 'shop')->where('is_active', true)
            ->orderBy('name')->get(['id', 'name']);
    }

    private function generalShopLocations()
    {
        return StockLocation::query()->where('type', 'shop')->where('is_active', true)
            ->whereRaw('LOWER(name) NOT LIKE ?', ['%grossiste%'])->whereRaw('LOWER(code) NOT LIKE ?', ['%grossiste%'])
            ->orderBy('name')->get(['id', 'name']);
    }

    private function defaultGeneralShopLocationId(): ?int
    {
        return $this->generalShopLocations()->first()?->id;
    }

    public function user_show($id){
         $user=User::findOrfail($id);
         $startOfWeek = Carbon::now()->startOfWeek();


         $commiss=  $user->commissions()->where('created_at', '>=', $startOfWeek)->get();
         return view('users.user_show',compact('user' ,'commiss'));
    }



    public function livrable() {

        $query = Order::with('costumer')
            ->where('status', 'ordered')
            ->where('brouillon', 1)
            ->where('type', 'PU')
            ->where(function ($openOrder) {
                $openOrder->where('status_order', false)->orWhereNull('status_order');
            })
            ->where(function ($openOrder) {
                $openOrder->where('take', false)->orWhereNull('take');
            })
            ->where(function ($openOrder) {
                $openOrder->whereNull('user_id')->orWhere('user_id', '');
            })
            ->where(function ($scheduled) {
                $today = Carbon::today()->toDateString();
                $scheduled->where(function ($createdToday) use ($today) {
                    $createdToday->whereDate('created_at', $today)
                        ->where(fn ($date) => $date->whereNull('date_order')->orWhereDate('date_order', '<=', $today));
                })->orWhere(function ($due) use ($today) {
                    $due->whereNotNull('date_order')->whereDate('date_order', '<=', $today);
                });
            });

        if (Auth::user()?->user_type === User::ROLE_LIVREUR && filled(Auth::user()->country_code)) {
            $courierCountry = $this->courierCountryCode(Auth::user());
            $defaultCountry = strtoupper((string) config('services.fedapay.country_code', 'TG'));
            $query->where(function ($countryOrders) use ($defaultCountry, $courierCountry) {
                $countryOrders->whereRaw(
                    "UPPER(COALESCE(NULLIF(country_code, ''), NULLIF(shipping_country, ''), ?)) = ?",
                    [$defaultCountry, $courierCountry]
                );
                if (blank(Auth::user()->country_code)) {
                    // Wholesale orders are assigned to general couriers (no country
                    // on their profile), including orders shipped outside Togo.
                    $countryOrders->orWhere('is_wholesale', true);
                }
            });
        }

        $orders = $query->latest()->get();

        return view('livreurs.livrable',compact('orders'));
    }


    public function livrable_show($id){

        $Orders=Order::with(['costumer', 'user', 'createduser', 'transportCompany', 'deliveryPhotos.user', 'orderItems.product'])->findOrfail($id);
        $isCourier = auth()->user()?->user_type === 'LVS';
        if ($isCourier) {
            $courier = auth()->user();
            if ($Orders->status === 'ordered' && $Orders->date_order
                && Carbon::parse($Orders->date_order)->startOfDay()->gt(Carbon::today())) {
                return redirect()->route('authlivrable', auth()->id())
                    ->with('waring', 'Cette commande est planifiée pour le '.Carbon::parse($Orders->date_order)->format('d/m/Y').'. Tu pourras la traiter à partir de cette date.');
            }
            $canHandleCountry = blank($courier->country_code)
                || $this->orderCountryCode($Orders) === $this->courierCountryCode($courier);
            $canHandleWholesale = (bool) $Orders->is_wholesale && blank($courier->country_code);
            $isAssignedToCourier = (string) $Orders->user_id === (string) auth()->id();
            $isAvailableInCourierCountry = ! $Orders->user_id
                && ! $Orders->take
                && ! $Orders->status_order
                && $Orders->status === 'ordered'
                && ($canHandleCountry || $canHandleWholesale);
            $isCourierCancellationRecord = $Orders->status === 'canceled'
                && CourierOrderCancellationRequest::query()
                    ->where('order_id', $Orders->id)
                    ->where('courier_id', $courier->id)
                    ->where('request_type', 'cancellation')
                    ->where('status', 'approved')
                    ->exists();
            abort_unless(($canHandleCountry || $canHandleWholesale)
                && ($isAssignedToCourier || $isAvailableInCourierCountry || $isCourierCancellationRecord), 403);
            // Le livreur doit prendre la commande avant de voir le numéro du client.
            $hideCustomerPhone = ! $isAssignedToCourier;
        } else {
            $isCourierCancellationRecord = false;
            $hideCustomerPhone = false;
        }
        $isPartnerPublicOrder = $Orders->partner_id && $Orders->public_tracking_token;
        $handoffConfirmed = ! ($isCourier && $isPartnerPublicOrder)
            || OrderCourierHandoff::query()->where('order_id', $Orders->id)
                ->where('courier_id', auth()->id())
                ->where('received_by_courier', auth()->id())
                ->where('status', 'received')->exists();
        $deliveryPayment = $Orders->payments()->where('stage', 'on_delivery')->latest('id')->first();
        $cancellationRequest = CourierOrderCancellationRequest::query()->where('order_id', $Orders->id)
            ->where('status', 'pending')->latest('id')->first();

        return view('livreurs.livrablde_show', compact('Orders', 'handoffConfirmed', 'isPartnerPublicOrder', 'deliveryPayment', 'cancellationRequest', 'isCourierCancellationRecord', 'hideCustomerPhone'));
    }

    public function updateOrderPayment(Request $request, string $id)
    {
        abort_unless(in_array($request->user()?->user_type, ['ADMINUSER', 'MNG'], true), 403);

        $order = Order::findOrFail($id);
        $amountDue = (float) ($order->montant ?? ((float) $order->total + (float) $order->tax));
        $validated = $request->validate([
            'paid_amount' => ['required', 'integer', 'min:0', 'max:'.$amountDue],
        ], [
            'paid_amount.max' => 'Le montant encaissé ne peut pas dépasser le total de la commande.',
        ]);

        $previousPaidAmount = (int) $order->paid_amount;
        $newPaidAmount = (int) $validated['paid_amount'];
        $order->paid_amount = $newPaidAmount;
        $order->save();
        if ($newPaidAmount > $previousPaidAmount) {
            $order->payments()->create([
                'stage' => 'manual_adjustment',
                'method' => 'manual',
                'amount' => $newPaidAmount - $previousPaidAmount,
                'status' => 'collected',
                'collected_by' => Auth::id(),
                'collected_at' => now(),
                'notes' => 'Encaissement espèces saisi depuis la fiche de commande.',
            ]);
        }

        return redirect()->back()->with('success', 'Le règlement de la commande a été enregistré.');
    }

    public function startDeliveryMobilePayment(Request $request, string $id, FedaPayService $fedapay)
    {
        $courier = $request->user();
        abort_unless($courier?->user_type === User::ROLE_LIVREUR, 403);
        abort_unless($fedapay->isDeliverySandboxEnabled(), 404);
        abort_unless($fedapay->isConfigured(), 503, 'Le paiement Sandbox FedaPay n’est pas encore configuré.');

        $validated = $request->validate([
            'provider_method' => ['required', 'in:mixx,moov'],
            'phone' => ['required', 'string', 'max:32', 'regex:/^[+0-9 ()-]+$/'],
            'email' => ['required', 'email', 'max:160'],
        ]);
        $phone = preg_replace('/[^0-9]/', '', $validated['phone']);
        if (str_starts_with($phone, '228') && strlen($phone) === 11) {
            $phone = substr($phone, 3);
        }
        abort_unless((bool) preg_match('/^[0-9]{8}$/', $phone), 422, 'Saisis un numéro togolais valide à 8 chiffres.');
        $gatewayMethod = $validated['provider_method'] === 'mixx' ? 'togocel' : 'moov_tg';

        [$payment, $shouldStart] = DB::transaction(function () use ($id, $courier, $gatewayMethod): array {
            $order = Order::query()->lockForUpdate()->findOrFail($id);
            abort_unless((string) $order->user_id === (string) $courier->id, 403);
            $deliveryCountry = strtoupper(trim((string) ($order->country_code ?: ($order->shipping_country ?: ($courier->country_code ?: config('services.fedapay.country_code', 'TG'))))));
            abort_unless($deliveryCountry === 'TG' && $order->status === 'ordered', 409,
                'Le paiement mobile est disponible pour les commandes togolaises encore à livrer.');
            $amountDue = (int) ($order->montant ?? ((int) $order->total + (int) $order->tax));
            $balance = max(0, $amountDue - (int) $order->paid_amount);
            abort_if($balance < 1, 409, 'Cette commande est déjà réglée.');

            $existing = OrderPayment::query()->where('order_id', $order->id)
                ->where('stage', 'on_delivery')->where('gateway', 'fedapay')
                ->whereIn('status', ['initiating', 'pending'])->lockForUpdate()->first();
            if ($existing) {
                return [$existing, false];
            }

            return [OrderPayment::query()->create([
                'order_id' => $order->id,
                'stage' => 'on_delivery',
                'method' => 'mobile_money',
                'amount' => $balance,
                'status' => 'initiating',
                'gateway' => 'fedapay',
                'gateway_method' => $gatewayMethod,
                'gateway_status' => 'creating',
                'collected_by' => $courier->id,
                'collected_at' => now(),
            ]), true];
        });

        if (! $shouldStart) {
            return response()->json([
                'payment_id' => $payment->id,
                'status' => $payment->status,
                'message' => 'Une transaction existe déjà. Vérification de son état Sandbox en cours; aucune nouvelle simulation n’a été lancée.',
                'status_url' => route('livrableshow.mobile-payment.status', [$id, $payment]),
            ], 202);
        }

        try {
            $order = Order::with('costumer')->findOrFail($id);
            $transaction = $fedapay->createTransaction($order, $phone, $validated['email']);
            $payment->gateway_transaction_id = (string) $transaction['id'];
            $payment->gateway_reference = isset($transaction['reference']) ? (string) $transaction['reference'] : null;
            $payment->transaction_reference = $payment->gateway_reference;
            $payment->gateway_status = (string) ($transaction['status'] ?? 'pending');
            $payment->status = 'pending';
            $payment->save();
            $fedapay->requestMobilePayment((string) $transaction['id'], $gatewayMethod);
        } catch (\Throwable $exception) {
            if (! $payment->gateway_transaction_id) {
                $payment->status = 'failed';
                $payment->gateway_status = 'creation_failed';
                $payment->save();
            }
            Log::warning('FedaPay delivery payment could not be started.', [
                'order_id' => $id, 'payment_id' => $payment->id,
                'gateway_transaction_id' => $payment->gateway_transaction_id,
                'exception' => get_class($exception),
            ]);

            return response()->json(['message' => $payment->gateway_transaction_id
                ? 'La transaction Sandbox existe, mais la simulation n’a pas abouti. Consulte son état dans le tableau de bord FedaPay avant une nouvelle tentative.'
                : 'FedaPay Sandbox n’a pas pu créer la demande. Tu peux réessayer.'], 502);
        }

        return response()->json([
            'payment_id' => $payment->id,
            'status' => 'pending',
            'message' => 'Simulation Mobile Money lancée dans FedaPay Sandbox. Aucun SMS ne sera envoyé.',
            'status_url' => route('livrableshow.mobile-payment.status', [$id, $payment]),
        ], 202);
    }

    public function deliveryMobilePaymentStatus(
        Request $request,
        string $id,
        string $paymentId,
        FedaPayService $fedapay,
        FedaPayPaymentProcessor $processor
    ) {
        $courier = $request->user();
        abort_unless($courier?->user_type === User::ROLE_LIVREUR, 403);
        $order = Order::query()->findOrFail($id);
        abort_unless((string) $order->user_id === (string) $courier->id, 404);
        $payment = OrderPayment::query()->where('order_id', $order->id)
            ->where('gateway', 'fedapay')->findOrFail($paymentId);

        if ($payment->gateway_transaction_id && $payment->status !== 'confirmed' && $fedapay->isConfigured()) {
            try {
                $payment = $processor->refresh($payment,
                    $fedapay->retrieveTransaction((string) $payment->gateway_transaction_id));
            } catch (\Throwable $exception) {
                Log::warning('FedaPay delivery payment status refresh failed.', [
                    'order_id' => $order->id, 'payment_id' => $payment->id,
                    'exception' => get_class($exception),
                ]);
            }
        }

        return response()->json([
            'status' => $payment->fresh()->status,
            'gateway_status' => $payment->fresh()->gateway_status,
            'paid_amount' => (int) $order->fresh()->paid_amount,
            'message' => match ($payment->fresh()->status) {
                'confirmed' => 'Paiement confirmé par FedaPay. Tu peux terminer la livraison.',
                'failed' => 'Le paiement a échoué ou a été annulé. Vérifie avec le client avant de réessayer.',
                default => 'Simulation FedaPay Sandbox en attente. Aucun SMS opérateur ne sera envoyé.',
            },
        ]);
    }

    public function uploadPackagePhotos(Request $request, string $id)
    {
        $order = Order::findOrFail($id);
        $this->ensureOrderPhotoAccess($order, $request);
        abort_unless($order->status === 'ordered', 409, 'Les photos ne peuvent être ajoutées que pendant la préparation de la livraison.');

        $validated = $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:10'],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'photos.required' => 'Prends au moins une photo des colis.',
            'photos.*.image' => 'Chaque fichier doit être une photo valide.',
            'photos.*.max' => 'Chaque photo doit faire au maximum 10 Mo.',
        ]);

        $storedPhotos = [];
        foreach ($validated['photos'] as $photoFile) {
            $path = $photoFile->store("orders/{$order->id}/package-photos", 'local');
            $photo = $order->deliveryPhotos()->create([
                'user_id' => $request->user()->id,
                'path' => $path,
                'original_name' => $photoFile->getClientOriginalName(),
            ]);
            $storedPhotos[] = [
                'id' => $photo->id,
                'url' => route('livrableshow.package-photo', [$order->id, $photo->id]),
            ];
        }

        return response()->json([
            'message' => count($storedPhotos) . ' photo(s) enregistrée(s).',
            'photos' => $storedPhotos,
            'count' => $order->deliveryPhotos()->count(),
        ]);
    }

    public function showPackagePhoto(Request $request, string $orderId, string $photoId)
    {
        $order = Order::findOrFail($orderId);
        $this->ensureOrderPhotoAccess($order, $request);
        $photo = OrderDeliveryPhoto::where('order_id', $order->id)->findOrFail($photoId);
        abort_unless(Storage::disk('local')->exists($photo->path), 404);

        return response()->file(Storage::disk('local')->path($photo->path), [
            'Content-Disposition' => 'inline; filename="' . addslashes($photo->original_name ?: basename($photo->path)) . '"',
        ]);
    }

    public function downloadPackagePhoto(Request $request, string $orderId, string $photoId)
    {
        $order = Order::findOrFail($orderId);
        abort_unless(in_array($request->user()?->user_type, ['ADMINUSER', 'MNG'], true), 403);
        $photo = OrderDeliveryPhoto::where('order_id', $order->id)->findOrFail($photoId);
        abort_unless(Storage::disk('local')->exists($photo->path), 404);

        return Storage::disk('local')->download($photo->path, $photo->original_name ?: basename($photo->path));
    }

    private function ensureOrderPhotoAccess(Order $order, Request $request): void
    {
        $user = $request->user();
        $isManager = in_array($user?->user_type, ['ADMINUSER', 'MNG'], true);
        abort_unless($isManager || ($user?->user_type === 'LVS' && (int) $order->user_id === (int) $user->id), 403);
    }


    public function change_order_status_user(
        Request $request,
        $id,
        StockDeliveryService $stockDelivery,
        FedaPayService $fedapay,
        FedaPayPaymentProcessor $fedapayProcessor
    ){
        $request->validate(['status' => ['required', 'in:waiting,delivered,canceled']]);

        $orders=Order::findOrfail($id);

         abort_unless(
             in_array($request->user()?->user_type, ['ADMINUSER', 'MNG'], true)
                 || ($request->user()?->user_type === 'LVS' && (int) $orders->user_id === (int) $request->user()->id),
             403
         );

         if ($request->user()?->user_type === User::ROLE_LIVREUR && $orders->status === 'ordered'
             && $orders->date_order && Carbon::parse($orders->date_order)->startOfDay()->gt(Carbon::today())) {
             return back()->with('waring', 'Cette commande est planifiée pour le '.Carbon::parse($orders->date_order)->format('d/m/Y').'. Tu pourras la traiter à partir de cette date.');
         }

         if($orders){
             if ($request->status === 'waiting') {
               abort_unless($orders->status === 'ordered', 409, 'Seule une commande en cours peut être mise en attente.');
               abort_unless($request->user()?->user_type !== User::ROLE_LIVREUR || (int) $orders->user_id === (int) $request->user()->id, 403);
               $isCourier = $request->user()?->user_type === User::ROLE_LIVREUR;
               $data = $request->validate(['motif' => [$isCourier ? 'required' : 'nullable', 'string', ...($isCourier ? ['min:3'] : []), 'max:500']], [
                   'motif.required' => 'Indique pourquoi tu demandes la mise en attente de cette commande.',
                   'motif.min' => 'Le motif doit contenir au moins 3 caractères.',
               ]);
               if ($isCourier) {
                   $result = app(CourierWaitingRequestService::class)->submit($orders, $request->user(), $data['motif']);
                   $waitingRequest = $result['request'];

                   if ($result['requires_review']) {
                       Notification::send(
                           User::query()->whereIn('user_type', User::ORDER_CANCELLATION_REVIEW_ROLES)->get(),
                           new CourierCancellationRequestNotification($waitingRequest)
                       );

                       return redirect()->back()->with('success', 'Tu as déjà deux commandes en attente. Cette troisième demande a été envoyée au responsable; garde cette commande jusqu’à sa décision.');
                   }

                   $request->user()->notify(new CourierCancellationDecisionNotification($waitingRequest));
                   return redirect()->back()->with('success', 'Commande mise en attente automatiquement ('.$result['waiting_count'].'/2 en attente). Tu peux prendre une autre commande.');
               }
               $orders->delivery_waiting = true;
               $orders->motif = filled($data['motif'] ?? null) ? trim($data['motif']) : null;
               $orders->save();
               return redirect()->back()->with('success', 'Livraison mise en attente à la demande de la cliente.');
             }

             if($request->status=="canceled"){
               $validated = $request->validate(['motif' => ['required', 'string', 'min:3', 'max:500']], [
                   'motif.required' => 'Indique pourquoi tu demandes l’annulation de cette commande.',
                   'motif.min' => 'Le motif doit contenir au moins 3 caractères.',
               ]);

               if ($request->user()?->user_type === User::ROLE_LIVREUR) {
                   abort_unless((string) $orders->user_id === (string) $request->user()->id, 403);
                   abort_unless($orders->status === 'ordered', 409, 'Seule une livraison en cours peut être envoyée en demande d’annulation.');

                   $cancellationRequest = DB::transaction(function () use ($orders, $request, $validated): CourierOrderCancellationRequest {
                       $lockedOrder = Order::query()->whereKey($orders->id)->lockForUpdate()->firstOrFail();
                       abort_unless((string) $lockedOrder->user_id === (string) $request->user()->id
                           && $lockedOrder->status === 'ordered', 409, 'Cette livraison n’est plus sous ta responsabilité.');
                       abort_if(CourierOrderCancellationRequest::query()->where('order_id', $lockedOrder->id)
                           ->where('status', 'pending')->exists(), 409, 'Une demande d’annulation attend déjà la décision du responsable.');

                       return CourierOrderCancellationRequest::query()->create([
                           'order_id' => $lockedOrder->id,
                           'courier_id' => $request->user()->id,
                           'reason' => trim($validated['motif']),
                           'was_delivery_waiting' => (bool) $lockedOrder->delivery_waiting,
                           'status' => 'pending',
                       ]);
                   });

                   Notification::send(
                       User::query()->whereIn('user_type', User::ORDER_CANCELLATION_REVIEW_ROLES)->get(),
                       new CourierCancellationRequestNotification($cancellationRequest->load(['order', 'courier']))
                   );

                   return redirect()->back()->with('success', 'Ta demande d’annulation a été envoyée au responsable. La commande reste sous ta responsabilité jusqu’à sa décision.');
               }

               app(\App\Services\FinanceOrderCashIntegrationService::class)
                   ->refundCashForCanceledOrder($orders, $request->user());

               $orders->status=$request->status;
               $orders->delivery_waiting=false;
               $orders->motif=null;
               $orders->motif=$request->motif;
               if ($orders->partner_id && $orders->public_tracking_token) {
                   $orders->partner_order_status = 'canceled';
               }
               $orders->user_id=Auth::user()->id;
               $orders->status_order=false;
               $orders->take=false;
               $this->RemoveCommission($orders);
               $this->RemoveEpargne($orders);
               $this->RemoveFond($orders);
               $this->RemovePub($orders);
               $this->RemoveImprevue( $orders);


               $orders->save();
              return redirect()->back()->with('success','commande annuler');

             }else if($request->status=="delivered"){
                $cashCollection = 0;
                if ($request->user()?->user_type === User::ROLE_LIVREUR) {
                    // The dashboard may already show a declined Sandbox payment while
                    // this app still has its last local state as pending. Refresh it
                    // before deciding whether cash collection can safely proceed.
                    if ($fedapay->isConfigured()) {
                        $pendingGatewayPayments = OrderPayment::query()
                            ->where('order_id', $orders->id)
                            ->where('stage', 'on_delivery')
                            ->where('gateway', 'fedapay')
                            ->whereIn('status', ['initiating', 'pending'])
                            ->whereNotNull('gateway_transaction_id')
                            ->get();

                        foreach ($pendingGatewayPayments as $gatewayPayment) {
                            try {
                                $freshTransaction = $fedapay->retrieveTransaction((string) $gatewayPayment->gateway_transaction_id);
                                $fedapayProcessor->refresh($gatewayPayment, $freshTransaction);
                            } catch (\Throwable $exception) {
                                Log::warning('Could not refresh FedaPay status before cash delivery validation.', [
                                    'order_id' => $orders->id,
                                    'payment_id' => $gatewayPayment->id,
                                    'gateway_transaction_id' => $gatewayPayment->gateway_transaction_id,
                                    'exception' => get_class($exception),
                                ]);
                            }
                        }
                        $orders->refresh();
                    }

                    $amountDue = (int) ($orders->montant ?? ((int) $orders->total + (int) $orders->tax));
                    $balance = max(0, $amountDue - (int) $orders->paid_amount);
                    if ($balance > 0) {
                        $paymentMethod = $request->validate(['payment_method' => ['required', 'in:cash,mobile_money']])['payment_method'];
                        if ($paymentMethod === 'mobile_money' && ! $fedapay->isDeliverySandboxEnabled()) {
                            return redirect()->back()->withErrors([
                                'delivery' => 'Le paiement Mobile Money Sandbox est disponible uniquement en local ou en test.',
                            ]);
                        }
                        $fedapayPayment = OrderPayment::query()->where('order_id', $orders->id)
                            ->where('stage', 'on_delivery')->where('gateway', 'fedapay')
                            ->whereIn('status', ['initiating', 'pending'])->exists();
                        if ($paymentMethod === 'mobile_money' && $balance > 0) {
                            return redirect()->back()->withErrors([
                                'delivery' => $fedapayPayment
                                    ? 'Attends la confirmation du paiement Mobile Money avant de valider la livraison.'
                                    : 'Lance le paiement Mobile Money et attends sa confirmation avant de valider la livraison.',
                            ]);
                        }
                        if ($paymentMethod === 'cash') {
                            if ($fedapayPayment) {
                                return redirect()->back()->withErrors(['delivery' => 'Une demande Mobile Money est en cours. Attends son résultat avant de choisir les espèces.']);
                            }
                            $cashCollection = $balance;
                        }
                    }
                }
                if ($request->user()?->user_type === 'LVS'
                    && $orders->partner_id
                    && $orders->public_tracking_token) {
                    $handoffReceived = $orders->partner_order_status === 'out_for_delivery'
                        && OrderCourierHandoff::query()->where('order_id', $orders->id)
                            ->where('courier_id', $request->user()->id)
                            ->where('received_by_courier', $request->user()->id)
                            ->where('status', 'received')->exists();

                    if (! $handoffReceived) {
                        return redirect()->back()->withErrors([
                            'delivery' => 'Tu dois d’abord confirmer la réception du colis avant de valider sa livraison.',
                        ]);
                    }
                }
                if ($orders->delivery_mode === 'expedition' && ! $orders->deliveryPhotos()->exists()) {
                    return redirect()->back()->withErrors([
                        'photos' => 'Ajoute au moins une photo des colis avant de valider cette expédition.',
                    ]);
                }
                $order=Order::with('orderItems')->findOrFail($orders->id);
               if (! $stockDelivery->deliver($order, (int) Auth::id(), $cashCollection)) {
                    $orders->refresh();
                    if ($orders->status === 'delivered'
                        && $orders->partner_id
                        && ! $orders->created_user
                        && in_array($request->user()?->user_type, ['ADMINUSER', 'MNG'], true)) {
                        $this->processSellerCommissionOnce($orders, true);

                        return redirect()->back()->with('success', 'La livraison était déjà validée. La commission du partenaire a été synchronisée.');
                    }
                    return redirect()->back()->with('success','Cette commande a déjà été validée comme livrée.');
                }
               if ($cashCollection > 0) {
                   OrderPayment::query()->create([
                       'order_id' => $orders->id,
                       'stage' => 'on_delivery',
                       'method' => 'cash',
                       'amount' => $cashCollection,
                       'status' => 'collected',
                       'collected_by' => Auth::id(),
                       'collected_at' => now(),
                   ]);
                   $orders->paid_amount = (int) $orders->paid_amount + $cashCollection;
               }
               $orders->status=$request->status;
               $orders->delivery_waiting=false;
               $orders->motif=null;
               $orders->user_id=Auth::user()->id;
               $orders->status_order=false;
               $orders->take=false;

               $this->commission($order);

               $this->CalculCommissions($order);

               $this->CalculImprevu($order);
               $this->CalculTauxEpargne($order);
               $this->CalculTauxFond($order);
               $this->CalculTauxPub($order);
               $this->processSellerCommissionOnce($order);


               $orders->save();
              return redirect()->back()->with('success','commande valider');
             }

         }else{
          return redirect()->back()->with('success','error');

         }
  }

  public function reviewCourierCancellation(Request $request, int $cancellationRequestId)
  {
      abort_unless(in_array($request->user()?->user_type, [User::ROLE_ADMIN, User::ROLE_MANAGER], true), 403);
      $data = $request->validate([
          'decision' => ['required', 'in:approved,rejected'],
          'review_note' => ['nullable', 'string', 'max:500'],
      ]);

      $cancellationRequest = DB::transaction(function () use ($request, $data, $cancellationRequestId) {
          $lockedRequest = CourierOrderCancellationRequest::query()->whereKey($cancellationRequestId)->lockForUpdate()->firstOrFail();
          if ($lockedRequest->status !== 'pending') {
              return null;
          }
          $order = Order::query()->whereKey($lockedRequest->order_id)->lockForUpdate()->firstOrFail();
          $isWaitingRequest = ($lockedRequest->request_type ?: 'cancellation') === 'waiting';
          $stillAssignedToRequester = (string) $order->user_id === (string) $lockedRequest->courier_id;
          $alreadyCanceled = $order->status === 'canceled' || $order->partner_order_status === 'canceled';
          $isActiveOrder = in_array($order->status, ['ordered', 'waiting'], true);
          // Pending cancellation requests can outlive an unlock or a separate
          // cancellation action. The request remains authoritative if the
          // order is still active and unassigned; never cancel a reassignment.
          $wasReleased = $data['decision'] === 'approved' && ! $isWaitingRequest && $order->user_id === null;
          $alreadyCanceledCanBeApproved = $data['decision'] === 'approved' && ! $isWaitingRequest && $alreadyCanceled;
          if (! $isWaitingRequest && $alreadyCanceledCanBeApproved) {
              // Resolve the pending request below without repeating refunds or
              // other cancellation side effects.
          } elseif (! $isActiveOrder || (! $stillAssignedToRequester && ! $wasReleased)) {
              return null;
          }

          if ($data['decision'] === 'approved' && $isWaitingRequest) {
              $order->delivery_waiting = true;
              $order->motif = $lockedRequest->reason;
              $order->status_order = true;
              $order->take = true;
              $order->save();
          } elseif ($data['decision'] === 'approved') {
              if (! $alreadyCanceled) {
                  app(\App\Services\FinanceOrderCashIntegrationService::class)
                      ->refundCashForCanceledOrder($order, $request->user());
                  $order->status = 'canceled';
                  $order->delivery_waiting = false;
                  $order->motif = $lockedRequest->reason;
                  $order->status_order = false;
                  $order->take = false;
                  $order->user_id = null;
                  if ($order->partner_id && $order->public_tracking_token) {
                      $order->partner_order_status = 'canceled';
                      $order->courierHandoffs()->whereIn('status', ['assigned', 'handed_over', 'received'])->update([
                          'status' => 'canceled',
                          'notes' => $lockedRequest->reason,
                          'updated_at' => now(),
                      ]);
                  }
                  $this->RemoveCommission($order);
                  $this->RemoveEpargne($order);
                  $this->RemoveFond($order);
                  $this->RemovePub($order);
                  $this->RemoveImprevue($order);
                  $order->save();
              }
          } else {
              $order->delivery_waiting = $lockedRequest->was_delivery_waiting;
              $order->status_order = true;
              $order->take = true;
              $order->save();
          }

          $lockedRequest->update([
              'status' => $data['decision'],
              'reviewed_by' => $request->user()->id,
              'reviewed_at' => now(),
              'review_note' => filled($data['review_note'] ?? null) ? trim($data['review_note']) : null,
          ]);

          return $lockedRequest->fresh(['order', 'courier']);
      });

      if (! $cancellationRequest) {
          return redirect()->route('order-cancel-list')->with('error',
              'La demande n’a pas été appliquée : la commande a déjà été traitée ou réattribuée. Actualise la liste avant de réessayer.');
      }

      try {
          $cancellationRequest->courier?->notify(new CourierCancellationDecisionNotification($cancellationRequest));
      } catch (\Throwable $exception) {
          // The decision is committed already. A notification serialization or
          // delivery failure must not turn a successful refusal into a broken
          // response that invites the manager to submit the decision again.
          Log::warning('Courier cancellation decision saved, but its notification could not be delivered.', [
              'cancellation_request_id' => $cancellationRequest->id,
              'courier_id' => $cancellationRequest->courier_id,
              'exception' => $exception->getMessage(),
          ]);
      }

      $isWaitingRequest = ($cancellationRequest->request_type ?: 'cancellation') === 'waiting';
      $successMessage = $isWaitingRequest
          ? ($data['decision'] === 'approved'
              ? 'La commande est mise en attente. Le livreur peut maintenant prendre une autre commande.'
              : 'La demande de mise en attente est refusée. La commande reste à la charge du livreur.')
          : ($data['decision'] === 'approved'
              ? 'La commande est annulée. Le livreur peut reprendre une autre course.'
              : 'La demande est refusée. La commande reste à la charge du livreur.');

      return redirect()->route('order-cancel-list')->with('success', $successMessage);
  }

    private function processSellerCommissionOnce(Order $order, bool $recoverOnly = false): void
    {
        DB::transaction(function () use ($order, $recoverOnly): void {
            $lockedOrder = Order::query()->with('orderItems.product')->lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->partner_id && ! $order->created_user && $lockedOrder->created_user) {
                return;
            }
            if ($recoverOnly && $lockedOrder->created_user) {
                return;
            }
            $this->processCommissions($lockedOrder);

            // For public partner orders this field is empty until delivery.
            // Recording the partner after the wallet update makes a failed
            // commission recoverable on retry, while preventing a second credit.
            if ($lockedOrder->partner_id && ! $lockedOrder->created_user) {
                $lockedOrder->created_user = $lockedOrder->partner_id;
                $lockedOrder->save();
            }
        });
    }


  public function auth_user_livrable(Request $request, $id = null){

    $waitingFilter = $request->query('filter') === 'waiting';
    $pendingWaitingOrderIds = CourierOrderCancellationRequest::query()
        ->where('courier_id', Auth::id())
        ->where('request_type', 'waiting')
        ->where('status', 'pending')
        ->pluck('order_id');

    // orders.user_id is stored as VARCHAR. Compare it to a string and include
    // assigned, still-ordered work even if an older assignment missed the flag.
    $orders = Order::where('user_id', (string) Auth::id())
        ->where(function ($q) {
            $q->where(function ($active) {
                $active->where('status', 'ordered')->where(function ($due) {
                    $due->whereNull('date_order')->orWhereDate('date_order', '<=', Carbon::today()->toDateString());
                });
            })
              ->orWhere(function ($q2) {
                  $q2->whereIn('status', ['delivered', 'canceled'])
                     ->whereDate('updated_at', Carbon::today());
              });
        })
        ->when($waitingFilter, fn ($query) => $query->where('status', 'ordered')->where(function ($waiting) use ($pendingWaitingOrderIds) {
            $waiting->where('delivery_waiting', true)->orWhereIn('id', $pendingWaitingOrderIds);
        }))
        ->with('costumer')
        ->latest('updated_at')
        ->get();

     return view('livreurs.aut_livre_list', compact('orders', 'waitingFilter', 'pendingWaitingOrderIds'));
  }


  public function check_livraison($id){
      $user = Auth::user();
      $result = DB::transaction(function () use ($id, $user): string {
          if ($user?->user_type === User::ROLE_LIVREUR) {
              User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
          }
          $order = Order::query()->lockForUpdate()->findOrFail($id);

          if ($user?->user_type === User::ROLE_LIVREUR) {
              $canHandleCountry = blank($user->country_code)
                  || $this->orderCountryCode($order) === $this->courierCountryCode($user);
              $canHandleWholesale = (bool) $order->is_wholesale && blank($user->country_code);
              abort_unless($canHandleCountry || $canHandleWholesale, 403,
                  'Cette commande ne correspond pas au pays de ton compte livreur.');
          }

          if ($order->status === 'ordered' && $order->date_order
              && Carbon::parse($order->date_order)->startOfDay()->gt(Carbon::today())) {
              return 'scheduled';
          }

          $isAvailable = $order->status === 'ordered'
              && (! $order->date_order || Carbon::parse($order->date_order)->startOfDay()->lte(Carbon::today()))
              && ! $order->status_order
              && ! $order->take
              && blank($order->user_id);
          if (! $isAvailable) {
              return 'taken';
          }

          $hasDeliveryInProgress = Order::query()
              ->where('user_id', (string) $user->id)
              ->where('status', 'ordered')
              ->where(function ($activeDelivery) {
                  $activeDelivery->where('delivery_waiting', false)->orWhereNull('delivery_waiting');
              })
              ->where(function ($due) {
                  $due->whereNull('date_order')->orWhereDate('date_order', '<=', Carbon::today()->toDateString());
              })
              ->exists();

          if ($hasDeliveryInProgress) {
              return 'busy';
          }

          $order->user_id = $user->id;
          $order->assigned_at = now();
          $order->courier_departed_at = now();
          $order->status_order = true;
          $order->take = true;
          $order->save();

          return 'assigned';
      });

      if ($result === 'busy') {
          return redirect()->route('livrable')
              ->with('error', 'Tu as déjà une commande en cours ou en attente. Termine-la ou attends la décision du responsable avant d’en prendre une autre.');
      }
      if ($result === 'taken') {
          return redirect()->route('livrable')
              ->with('waring', 'Cette course vient d’être prise par un autre livreur.');
      }
      if ($result === 'scheduled') {
          return redirect()->route('livrable')
              ->with('waring', 'Cette commande est planifiée pour une date ultérieure. Elle pourra être prise à partir du jour prévu.');
      }

      return back();
  }

  private function orderCountryCode(Order $order): string
  {
      return strtoupper(trim((string) ($order->country_code ?: ($order->shipping_country ?: config('services.fedapay.country_code', 'TG')))));
  }

  private function courierCountryCode(User $courier): string
  {
      return strtoupper(trim((string) ($courier->country_code ?: config('services.fedapay.country_code', 'TG'))));
  }


  public function archive_list(Request $request){
    $archiveType = $request->query('type', 'orders');
    abort_unless(in_array($archiveType, ['orders', 'cases', 'requests'], true), 404);

    $orders = $archiveType === 'orders' ? Order::where('take', true)->get() : collect();
    $cases = $archiveType === 'cases'
        ? CustomerServiceCase::with(['customer', 'product', 'assignee'])
            ->whereNotNull('archived_at')
            ->latest('archived_at')
            ->paginate(15)
        : null;
    $accessRequests = $archiveType === 'requests'
        ? CustomerServiceCaseArchiveAccessRequest::with(['customerServiceCase.customer', 'requester'])
            ->where('status', 'pending')
            ->latest()
            ->paginate(15)
        : null;

    return view('livreurs.archive', compact('orders', 'cases', 'accessRequests', 'archiveType'));
  }

  public function approveCaseArchiveAccess(CustomerServiceCaseArchiveAccessRequest $accessRequest){
    return $this->decideCaseArchiveAccess($accessRequest, 'approved');
  }

  public function rejectCaseArchiveAccess(CustomerServiceCaseArchiveAccessRequest $accessRequest){
    return $this->decideCaseArchiveAccess($accessRequest, 'rejected');
  }

  protected function decideCaseArchiveAccess(CustomerServiceCaseArchiveAccessRequest $accessRequest, string $status){
    abort_unless(Auth::user()->hasRole(['ADMINUSER']), 403);
    abort_unless($accessRequest->status === 'pending', 404);

    $accessRequest->load(['customerServiceCase.customer', 'requester']);
    $case = $accessRequest->customerServiceCase;
    $isCurrentArchive = $case->archived_at
        && $accessRequest->archive_snapshot_at
        && $accessRequest->archive_snapshot_at->equalTo($case->archived_at);

    if (! $isCurrentArchive) {
      $accessRequest->update([
        'status' => 'rejected',
        'decided_by' => Auth::id(),
        'decision_note' => 'La période d’archivage a changé avant le traitement de la demande.',
        'decided_at' => now(),
      ]);

      return redirect()->route('archivelist', ['type' => 'requests'])
        ->with('error', 'Cette demande concerne une ancienne période d’archivage. Elle a été refusée.');
    }

    $accessRequest->update([
      'status' => $status,
      'decided_by' => Auth::id(),
      'decided_at' => now(),
    ]);

    $approved = $status === 'approved';
    $case->activities()->create([
      'user_id' => Auth::id(),
      'activity_type' => 'archive_access',
      'body' => $approved
        ? 'Accès aux archives autorisé pour '.$accessRequest->requester->name.'.'
        : 'Demande d’accès aux archives refusée pour '.$accessRequest->requester->name.'.',
      'internal' => true,
      'occurred_at' => now(),
    ]);

    $accessRequest->requester->notify(new CustomerServiceCaseNotification(
      $case,
      $approved ? 'archive_access_approved' : 'archive_access_rejected',
      $approved
        ? 'Votre demande d’accès au dossier '.$case->case_number.' a été approuvée.'
        : 'Votre demande d’accès au dossier '.$case->case_number.' a été refusée.',
      url: $approved
        ? route('service-cases.show', ['caseId' => $case->id, 'archiveView' => 1])
        : route('service-cases.index', ['archiveView' => 1]),
    ));

    return redirect()->route('archivelist', ['type' => 'requests'])
      ->with('messages', $approved ? 'L’accès au dossier a été accordé.' : 'La demande d’accès a été refusée.');
  }

  public function unlock ($id){

    $order=Order::findOrfail($id);
    if ($order) {

        if($order->take==true){
         $order->take=false;
         $order->status_order=false;
         $order->user_id=null;
         $order->save();
         return back();

        }
    }

  }

  public function updateProdSale($prod_id,$newQty)
  {
      $prod = Product::where('id',$prod_id)->first();
      if ($prod) {
          $qty_init = $prod->qt_initial;
          $qts_sell = $prod->qts_sell;
          $qty_init -=$newQty;
          //dd($qty_init);
          $prod->qt_initial = $qty_init;
          $qts_sell +=intval($newQty);
          $prod->qts_sell = $qts_sell;
          $bnvendu=($prod->price - $prod->price_market) *$qts_sell;
          $prod->benefice =$bnvendu;
          //dd($prod->qts_sell);
          $prod->update();
          return true;//$prod->qt_initial;
      }else{
          return false;
      }
  }





}
