<?php

namespace App\Http\Controllers\Orders;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PartnerOrderController;
use App\Mail\TenaCos;
use App\Models\Orders\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\StorefrontOrderNotification;
use App\Services\StockDeliveryService;
use App\Support\WestAfricaShippingCatalog;
use App\Traits\MyTrait;
use App\Traits\NewTrait;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class OrderController extends Controller
{
    use MyTrait;
    use NewTrait;
    // public function index(){

    //     $orders=Order::latest()
    //     ->whereDate('created_at',Carbon::today())
    //     ->where('brouillon',1)
    //     ->get();

    //     return view('orders.index',compact('orders'));
    // }

    public function invoice(Order $order)
    {
        $this->authorizeWholesalerOrder($order);
        if (Auth::user()?->user_type === User::ROLE_LIVREUR) {
            abort_unless((string) $order->user_id === (string) Auth::id(), 403);
        }
        $order->load('orderItems.product', 'costumer');

        return view('orders.invoice', compact('order'));
    }

    public function index(Request $request)
    {
        Auth::user()?->unreadNotifications()
            ->where('type', StorefrontOrderNotification::class)
            ->update(['read_at' => now()]);

        if (Auth::user()?->user_type === User::ROLE_PARTNER) {
            return app(PartnerOrderController::class)->index($request);
        }
        $wholesaleOnly = Auth::user()?->hasWholesaleAccess() ?? false;
        $ownWholesaleOnly = Auth::user()?->user_type === User::ROLE_WHOLESALER;

        $filter = $request->get('filter', 'today');
        if (! in_array($filter, ['today', 'week', 'month', 'year', 'all'], true)) {
            $filter = 'today';
        }
        $search = mb_substr(trim((string) $request->query('search', '')), 0, 100);
        $applySearch = function ($query) use ($search): void {
            if ($search === '') {
                return;
            }

            $query->where(function ($matches) use ($search) {
                $matches->where('code', 'like', '%'.$search.'%')
                    ->orWhereHas('user', fn ($user) => $user
                        ->where('name', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%'))
                    ->orWhereHas('costumer', fn ($customer) => $customer
                        ->where('name', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%'));

                if (ctype_digit($search)) {
                    $matches->orWhere('id', (int) $search);
                }
            });
        };

        $today = Carbon::today();
        $tomorrow = $today->copy()->addDay();
        $dashboardOrders = fn () => Order::with(['costumer', 'user'])
            ->where(function ($published) {
                $published->where('brouillon', 1)
                    // Compatibilité avec les commandes relancées avant la
                    // correction du drapeau brouillon/publication.
                    ->orWhere(function ($relaunch) {
                        $relaunch->where('brouillon', 0)
                            ->where('status', 'ordered')
                            ->where('status_order', true)
                            ->where('take', true)
                            ->whereNotNull('user_id')
                            ->where('user_id', '!=', '')
                            ->whereNotNull('assigned_at');
                    });
            })
            ->when($search !== '', $applySearch)
            ->when($wholesaleOnly, fn ($query) => $query->where('is_wholesale', true))
            ->when($ownWholesaleOnly, fn ($query) => $query->where('created_user', Auth::id()))
            ->orderByDesc('assigned_at')
            ->orderByDesc('updated_at');

        $createdTodayOrders = $dashboardOrders()
            ->where('created_at', '>=', $today)->where('created_at', '<', $tomorrow)
            ->paginate(10, ['*'], 'createdPage');
        $deliveryTodayOrders = $dashboardOrders()
            ->whereDate('date_order', $today->toDateString())
            ->paginate(10, ['*'], 'deliveryPage');
        $assignedTodayOrders = $dashboardOrders()
            ->where(function ($query) use ($today, $tomorrow) {
                $query->where(function ($assignedAt) use ($today, $tomorrow) {
                    $assignedAt->where('assigned_at', '>=', $today)->where('assigned_at', '<', $tomorrow);
                })->orWhere(function ($legacy) use ($today, $tomorrow) {
                    $legacy->whereNull('assigned_at')->where('status_order', true)
                        ->where('updated_at', '>=', $today)->where('updated_at', '<', $tomorrow);
                });
            })->paginate(10, ['*'], 'assignedPage');
        $overdueOrders = $dashboardOrders()
            ->where('status', 'ordered')->whereNotNull('date_order')
            ->where('date_order', '<', $today->toDateString())
            ->paginate(10, ['*'], 'overduePage');

        $historyOrdersQuery = Order::with(['costumer', 'user'])->where('brouillon', 1)
            ->when($search !== '', $applySearch)
            ->when($wholesaleOnly, fn ($query) => $query->where('is_wholesale', true))
            ->when($ownWholesaleOnly, fn ($query) => $query->where('created_user', Auth::id()));
        switch ($filter) {
            case 'today':
                $historyOrdersQuery->where('created_at', '>=', $today)->where('created_at', '<', $tomorrow);
                break;
            case 'week':
                $historyOrdersQuery->whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
                break;
            case 'month':
                $historyOrdersQuery->whereMonth('created_at', Carbon::now()->month)->whereYear('created_at', Carbon::now()->year);
                break;
            case 'year':
                $historyOrdersQuery->whereYear('created_at', Carbon::now()->year);
                break;
        }
        $historyOrders = $historyOrdersQuery->latest()->paginate(10, ['*'], 'historyPage')->appends(['filter' => $filter, 'ordersTab' => 'history']);

        return view('orders.index', compact(
            'createdTodayOrders', 'deliveryTodayOrders', 'assignedTodayOrders',
            'overdueOrders', 'historyOrders', 'filter'
        ))->with('search', $search);
    }

    public function addnewproduct(Request $request, $id)
    {

        $Orders = Order::with(['costumer', 'user', 'createduser', 'transportCompany', 'deliveryPhotos.user', 'orderItems.product'])->findOrfail($id);

        $Orders->orderItems()->save([
            'product_id',
            'price',
            'quantity',
            'high_price',
        ]);
    }

    public function show($id)
    {

        $Orders = Order::with('user:id,name,user_type,country_code')->findOrFail($id);
        $this->authorizeWholesalerOrder($Orders);
        if (Auth::user()?->user_type === User::ROLE_PARTNER) {
            abort_unless((int) $Orders->partner_id === (int) Auth::id() || (int) $Orders->created_user === (int) Auth::id(), 404);
        }
        $countryCode = $this->orderCountryCode($Orders);
        $livreurs = User::query()->where('user_type', User::ROLE_LIVREUR)
            ->where('active', true)
            ->where(function ($eligible) use ($countryCode) {
                $eligible->whereNull('country_code')
                    ->orWhereRaw("TRIM(COALESCE(country_code, '')) = ''")
                    ->orWhereRaw('UPPER(TRIM(country_code)) = ?', [$countryCode]);
            })
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'country_code']);

        // $Orders->orderItems()->save([
        //     'product_id',
        //     'price',
        //     'quantity',
        //     'high_price',
        // ]);

        return view('orders.show', compact('Orders', 'livreurs'));
    }

    public function updatePayment(Request $request, string $id)
    {
        $order = Order::findOrFail($id);
        $this->authorizeWholesalerOrder($order);
        $amountDue = (float) ($order->montant ?? ((float) $order->total + (float) $order->tax));
        $validated = $request->validate([
            'paid_amount' => ['required', 'integer', 'min:0', 'max:'.$amountDue],
        ], [
            'paid_amount.max' => 'Le montant déjà payé ne peut pas dépasser le total de la commande.',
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

        return redirect()->back()->with('success', 'Le paiement de la commande a été enregistré.');
    }

    public function change_order_status(Request $request, $id, StockDeliveryService $stockDelivery)
    {
        $request->validate(['status' => ['required', 'in:ordered,waiting,delivered,canceled']]);

        $orders = Order::findOrfail($id);
        $this->authorizeWholesalerOrder($orders);

        if ($orders) {
            if ($request->status == 'canceled') {
                $request->validate(
                    ['motif' => 'required'],
                    ['motif.required' => 'Entrer le motif d\'annulation.']
                );

                app(\App\Services\FinanceOrderCashIntegrationService::class)
                    ->refundCashForCanceledOrder($orders, $request->user());

                $orders->status = $request->status;
                $orders->motif = $request->motif;
                $orders->user_id = Auth::user()->id;
                $orders->status_order = false;
                $orders->take = false;
                $this->RemoveCommission($orders);
                $this->RemoveEpargne($orders);
                $this->RemoveFond($orders);
                $this->RemovePub($orders);
                $this->RemoveImprevue($orders);
                $orders->save();

                return redirect()->back()->with('success', 'commande annuler');
            } elseif ($request->status === 'waiting') {
                abort_unless($orders->status === 'ordered', 409, 'Seule une commande en cours peut être mise en attente.');
                $data = $request->validate(['motif' => ['nullable', 'string', 'max:500']]);
                $orders->delivery_waiting = true;
                $orders->motif = filled($data['motif'] ?? null) ? trim($data['motif']) : null;
                $orders->save();

                return redirect()->back()->with('success', 'Livraison mise en attente à la demande de la cliente.');
            } elseif ($request->status == 'ordered') {
                $orders->status = $request->status;
                $orders->delivery_waiting = false;
                $orders->motif = null;
                $orders->save();

                return redirect()->back()->with('success', 'commande remise en cours');
            } elseif ($request->status == 'delivered') {
                $order = Order::with('orderItems')->findOrFail($orders->id);
                if (! $stockDelivery->deliver($order, (int) Auth::id())) {
                    return redirect()->back()->with('success', 'Cette commande a déjà été validée comme livrée.');
                }

                $orders->status = $request->status;
                $orders->user_id = Auth::user()->id;
                $orders->status_order = false;
                $orders->take = false;

                $this->commission($order);

                $this->CalculCommissions($order);

                $this->CalculImprevu($order);
                $this->CalculTauxEpargne($order);
                $this->CalculTauxFond($order);
                $this->CalculTauxPub($order);
                $this->processCommissions($order);

                $orders->save();

                return redirect()->back()->with('success', 'commande valider');
            }
        } else {
            return redirect()->back()->with('success', 'error');
        }
    }

    public function refresh_order(Request $request, $id)
    {
        $validated = $request->validate([
            'user_take' => 'nullable|integer|exists:users,id',
            'time' => 'nullable|date_format:H:i',
        ]);

        $orders = Order::findOrfail($id);
        $this->authorizeWholesalerOrder($orders);
        if (! empty($validated['user_take'])) {
            $courier = User::query()->whereKey($validated['user_take'])
                ->where('user_type', User::ROLE_LIVREUR)
                ->where('active', true)
                ->where(function ($eligible) use ($orders) {
                    $eligible->whereNull('country_code')
                        ->orWhereRaw("TRIM(COALESCE(country_code, '')) = ''")
                        ->orWhereRaw('UPPER(TRIM(country_code)) = ?', [$this->orderCountryCode($orders)]);
                })
                ->exists();
            if (! $courier) {
                return redirect()->back()->withErrors([
                    'user_take' => 'Choisis un livreur actif sans pays défini ou rattaché au pays de cette commande.',
                ])->withInput();
            }
        }
        if ($orders->status_order == 0 || $orders->status_order == 1) {
            $orders->status_order = true;
            $orders->status = 'ordered';
            $orders->delivery_waiting = false;
            $orders->motif = null;
            $orders->take = true;
            $orders->time = $validated['time'] ?? $orders->time;

            if (! empty($validated['user_take'])) {
                $orders->user_id = $validated['user_take'];
                $orders->assigned_at = now();
            }

            $orders->save();

            $livreur = $orders->user_id ? User::find($orders->user_id) : null;
            if ($livreur && filter_var($livreur->email, FILTER_VALIDATE_EMAIL)) {
                try {
                    Mail::to($livreur->email)->send(new TenaCos($orders));
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error("Erreur d'envoi email livreur : ".$e->getMessage());
                }
            }

            return redirect()->back()->with('success', 'commande relancé');
        }

        return redirect()->back()->with('success', 'commande déjà en cours');
    }

    public function updateDeliveryAddress(Request $request, Order $order)
    {
        $this->authorizeWholesalerOrder($order);
        $data = $request->validate([
            'delivery_address' => ['required', 'string', 'max:1000'],
            'delivery_phone' => ['nullable', 'string', 'max:50'],
            'delivery_location_url' => ['nullable', 'url', 'max:2048'],
        ], [
            'delivery_address.required' => 'Saisis l’adresse de livraison.',
            'delivery_address.max' => 'L’adresse ne peut pas dépasser 1000 caractères.',
            'delivery_phone.max' => 'Le numéro de livraison ne peut pas dépasser 50 caractères.',
        ]);

        $deliveryPhone = trim((string) ($data['delivery_phone'] ?? ''));
        $order->update([
            'delivery_address' => trim($data['delivery_address']),
            'delivery_phone' => $deliveryPhone !== '' ? $deliveryPhone : null,
            'delivery_location_url' => filled($data['delivery_location_url'] ?? null) ? trim($data['delivery_location_url']) : null,
        ]);

        return redirect()->back()->with('success', 'Adresse et téléphone de livraison de la commande mis à jour.');
    }

    private function orderCountryCode(Order $order): string
    {
        $order->loadMissing('user:id,user_type,country_code');
        $countryCode = strtoupper(trim((string) (
            $order->country_code
            ?: $order->shipping_country
            ?: ($order->user?->user_type === User::ROLE_LIVREUR ? $order->user->country_code : null)
            ?: config('services.fedapay.country_code', 'TG')
        )));

        return in_array($countryCode, array_keys(WestAfricaShippingCatalog::countries()), true)
            ? $countryCode
            : strtoupper((string) config('services.fedapay.country_code', 'TG'));
    }

    public function delete($id)
    {
        $order = Order::findOrFail($id);
        $this->authorizeWholesalerOrder($order);
        $order->delete();

        return redirect()->back()->with('success', 'Commande supprimer');
    }

    public function deleteCancelled($id)
    {
        $orderCode = DB::transaction(function () use ($id): string {
            $order = Order::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless($order->status === 'canceled' || $order->partner_order_status === 'canceled', 409,
                'Seule une commande déjà annulée peut être supprimée depuis cette liste.');

            $code = $order->code ?: 'Commande #'.$order->id;
            $order->delete();

            return $code;
        });

        return redirect()->route('order-cancel-list')->with('success', $orderCode.' a été supprimée.');
    }

    public function edit_hours_order(Request $request, $id)
    {
        $isPartner = $request->user()?->user_type === User::ROLE_PARTNER;
        $validated = $request->validate([
            'time' => ['required', 'date_format:H:i'],
            'date_order' => $isPartner
                ? ['required', 'date_format:Y-m-d', 'after_or_equal:today']
                : ['nullable', 'date_format:Y-m-d'],
        ], [
            'time.required' => 'Choisis une heure de livraison.',
            'time.date_format' => 'Saisis une heure valide au format HH:MM.',
            'date_order.required' => 'Choisis une nouvelle date de livraison.',
            'date_order.after_or_equal' => 'La date de livraison doit être aujourd’hui ou plus tard.',
        ]);

        $order = Order::findOrFail($id);
        $this->authorizeWholesalerOrder($order);
        if ($isPartner) {
            abort_unless((int) $order->partner_id === (int) $request->user()->id || (int) $order->created_user === (int) $request->user()->id, 404);
            $order->date_order = $validated['date_order'];
        } elseif (! empty($validated['date_order'])) {
            $order->date_order = $validated['date_order'];
        }
        $order->time = $validated['time'];
        $order->save();

        return redirect()->back()->with('success', 'Heure de livraison mise à jour.');
    }

    private function authorizeWholesalerOrder(Order $order): void
    {
        $user = Auth::user();
        if ($user?->user_type === User::ROLE_WHOLESALER) {
            abort_unless((int) $order->created_user === (int) $user->id && (bool) $order->is_wholesale, 404);
        }
        if ($user?->hasWholesaleAccess() && ! $order->is_wholesale) {
            abort(404);
        }
    }

    public function updateProdSale($prod_id, $newQty)
    {
        $prod = Product::where('id', $prod_id)->first();
        if ($prod) {
            $qty_init = $prod->qt_initial;
            $qts_sell = $prod->qts_sell;

            $qty_init -= $newQty;
            //dd($qty_init);
            $prod->qt_initial = $qty_init;
            $qts_sell += intval($newQty);
            $prod->qts_sell = $qts_sell;
            $bnvendu = ($prod->price - $prod->price_market) * $qts_sell;
            $prod->benefice = $bnvendu;
            //dd($prod->qts_sell);
            $prod->update();

            return true; //$prod->qt_initial;
        } else {
            return false;
        }
    }

    public function check_type($id)
    {

        $order = Order::findOrFail($id);
        if ($order->type === 'PR') {
            $order->type = 'PU';
        } elseif ($order->type === 'PU') {
            $order->type = 'PR';
        } else {
            return back()->with('error', 'Le type de cette commande ne peut pas être modifié.');
        }
        $order->save();

        return back();
    }

    public function reporte_order(Request $request, $id)
    {
        $orders = Order::findOrfail($id);

        if ($orders) {
            // code...
            if ($orders->status_order == 0 || $orders->status_order == 1) {
                $orders->status_order = true;
                $orders->user_id = $request->user_report;
                $orders->assigned_at = now();
                $orders->status = 'ordered';
                $orders->delivery_waiting = false;
                $orders->motif = null;
                $orders->time = $request->time;
                $orders->created_at = $request->date_report;
                $orders->take = true;
                $orders->save();

                return redirect()->back()->with('success', "Commande  programmée sur $request->date_report à $request->time ");
            } else {
                // code...
                return redirect()->back()->with('success', 'Erreur de la reprogrammation');
            }
        }
    }

    public function order_cancel_list(Request $request)
    {
        $isCourier = $request->user()?->user_type === User::ROLE_LIVREUR;
        $request->user()?->unreadNotifications()
            ->whereIn('type', $isCourier
                ? [\App\Notifications\CourierCancellationDecisionNotification::class]
                : [\App\Notifications\CanceledOrderNotification::class, \App\Notifications\CourierCancellationRequestNotification::class])
            ->update(['read_at' => now()]);

        $pendingCancellationRequests = \App\Models\CourierOrderCancellationRequest::query()
            ->with(['order.costumer', 'order.orderItems.product', 'courier'])
            ->where('status', 'pending')
            ->when($isCourier, fn ($query) => $query->where('courier_id', $request->user()->id))
            ->latest()->paginate(15, ['*'], 'requests_page')->withQueryString();

        $orders = Order::query()
            ->with(['costumer', 'user', 'latestCancellationRequest.courier', 'createduser', 'partner', 'orderItems.product', 'payments'])
            ->where(fn ($query) => $query->where('status', 'canceled')->orWhere('partner_order_status', 'canceled'))
            ->when($isCourier, fn ($query) => $query->whereIn('id', \App\Models\CourierOrderCancellationRequest::query()
                ->select('order_id')->where('courier_id', $request->user()->id)->where('request_type', 'cancellation')->where('status', 'approved')))
            ->latest('canceled_at')
            ->latest('updated_at')
            ->paginate(25)
            ->withQueryString();

        return view('orders.order_canceled', compact('orders', 'pendingCancellationRequests'));
    }

    public function order_report_list()
    {
        $orders = Order::whereDate('created_at', '>', Carbon::today())
            ->where('status', 'ordered')->get();

        return view('orders.order_report_list', compact('orders'));
    }

    public function ordered_list()
    {
        $livreurs = User::where('user_type', 'LVS')->get();

        $orders = Order::whereDate('created_at', '<', Carbon::today())
            ->where('status', 'ordered')->get();

        return view('orders.ordered_list', compact('orders', 'livreurs'));
    }

    public function refresh_specific_order(Request $request, $id)
    {

        $orders = Order::findOrfail($id);
        $this->authorizeWholesalerOrder($orders);

        if ($orders) {
            // code...
            if ($orders->status_order == 0 || $orders->status_order == 1) {
                $orders->status_order = false;
                $orders->user_id = null;
                $orders->status = 'ordered';
                $orders->time = $request->time;
                $orders->take = false;
                $orders->created_at = Carbon::now();
                $orders->save();

                return redirect()->back()->with('success', 'Succès');
            } else {
                // code...
                return redirect()->back()->with('success', 'Erreur de la reprogrammation');
            }
        }
    }

    public function trie_order_parther(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $created_user = $request->input('costumer_id');

        $orders = Order::whereBetween('delivered_at', [$startDate.' 00:00:00', $endDate.' 23:59:59'])
            ->where('status', 'delivered')
            ->where('costumer_id', $created_user)
            ->get();

        $users = User::where('user_type', 'PT')->get();

        return view('orders.order_parthner_trie', compact('orders', 'users'));
    }

    public function order_repport(Request $request)
    {

        $orders = Order::whereYear('delivered_at', $request->year)
            ->where('status', 'delivered')
            ->get();

        return view('orders.order_repport', compact('orders'));
    }

    public function countDeliveriesByDay()
    {
        $startOfWeek = Carbon::now()->startOfWeek(); // Début de la semaine (Lundi)
        $endOfWeek = Carbon::now()->endOfWeek();
        $query = DB::table('orders')
            ->join('users', function ($join) {
                $join->whereRaw('orders.user_id = CAST(users.id AS CHAR)');
            })
            ->select(
                'users.id',
                'users.name',
                DB::raw('DAYNAME(orders.delivered_at) as day'), // Jour de la livraison
                DB::raw('COUNT(orders.id) as delivered_count') // Nombre de commandes livrées par jour
            )
            ->where('users.user_type', '=', 'LVS')->where('users.active', true) // Filtrer les utilisateurs de type LVS
            ->where('orders.status', '=', 'delivered')
            ->whereBetween('orders.delivered_at', [$startOfWeek, $endOfWeek])  // Filtrer les commandes livrées
            ->groupBy('users.id', 'users.name', 'day'); // Grouper par utilisateur et jour

        $this->scopeDeliveryRankingToCountry($query);

        $results = $query->get();

        return $results;
    }

    public function countTotalDeliveries()
    {
        $startOfWeek = Carbon::now()->startOfWeek(); // Début de la semaine (lundi)
        $endOfWeek = Carbon::now()->endOfWeek();    // Fin de la semaine (dimanche)

        $query = DB::table('orders')
            ->join('users', function ($join) {
                $join->whereRaw('orders.user_id = CAST(users.id AS CHAR)');
            })
            ->select(
                'users.id',
                'users.name',
                DB::raw('COUNT(orders.id) as total_deliveries') // Total des livraisons par utilisateur
            )
            ->where('users.user_type', '=', 'LVS')->where('users.active', true) // Filtrer les utilisateurs de type LVS
            ->where('orders.status', '=', 'delivered') // Filtrer les commandes livrées
            ->whereBetween('orders.delivered_at', [$startOfWeek, $endOfWeek]) // Filtrer les commandes de la semaine en cours
            ->groupBy('users.id', 'users.name') // Grouper par utilisateur
            ->orderByDesc('total_deliveries'); // Trier par total décroissant

        $this->scopeDeliveryRankingToCountry($query);

        return $query->get();
    }

    private function deliveryRankingCountryCode(): ?string
    {
        $viewer = auth()->user();
        $adminCanChooseAll = in_array($viewer?->user_type, ['ADMINUSER', 'MNG'], true);

        if ($viewer?->user_type === 'PT') {
            $countryCode = strtoupper(trim((string) $viewer->country_code));

            return in_array($countryCode, array_keys(WestAfricaShippingCatalog::countries()), true)
                ? $countryCode
                : '___NONE___';
        }

        $requestedCountry = strtoupper(trim((string) request()->query('country_code', '')));
        if ($adminCanChooseAll && $requestedCountry === 'ALL') {
            return null;
        }

        if ($adminCanChooseAll && in_array($requestedCountry, array_keys(WestAfricaShippingCatalog::countries()), true)) {
            return $requestedCountry;
        }

        $viewerCountry = strtoupper(trim((string) ($viewer?->country_code ?: config('services.fedapay.country_code', 'TG'))));

        return in_array($viewerCountry, array_keys(WestAfricaShippingCatalog::countries()), true)
            ? $viewerCountry
            : '___NONE___';
    }

    private function scopeDeliveryRankingToCountry($query): void
    {
        $countryCode = $this->deliveryRankingCountryCode();
        if ($countryCode !== null) {
            // Couriers created before countries existed have no country code:
            // they belong to the default operating country.
            $defaultCountry = strtoupper((string) config('services.fedapay.country_code', 'TG'));
            $query->where(function ($scope) use ($countryCode, $defaultCountry) {
                $scope->where('users.country_code', $countryCode);
                if ($countryCode === $defaultCountry) {
                    $scope->orWhereNull('users.country_code')->orWhere('users.country_code', '');
                }
            });
        }
    }

    public function formatDeliveriesByDay()
    {
        $dailyData = $this->countDeliveriesByDay();
        $totalData = $this->countTotalDeliveries();

        $formatted = [];

        // Ajout des données totales
        foreach ($totalData as $total) {
            $formatted[$total->id] = [
                'name' => $total->name,
                'total_deliveries' => $total->total_deliveries,
                'days' => [],
            ];
        }

        // Ajout des livraisons par jour
        foreach ($dailyData as $item) {
            $formatted[$item->id]['days'][$item->day] = $item->delivered_count;
        }

        // Compléter les jours manquants avec des valeurs par défaut
        foreach ($formatted as &$user) {
            foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as $day) {
                $user['days'][$day] = $user['days'][$day] ?? 0;
            }
        }

        return $formatted;
    }

    public function showDeliveries()
    {
        $formatted = $this->formatDeliveriesByDay();
        $selectedCountry = $this->deliveryRankingCountryCode();
        $canSelectDeliveryCountry = in_array(auth()->user()?->user_type, ['ADMINUSER', 'MNG'], true);
        $countryOptions = WestAfricaShippingCatalog::countries();

        $currentYear = (int) now()->year;
        $yearOptions = range($currentYear, 2025);
        $canSelectYear = auth()->user()?->user_type !== User::ROLE_LIVREUR;
        $selectedYear = $canSelectYear ? (int) request()->query('year', $currentYear) : $currentYear;
        if (! in_array($selectedYear, $yearOptions, true)) {
            $selectedYear = $currentYear;
        }
        $annualRanking = $this->annualCourierRanking($selectedYear);
        $viewerId = (int) auth()->id();

        // Full ranking table: 10 couriers per page. A courier opening the page
        // without choosing a page lands directly on the page showing their rank.
        $perPage = 10;
        $defaultPage = 1;
        $viewerIndex = $annualRanking->search(fn ($row) => (int) $row->id === $viewerId);
        if ($viewerIndex !== false) {
            $defaultPage = intdiv($viewerIndex, $perPage) + 1;
        }
        $lastPage = max(1, (int) ceil($annualRanking->count() / $perPage));
        $page = min($lastPage, max(1, (int) request()->query('rang_page', $defaultPage)));
        $rankingPage = new \Illuminate\Pagination\LengthAwarePaginator(
            $annualRanking->forPage($page, $perPage)->values(),
            $annualRanking->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'pageName' => 'rang_page']
        );
        $rankingPage->withQueryString()->fragment('classement-complet');

        return view('orders.deliveries', compact(
            'formatted', 'selectedCountry', 'canSelectDeliveryCountry', 'countryOptions',
            'yearOptions', 'selectedYear', 'canSelectYear', 'annualRanking', 'rankingPage', 'viewerId'
        ));
    }

    /**
     * Annual ranking of active couriers. Order: delivered orders, then
     * delivered units, then active days.
     */
    private function annualCourierRanking(int $year)
    {
        $units = DB::table('order_items')->select('order_id', DB::raw('SUM(quantity) as units'))->groupBy('order_id');

        $query = DB::table('orders')
            ->join('users', function ($join) {
                $join->whereRaw('orders.user_id = CAST(users.id AS CHAR)');
            })
            ->leftJoinSub($units, 'item_units', 'item_units.order_id', '=', 'orders.id')
            ->select(
                'users.id',
                'users.name',
                'users.active',
                DB::raw('COUNT(orders.id) as total_deliveries'),
                DB::raw('COALESCE(SUM(item_units.units), 0) as total_units'),
                DB::raw('COUNT(DISTINCT DATE(orders.delivered_at)) as active_days'),
                DB::raw('MAX(orders.delivered_at) as last_delivery_at')
            )
            ->where('users.user_type', User::ROLE_LIVREUR)
            ->where('users.active', true)
            ->where('orders.status', 'delivered')
            ->whereNotNull('orders.delivered_at')
            ->whereBetween('orders.delivered_at', [
                Carbon::create($year, 1, 1)->startOfDay(),
                Carbon::create($year, 12, 31)->endOfDay(),
            ])
            ->groupBy('users.id', 'users.name', 'users.active')
            ->orderByDesc('total_deliveries')
            ->orderByDesc('total_units')
            ->orderByDesc('active_days');

        $this->scopeDeliveryRankingToCountry($query);

        return $query->get()->values()->map(function ($row, $index) {
            $row->rank = $index + 1;
            $row->total_deliveries = (int) $row->total_deliveries;
            $row->total_units = (int) $row->total_units;
            $row->active_days = (int) $row->active_days;
            $row->average_per_day = $row->active_days > 0 ? round($row->total_deliveries / $row->active_days, 1) : 0;

            return $row;
        })->values();
    }

    public function OrderFilter()
    {

        return view('orders.filter');
    }

    public function annualRanking($year = null)
    {
        $year = $year ?? now()->year;

        return DB::table('orders')
            ->join('users', function ($join) {
                $join->whereRaw('orders.user_id = CAST(users.id AS CHAR)');
            })
            ->select(
                'users.id',
                'users.name',
                DB::raw('COUNT(orders.id) as total_deliveries'),
                DB::raw('SUM(orders.tax) as total_revenue')
            )
            ->where('users.user_type', 'LVS')
            ->where('orders.status', 'delivered')
            ->whereYear('orders.delivered_at', $year)
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('total_deliveries')
            ->orderByDesc('total_revenue')
            ->get();
    }

    public function ranking(Request $request)
    {
        // The annual ranking now lives on the redesigned courier ranking page.
        return redirect()->route('show-deliveries', array_filter([
            'year' => $request->query('year'),
            'country_code' => $request->query('country_code'),
        ]));
    }
}
