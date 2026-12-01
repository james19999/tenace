<?php

namespace App\Http\Livewire\Orders;

use App\Models\Product;
use App\Models\User;
use Livewire\Component;
use App\Models\Orders\Order;
use App\Models\Orders\OrderItem;
use App\Services\ShopSalesLocationResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EditOrder extends Component
{

    public Order $order;

    public $items = [];

    public $tax = 0;
    public $remis = 0;

    public $subtotal = 0;
    public $total = 0;
    public $montant = 0;

    public $search = '';

    public $deliveryAddress = '';
    public $deliveryPhone = '';
    public $deliveryLocationUrl = '';

    public $products = [];
    public bool $relaunch = false;
    public $relaunchDate = '';
    public $relaunchTime = '';
    public $suggestedCourierName = null;
    public $suggestedCourierPhone = null;
    public $relaunchCourierId = null;
    public array $availableCouriers = [];


    public function mount(Order $order)
    {
        $this->relaunch = request()->boolean('relaunch');
        $this->authorizeOrder($order);
        if (! $this->relaunch && $order->status === 'delivered') {
            session()->flash('order_notice', 'Cette commande est déjà livrée. Tu peux consulter son détail dans l’historique ; ses articles ne sont plus modifiables.');
            $this->redirectRoute('order');
            return;
        }
        $this->order = $order;
        if ($this->relaunch) {
            $previousCourier = $order->latestCancellationRequest()->with('courier')->first()?->courier ?? $order->user;
            $this->suggestedCourierName = $previousCourier?->name;
            $this->suggestedCourierPhone = $previousCourier?->phone;
            $this->availableCouriers = User::query()->where('user_type', User::ROLE_LIVREUR)->where('active', true)
                ->orderBy('name')->get(['id', 'name', 'phone'])->map(fn (User $courier): array => [
                    'id' => (int) $courier->id, 'name' => $courier->name, 'phone' => $courier->phone,
                ])->all();
            if ($previousCourier && collect($this->availableCouriers)->contains(fn (array $courier): bool => $courier['id'] === (int) $previousCourier->id)) {
                $this->relaunchCourierId = (int) $previousCourier->id;
            }
        }
        $originalDeliveryDate = substr((string) ($order->date_order ?: now()->toDateString()), 0, 10);
        $this->relaunchDate = $this->relaunch && $originalDeliveryDate < today()->toDateString()
            ? today()->toDateString()
            : $originalDeliveryDate;
        $this->relaunchTime = (string) ($order->time ?: now()->format('H:i'));
        $this->deliveryAddress = (string) ($order->delivery_address ?: $order->costumer?->adresse ?: '');
        $this->deliveryPhone = (string) ($order->delivery_phone ?? '');
        $this->deliveryLocationUrl = (string) ($order->delivery_location_url ?? '');

        $this->tax = $order->tax;
        $this->remis = $order->remis;


        foreach ($order->orderItems as $item) {

            $this->items[] = [

                'id' => $item->id,

                'product_id' => $item->product_id,

                'name' => $item->product?->name ?? 'Produit supprimé',

                'price' => $item->price,

                'quantity' => $item->quantity,

                'high_price' => $item->high_price

            ];
        }


        $this->calcul();
    }



    /**
     * Recherche des produits
     */
    public function updatedSearch()
    {

        if(strlen($this->search) < 2){

            $this->products = [];

            return;
        }


        $salesLocationId = $this->salesLocationIdForOrder();
        $shopStock = DB::table('stock_movement_lines as sml')
            ->join('stock_movements as sm', 'sm.id', '=', 'sml.movement_id')
            ->where('sm.status', 'posted')->where('sml.location_id', $salesLocationId)
            ->select('sml.product_id')->selectRaw('SUM(sml.quantity_delta) as quantity')->groupBy('sml.product_id');
        $availableShopProductIds = $salesLocationId
            ? (clone $shopStock)->havingRaw('SUM(sml.quantity_delta) > 0')->pluck('sml.product_id')
            : collect();

        $this->products = Product::where(function($query){

                $query->where('name','like','%'.$this->search.'%')
                      ;

            })
            ->when($salesLocationId, fn ($query) => $query->whereIn('id', $availableShopProductIds),
                fn ($query) => $query->where('qt_initial','>',0))
            ->limit(10)
            ->get();

    }



    /**
     * Ajouter un produit
     */
    public function addProduct($id)
    {

        $product = Product::find($id);


        if(!$product){

            return;
        }

        foreach($this->items as &$item){


            if($item['product_id'] == $product->id){

                if ((int) $item['quantity'] >= $this->availableQuantityForOrder($product)) return;

                $item['quantity']++;
                $this->calcul();


                $this->search = '';

                $this->products = [];


                return;

            }

        }



        if ($this->availableQuantityForOrder($product) < 1) return;

        $this->items[] = [

            'id'=>null,

            'product_id'=>$product->id,

            'name'=>$product->name,

            'price'=>$this->newProductPrice($product->id, 1, (float) $product->price),

            'quantity'=>1,

            'high_price'=>$product->high_price ?? 0

        ];



        $this->calcul();


        $this->search = '';

        $this->products = [];

    }





    /**
     * Calcul des montants
     */
    public function calcul()
    {

        $this->subtotal = 0;


        foreach($this->items as &$item){

            $item['price'] = $this->newProductPrice((int) $item['product_id'], (int) $item['quantity'], (float) $item['price']);

            $this->subtotal +=
                $item['price'] * $item['quantity'];

        }
        unset($item);



        $this->total = $this->subtotal;



        if($this->remis > 0){

            $this->total -=
                ($this->subtotal * $this->remis) / 100;

        }



        $this->montant =
            $this->total + $this->tax;

    }





    /**
     * Augmenter quantité
     */
    public function increment($index)
    {

        $product = Product::find(
            $this->items[$index]['product_id']
        );


        if(!$product){

            return;

        }



        $available = $this->availableQuantityForOrder($product);
        if($this->items[$index]['quantity'] >= $available){

            return;

        }



        $this->items[$index]['quantity']++;


        $this->calcul();

    }





    /**
     * Diminuer quantité
     */
    public function decrement($index)
    {

        if($this->items[$index]['quantity'] > 1){


            $this->items[$index]['quantity']--;


            $this->calcul();

        }

    }





    /**
     * Supprimer produit
     */
    public function remove($index)
    {

        unset($this->items[$index]);


        $this->items = array_values($this->items);


        $this->calcul();

    }





    /**
     * Recalcul automatique
     */
    public function updated($property)
    {

        if(
            str_contains($property,'items')
            ||
            $property == 'tax'
            ||
            $property == 'remis'
        ){

            $this->calcul();

        }

    }





    /**
     * Sauvegarde commande
     */
    public function save()
    {
        $this->authorizeOrder($this->order);
        if (! $this->relaunch && $this->order->status === 'delivered') {
            session()->flash('order_notice', 'Cette commande est déjà livrée. Tu peux consulter son détail dans l’historique ; ses articles ne sont plus modifiables.');
            $this->redirectRoute('order');
            return;
        }
        $this->calcul();


        $this->validate([

            'tax'=>'required|numeric|min:0',

            'remis'=>'required|numeric|min:0|max:100',

            'items' => 'required|array|min:1',
            'deliveryAddress' => 'required|string|max:1000',
            'deliveryPhone' => 'nullable|string|max:50',
            'deliveryLocationUrl' => 'nullable|url|max:2048',
            'relaunchDate' => $this->relaunch ? 'required|date' : 'nullable|date',
            'relaunchTime' => $this->relaunch ? 'required|date_format:H:i' : 'nullable|date_format:H:i',
            'relaunchCourierId' => $this->relaunch ? ['required', 'integer'] : ['nullable'],

        ]);

        $relaunchCourier = null;
        if ($this->relaunch) {
            $relaunchCourier = User::query()->whereKey($this->relaunchCourierId)
                ->where('user_type', User::ROLE_LIVREUR)->where('active', true)->first();
            if (! $relaunchCourier) {
                throw ValidationException::withMessages(['relaunchCourierId' => 'Choisis un livreur actif pour réattribuer cette commande.']);
            }
        }

        if ($this->order->is_wholesale && ! collect($this->items)->contains(function (array $item): bool {
            $product = Product::query()->with('quantityPriceTiers')->find($item['product_id']);
            return $product && $product->quantityPriceTiers->contains(fn ($tier) => (int) $item['quantity'] >= $tier->min_quantity);
        })) throw ValidationException::withMessages(['items' => 'Aucun produit n’atteint le seuil grossiste configuré.']);

        foreach ($this->items as $item) {
            $product = Product::query()->find($item['product_id']);
            if ($product && (int) $item['quantity'] > $this->availableQuantityForOrder($product)) {
                throw ValidationException::withMessages(['items' => 'Stock insuffisant dans la boutique associée à cette commande pour « '.$product->name.' ».']);
            }
        }



        $saved = DB::transaction(function() use ($relaunchCourier){

            $this->order = Order::query()->lockForUpdate()->findOrFail($this->order->id);
            if (! $this->relaunch && $this->order->status === 'delivered') {
                return false;
            }
            if ($this->relaunch) {
                abort_unless($this->order->status === 'canceled' || $this->order->partner_order_status === 'canceled', 409,
                    'Cette commande n’est plus annulée. Actualise la page avant de la relancer.');
            }



            $this->order->update([


                'subtotal'=>$this->subtotal,

                'tax'=>$this->tax,

                'remis'=>$this->remis,

                'total'=>$this->total,

                'montant' => $this->montant,
                'delivery_address' => trim($this->deliveryAddress),
                'delivery_phone' => trim((string) $this->deliveryPhone) !== '' ? trim((string) $this->deliveryPhone) : null,
                'delivery_location_url' => trim((string) $this->deliveryLocationUrl) !== '' ? trim((string) $this->deliveryLocationUrl) : null,


            ]);

            if ($this->relaunch) {
                abort_unless($this->order->status === 'canceled' || $this->order->partner_order_status === 'canceled', 409,
                    'Cette commande n’est plus annulée. Actualise la page avant de la relancer.');
                $refundedAmount = (int) $this->order->payments()->where('status', 'refunded')->sum('amount');
                $this->order->status = 'ordered';
                $this->order->partner_order_status = $this->order->partner_id ? 'ready_for_courier' : $this->order->partner_order_status;
                $this->order->user_id = (string) $relaunchCourier->id;
                $this->order->status_order = true;
                $this->order->take = true;
                // `brouillon = 1` marque les commandes publiées dans la liste
                // de gestion et dans les vues de suivi du personnel.
                $this->order->brouillon = true;
                $this->order->delivery_waiting = false;
                $this->order->assigned_at = now();
                $this->order->courier_departed_at = null;
                $this->order->delivered_at = null;
                $this->order->paid_amount = max(0, (int) $this->order->paid_amount - $refundedAmount);
                $this->order->motif = null;
                $this->order->date_order = $this->relaunchDate;
                $this->order->time = $this->relaunchTime;
                $this->order->save();
            }




            // suppression ancienne composition

            $this->order->orderItems()->delete();




            // recréation

            foreach($this->items as $item){


                OrderItem::create([


                    'order_id'=>$this->order->id,

                    'product_id'=>$item['product_id'],

                    'price'=>$item['price'],

                    'quantity'=>$item['quantity'],

                    'high_price'=>$item['high_price']


                ]);

            }

            return true;
        });

        if (! $saved) {
            session()->flash('order_notice', 'Cette commande vient d’être livrée. Ses articles n’ont pas été modifiés.');
            $this->redirectRoute('order');
            return;
        }



        if ($this->relaunch) {
            return redirect()->route('order', ['ordersTab' => 'assigned'])->with('success', 'Commande modifiée, réattribuée et publiée à nouveau pour les livreurs.');
        }

        session()->flash('success', 'Commande modifiée avec succès');


    }

    private function newProductPrice(int $productId, int $quantity, float $fallback): float
    {
        if (! $this->order->is_wholesale) return $fallback;
        $product = Product::query()->with('quantityPriceTiers')->find($productId);
        return $product ? $product->unitPriceForQuantity($quantity) : $fallback;
    }

    private function salesLocationIdForOrder(): ?int
    {
        return app(ShopSalesLocationResolver::class)->forOrder($this->order)?->id;
    }

    private function availableQuantityForOrder(Product $product): float
    {
        $locationId = $this->salesLocationIdForOrder();
        if (! $locationId) return $this->order->is_wholesale ? 0 : (float) $product->qt_initial;
        return (float) DB::table('stock_movement_lines as sml')->join('stock_movements as sm', 'sm.id', '=', 'sml.movement_id')
            ->where('sm.status', 'posted')->where('sml.location_id', $locationId)->where('sml.product_id', $product->id)->sum('sml.quantity_delta');
    }

    private function authorizeOrder(Order $order): void
    {
        abort_unless(auth()->check() && in_array(auth()->user()->user_type, ['ADMINUSER', 'MNG', 'SCR', 'VDS', 'PT', 'CSA', 'CALLCENTER'], true), 403);
        if ($this->relaunch) {
            abort_unless($order->status === 'canceled' || $order->partner_order_status === 'canceled', 409,
                'Seules les commandes annulées peuvent être relancées.');
        }
    }




    public function render()
    {

        return view('livewire.orders.edit-order')->extends('layouts.admin')
            ->section('content');

    }

}
