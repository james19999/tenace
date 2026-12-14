<?php

namespace App\Http\Controllers\Api;

use App\Traits\MyTrait;
use Carbon\Carbon;
use App\Models\User;
use App\Models\Product;
use App\Models\Orders\Order;
use App\Models\CourierOrderCancellationRequest;
use App\Notifications\CourierCancellationRequestNotification;
use App\Notifications\CourierCancellationDecisionNotification;
use App\Services\StockDeliveryService;
use App\Services\CourierWaitingRequestService;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApiController extends Controller
{
    use MyTrait;
    //login système

    // public function login (Request $request) {

    //    try {
    //      $validator=Validator::make($request->all(),[
    //           'email'=>'required|email',
    //           'password'=>'required',
    //      ]);

    //       if ($validator->fails()) {
    //         # code...
    //         return Response::json([
    //              'status'=>false,
    //              'message'=>$validator->getMessageBag()
    //         ]);
    //       } else {
    //         # code...

    //     $user = User::where('email', $request->email)
    //                       ->
    //                       where('active',true)
    //                        ->first();

    //     if (! $user || ! Hash::check($request->password, $user->password)) {
    //         throw ValidationException::withMessages([
    //             'email' => ['The provided credentials are incorrect.'],
    //         ]);
    //     }

    //      $token= $user->createToken($request->password)->plainTextToken;
    //      return Response::json([
    //         'token'=>$token,
    //         'user'=>$user,
    //         'status'=>true,
    //      ]);
    //       }

    //    } catch (\Throwable $th) {
    //     //throw $th;
    //     return Response::json(['message'=>$th->getMessage()]);
    //    }
    // }

    public  function logout_user(Request $request){
        $logout=  $request->user()->currentAccessToken()->delete();

        try {
                if($logout){
                    return Response::json([
                        'status'=>true,
                        "message"=>"success"
                    ]);

                }else{
                    return Response::json([
                        'status'=>false,
                        "message"=>"errors"
                ]);
                }
        } catch (\Throwable $th) {
            return Response::json([
                'status'=>false,
                "message"=>"$th"
        ]);
        }

     }

    //end login système

    //ORDER Manage
     public function get_order_livrable(){
        try {
            //code...
            $orders=Order::where('status_order',0)
            ->where('status','ordered')
            ->latest()
            ->whereDate('created_at',Carbon::today())
            ->where(fn ($query) => $query->whereNull('date_order')->orWhereDate('date_order', '<=', Carbon::today()->toDateString()))
            ->where('brouillon',1)
            ->where('type','PU')
            ->with(['costumer','user' ,'orderItems.product'])
            ->get();
            // Commandes pas encore prises : le numéro du client reste caché au livreur.
            $orders->each(fn ($order) => $this->hideCustomerPhoneFromCourier($order));
          return Response::json(['status'=>true,'order'=>$orders]);
        } catch (\Throwable $th) {
            //throw $th;
            return Response::json(['status'=>false, $th->getMessage()]);

        }
     }

     private function hideCustomerPhoneFromCourier(Order $order): void
     {
        if (auth()->user()?->user_type !== \App\Models\User::ROLE_LIVREUR) {
            return;
        }
        $order->makeHidden(['delivery_phone']);
        $order->costumer?->makeHidden(['phone', 'phone2', 'whatsapp', 'telephone']);
     }

     public function order_detail($id){
        try {
            // Retrieve the order with its associated order items and products
            $order = Order::with(['orderItems.product'])->findOrFail($id);
            if ((string) $order->user_id !== (string) auth()->id()) {
                $this->hideCustomerPhoneFromCourier($order);
            }

            // Extract the product details from the order items
            $products = $order->orderItems->map(function ($orderItem) {
                return [
                    'product_id' => $orderItem->product->id,
                    'product_name' => $orderItem->product->name,
                    'price' => $orderItem->price,
                    'quantity' => $orderItem->quantity,
                ];
            });

            return response()->json(['status' => true, 'order' => $order, 'products' => $products]);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'error' => $e->getMessage()]);
        }
     }



     public function check_livraison_take($id){
        abort_unless(Auth::user()?->user_type === User::ROLE_LIVREUR, 403);
        $result = DB::transaction(function () use ($id): string {
            User::query()->whereKey(Auth::id())->lockForUpdate()->firstOrFail();
            $order = Order::query()->lockForUpdate()->findOrFail($id);
            if ($order->take || $order->status_order || filled($order->user_id) || $order->status !== 'ordered') {
                return 'taken';
            }
            if ($order->date_order && Carbon::parse($order->date_order)->startOfDay()->gt(Carbon::today())) {
                return 'scheduled';
            }

            $hasDeliveryInProgress = Order::query()->where('user_id', (string) Auth::id())
                ->where('status', 'ordered')
                ->where(fn ($query) => $query->whereNull('date_order')->orWhereDate('date_order', '<=', Carbon::today()->toDateString()))
                ->exists();
            if ($hasDeliveryInProgress) {
                return 'busy';
            }

            $order->user_id = (string) Auth::id();
            $order->assigned_at = now();
            $order->status_order = true;
            $order->take = true;
            $order->save();

            return 'assigned';
        });

        if ($result === 'busy') {
            return Response::json(['status' => false, 'messages' => 'Tu as déjà une commande en cours ou en attente. Termine-la ou attends la décision du responsable avant d’en prendre une autre.'], 409);
        }
        if ($result === 'taken') {
            return Response::json(['status' => false, 'messages' => 'Cette commande a déjà été prise.'], 409);
        }
        if ($result === 'scheduled') {
            return Response::json(['status' => false, 'messages' => 'Cette commande est planifiée pour une date ultérieure. Elle pourra être prise à partir du jour prévu.'], 409);
        }

        return Response::json(['status' => true, 'messages' => 'Commande ajoutée.']);

      }

      public function auth_user_livrable(){
          try {
            //code...
            $orders =Order::where('user_id',Auth::user()->id)
            ->where('status_order',true)
            ->whereDate('created_at',Carbon::today())
            ->where(fn ($query) => $query->whereNull('date_order')->orWhereDate('date_order', '<=', Carbon::today()->toDateString()))
            ->with(['costumer','user' ,'orderItems.product'])
            ->get();
             return Response::json(['status'=>true,'orders'=>$orders]);
          } catch (\Throwable $th) {
            //throw $th;
          }
      }


      public function auth_user_livrable_list(){
        try {
          //code...
          $orders =Order::where('user_id',Auth::user()->id)
          ->where('status','delivered')
          ->where('type','PU')
          ->where('brouillon',1)
          ->whereDate('created_at',Carbon::today())
          ->with(['costumer','user' ,'orderItems.product'])
          ->get();
           return Response::json(['status'=>true,'orders'=>$orders]);
        } catch (\Throwable $th) {
          //throw $th;
        }
    }









      public function change_order_status_user(Request $request,$id, StockDeliveryService $stockDelivery){
          try {
            //code...
            $orders=Order::findOrfail($id);

             if($orders){
                 if ($request->status === 'waiting' && $request->user()?->user_type === User::ROLE_LIVREUR) {
                    $validator = Validator::make($request->all(), ['motif' => ['required', 'string', 'min:3', 'max:500']], [
                        'motif.required' => 'Indique pourquoi tu demandes la mise en attente de cette commande.',
                        'motif.min' => 'Le motif doit contenir au moins 3 caractères.',
                    ]);
                    if ($validator->fails()) {
                        return Response::json(['status' => false, 'messages' => $validator->errors()->first()], 422);
                    }
                    if ((string) $orders->user_id !== (string) $request->user()->id || $orders->status !== 'ordered') {
                        return Response::json(['status' => false, 'messages' => 'Cette commande n’est plus sous ta responsabilité.'], 409);
                    }
                    try {
                        $result = app(CourierWaitingRequestService::class)->submit($orders, $request->user(), (string) $request->input('motif'));
                    } catch (ValidationException $exception) {
                        return Response::json(['status' => false, 'messages' => $exception->errors()['motif'][0] ?? 'La demande ne peut pas être enregistrée.'], 409);
                    }
                    $waitingRequest = $result['request'];
                    if ($result['requires_review']) {
                        Notification::send(
                            User::query()->whereIn('user_type', User::ORDER_CANCELLATION_REVIEW_ROLES)->get(),
                            new CourierCancellationRequestNotification($waitingRequest)
                        );
                        return Response::json(['status' => true, 'messages' => 'Tu as déjà deux commandes en attente. Cette troisième demande a été envoyée au responsable; garde cette commande jusqu’à sa décision.']);
                    }
                    $request->user()->notify(new CourierCancellationDecisionNotification($waitingRequest));
                    return Response::json(['status' => true, 'messages' => 'Commande mise en attente automatiquement ('.$result['waiting_count'].'/2 en attente). Tu peux prendre une autre commande.']);
                 }
                 if($request->status=="canceled"){
                    $validator=Validator::make($request->all(),['motif'=>'required'],
                    ['motif.required' => 'Entrer le motif d\'annulation.']);
                    if ($validator->fails()) {
                        return Response::json(['status' => false, 'messages' => $validator->errors()->first()], 422);
                    }

                    if ($request->user()?->user_type === User::ROLE_LIVREUR) {
                        if ((string) $orders->user_id !== (string) $request->user()->id || $orders->status !== 'ordered') {
                            return Response::json(['status' => false, 'messages' => 'Cette commande n’est plus sous ta responsabilité.'], 409);
                        }
                        $cancellationRequest = DB::transaction(function () use ($orders, $request): CourierOrderCancellationRequest {
                            $lockedOrder = Order::query()->whereKey($orders->id)->lockForUpdate()->firstOrFail();
                            if ((string) $lockedOrder->user_id !== (string) $request->user()->id || $lockedOrder->status !== 'ordered') {
                                abort(409, 'Cette commande n’est plus sous ta responsabilité.');
                            }
                            if (CourierOrderCancellationRequest::query()->where('order_id', $lockedOrder->id)->where('status', 'pending')->exists()) {
                                abort(409, 'Une demande d’annulation attend déjà la décision du responsable.');
                            }
                            return CourierOrderCancellationRequest::query()->create([
                                'order_id' => $lockedOrder->id,
                                'courier_id' => $request->user()->id,
                                'reason' => trim((string) $request->input('motif')),
                                'was_delivery_waiting' => (bool) $lockedOrder->delivery_waiting,
                                'status' => 'pending',
                            ]);
                        });
                        Notification::send(
                            User::query()->whereIn('user_type', User::ORDER_CANCELLATION_REVIEW_ROLES)->get(),
                            new CourierCancellationRequestNotification($cancellationRequest->load(['order', 'courier']))
                        );
                        return Response::json(['status' => true, 'messages' => 'Ta demande attend la validation du responsable. La commande reste sous ta responsabilité.']);
                    }

                    app(\App\Services\FinanceOrderCashIntegrationService::class)
                        ->refundCashForCanceledOrder($orders, $request->user());

                   $orders->status=$request->status;
                   $orders->motif=$request->motif;
                   $orders->user_id=Auth::user()->id;
                   $orders->status_order=false;
                   $orders->take=false;
                   $orders->save();
                  return Response::json(['status'=>true,'messages'=>'Commande annuler']);

                 }else if($request->status=="delivered"){
                    $order=Order::with('orderItems')->findOrFail($orders->id);
                    if (! $stockDelivery->deliver($order, (int) Auth::id())) {
                        return Response::json(['status'=>true,'messages'=>'Cette commande a déjà été validée comme livrée']);
                    }
                   $orders->status=$request->status;
                   $orders->user_id=Auth::user()->id;
                   $orders->status_order=false;
                   $orders->take=false;

                   $this->commission($order);

                   $this->CalculCommissions($order);
                   $this->CalculTauxPub($order);
                   $this->CalculImprevu($order);
                   $this->CalculTauxEpargne($order);
                   $this->CalculTauxFond($order);

                   $orders->save();
                  return Response::json(['status'=>true,'messages'=>'Commande valider']);

                 }

             }else{
                return Response::json(['status'=>false,'messages'=>'error']);


             }
          } catch (\Throwable $e) {
            //throw $th;
            return response()->json(['status' => false, 'error' => $e->getMessage()]);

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
    //end order




}
