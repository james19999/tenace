<?php

namespace App\Http\Controllers\Admins;

use Carbon\Carbon;
use App\Models\User;
use App\Models\Product;
use App\Models\Setting;
use App\Models\AppThemeSetting;
use App\Traits\MyTrait;
use App\Models\Expensive;
use App\Models\FinanceCashMovement;
use App\Models\FinanceExpenseRequest;
use App\Models\FinanceSupplierInvoice;
use App\Models\Orders\Order;
use App\Support\DashboardChart;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Builder;

class DashboarController extends Controller
{
    use MyTrait;
    public function setpassword(Request $request, $id){

        $user= User::findOrfail($id);

        $user->password=Hash::make($request->password);
        $user->save();

        return redirect()->back()->with('messages','Mot de passe  modifié avec succès');


    }
    public function dashboard () {

        $shopDailyPerformance = null;
        $shopDailyBonusMonthTotal = 0;
        $shopDailyBonusRequest = null;
        if (in_array(Auth::user()->user_type, [User::ROLE_MANAGER, User::ROLE_SECRETARY, User::ROLE_CALL_CENTER], true)) {
            $dailyBonusService = app(\App\Services\DailyShopPerformanceBonusService::class);
            $shopDailyPerformance = $dailyBonusService->employeeSnapshot(Auth::user(), now());
            $shopDailyBonusMonthTotal = (int) $dailyBonusService->employeeMonthHistory(Auth::user(), now())->sum('bonus_amount');
            $shopDailyBonusRequest = DB::table('employee_daily_bonus_requests')->where('employee_id', Auth::id())->whereDate('bonus_date', Carbon::today())->first();
        }

        $todayStart = Carbon::today();
        $tomorrow = $todayStart->copy()->addDay();
        $startOfWeek = Carbon::now()->startOfWeek();
        $startOfNextWeek = $startOfWeek->copy()->addWeek();
        $shopOrdersThisWeek = Order::where('delivered_at', '>=', $startOfWeek)
            ->where('delivered_at', '<', $startOfNextWeek)
            ->where('status', 'delivered')
            ->where('is_wholesale', false)
            ->sum('total');
        $wholesaleOrdersThisWeek = Order::where('delivered_at', '>=', $startOfWeek)
            ->where('delivered_at', '<', $startOfNextWeek)
            ->where('status', 'delivered')
            ->where('is_wholesale', true)
            ->sum('subtotal');
        $totalWholesaleOrdersThisWeek = $wholesaleOrdersThisWeek;
        $totalOrdersThisWeek = (float) $shopOrdersThisWeek;

        $dashboardOrders = fn () => Order::with(['costumer', 'user'])
            ->where('brouillon', 1)
            ->orderByDesc('assigned_at')
            ->orderByDesc('updated_at');

        $createdTodayOrders = $dashboardOrders()
            ->where('created_at', '>=', $todayStart)->where('created_at', '<', $tomorrow)
            ->paginate(10, ['*'], 'createdPage');

        $scheduledOrders = $dashboardOrders()
            ->where('status', 'ordered')
            ->whereNotNull('date_order')->whereDate('date_order', '>', $todayStart->toDateString())
            ->reorder()->orderBy('date_order')->orderBy('time')
            ->paginate(10, ['*'], 'scheduledPage');

        $deliveryTodayOrders = $dashboardOrders()
            ->where('date_order', $todayStart->toDateString())
            ->paginate(10, ['*'], 'deliveryPage');

        $assignedTodayOrders = $dashboardOrders()
            ->where(function ($query) use ($todayStart, $tomorrow) {
                $query->where(function ($assignedAt) use ($todayStart, $tomorrow) {
                    $assignedAt->where('assigned_at', '>=', $todayStart)->where('assigned_at', '<', $tomorrow);
                })->orWhere(function ($legacy) use ($todayStart, $tomorrow) {
                    $legacy->whereNull('assigned_at')->where('status_order', true)
                        ->where('updated_at', '>=', $todayStart)->where('updated_at', '<', $tomorrow);
                });
            })->paginate(10, ['*'], 'assignedPage');

        $overdueOrders = $dashboardOrders()
            ->where('status', 'ordered')
            ->whereNotNull('date_order')->where('date_order', '<', $todayStart->toDateString())
            ->paginate(10, ['*'], 'overduePage');

        $isAdmin = Auth::check() && Auth::user()->user_type === 'ADMINUSER';
        $orderStatusCounts = in_array(Auth::user()->user_type, [User::ROLE_ADMIN, User::ROLE_MANAGER], true)
            ? $this->orderStatusCounts(Auth::user(), [$startOfWeek->toDateString(), $startOfNextWeek->copy()->subDay()->toDateString()])
            : ['scheduled' => 0, 'in_progress' => 0, 'waiting' => 0, 'delivered' => 0, 'canceled' => 0];

        if ($isAdmin) {
            $chart_options = [
                'chart_title' => 'Rapport mensuels',
                'report_type' => 'group_by_date',
                'model' => 'App\Models\Orders\Order',
                'group_by_field' => 'delivered_at',
                'group_by_period' => 'month',
                'chart_type' => 'bar',
                'aggregate_function' => 'sum',
                'aggregate_field' => 'total',
                'where_raw' => "status='delivered' AND is_wholesale = 0",
            ];

            $chart1 = new DashboardChart($chart_options, $this->dashboardChartData(
                Order::class,
                'month',
                'sum',
                'total',
                null,
                'delivered',
                'delivered_at',
                false
            ));

            $expenseChartOptions = [
                'chart_title' => 'Dépenses payées · 12 derniers mois',
                'chart_type' => 'bar',
                'chart_color' => '190, 75, 70',
            ];
            $expenseChartData = $this->monthlyExpenseChartData();
            $expensesLast12Months = array_sum($expenseChartData);
            $chart2 = new DashboardChart($expenseChartOptions, $expenseChartData);

            $yearStart = now()->startOfYear();
            $nextYearStart = $yearStart->copy()->addYear();
            $expensesPaidThisYear = (int) FinanceCashMovement::query()
                ->where('movement_type', 'expense_payment')
                ->where('occurred_at', '>=', $yearStart)
                ->where('occurred_at', '<', $nextYearStart)
                ->sum('amount');
            // Expenses paid before the system (imported Excel registry) count too.
            $historicalExpensesThisYear = (int) app(\App\Services\Reports\HistoricalExpenseImportService::class)
                ->reportRows($yearStart->copy(), $nextYearStart->copy()->subDay())->sum('amount');
            $expensesPaidThisYear += $historicalExpensesThisYear;
            try {
                $yearEndStats = app(\App\Services\YearEndRewardService::class)->stats();
                $yearEndStats['employees'] = (int) User::query()->whereIn('user_type', \App\Support\YearEndRewardCatalog::autoRoles())->where('active', true)->count();
            } catch (\Illuminate\Database\QueryException) {
                $yearEndStats = null;
            }
            $expensesAwaitingDecision = FinanceExpenseRequest::query()
                ->whereIn('status', ['awaiting_finance', 'awaiting_director'])
                ->count();
            $supplierInvoicesDue = FinanceSupplierInvoice::query()
                ->where('status', 'approved')
                ->whereIn('payment_status', ['unpaid', 'partial'])
                ->sum(DB::raw('amount - paid_amount'));

            $charts = [
                'chart_title' => 'Rapport périodique',
                'chart_type' => 'line',
                'report_type' => 'group_by_date',
                'model' => 'App\Models\Orders\Order',
                'group_by_field' => 'delivered_at',
                'group_by_period' => 'day',
                'aggregate_function' => 'sum',
                'aggregate_field' => 'total',
                'where_raw' => "status='delivered' AND is_wholesale = 0",
                'filter_field' => 'delivered_at',
                'filter_days' => 30, // show only transactions for last 30 days
                'filter_period' => 'week', // show only transactions for this week
            ];
            $chart3 = new DashboardChart($charts, $this->dashboardChartData(
                Order::class,
                'day',
                'sum',
                'total',
                30,
                'delivered',
                'delivered_at',
                false
            ));

            $chart_options_annuel = [
                'chart_title' => 'Rapport annuel · boutiques et grossistes',
                'report_type' => 'group_by_date',
                'model' => 'App\Models\Orders\Order',
                'group_by_field' => 'delivered_at',
                'group_by_period' => 'year',
                'chart_type' => 'bar',
                'aggregate_function' => 'sum',
                'aggregate_field' => 'total',
                'where_raw' => "status='delivered'",
            ];

            $chart4 = new DashboardChart($chart_options_annuel, $this->dashboardChartData(
                Order::class,
                'year',
                'sum',
                'total',
                null,
                'delivered',
                'delivered_at',
                null,
                true
            ));

            $anneeEnCours = now()->startOfYear();
            $debutAnneeProchaine = $anneeEnCours->copy()->addYear();

            $totalCommandes = Order::where('delivered_at', '>=', $anneeEnCours)
                ->where('delivered_at', '<', $debutAnneeProchaine)
                ->where('status', 'delivered')
                ->where('is_wholesale', false)
                ->sum('total');

            $totalWholesaleCommandes = Order::where('delivered_at', '>=', $anneeEnCours)
                ->where('delivered_at', '<', $debutAnneeProchaine)
                ->where('status', 'delivered')
                ->where('is_wholesale', true)
                ->sum('subtotal');
            $totalChiffreAffairesAnnuel = (float) $totalCommandes + (float) $totalWholesaleCommandes;

        } else {
            $chart1 = null;
            $chart2 = null;
            $chart3 = null;
            $chart4 = null;
            $expensesLast12Months = 0;
            $expensesPaidThisYear = 0;
            $historicalExpensesThisYear = 0;
            $yearEndStats = null;
            $expensesAwaitingDecision = 0;
            $supplierInvoicesDue = 0;
            $totalCommandes = 0;
            $totalWholesaleCommandes = 0;
            $totalChiffreAffairesAnnuel = 0;
        }

        $createdTodaySql = '(created_at >= ? AND created_at < ?)';
        $assignedTodaySql = '(status_order = ? AND ((assigned_at >= ? AND assigned_at < ?) OR (assigned_at IS NULL AND updated_at >= ? AND updated_at < ?)))';
        $todayBindings = [$todayStart, $tomorrow];
        $assignedTodayBindings = [true, $todayStart, $tomorrow, $todayStart, $tomorrow];

        $todayOrderMetrics = Order::query()
            ->selectRaw(
                "SUM(CASE WHEN status = ? AND ({$createdTodaySql} OR {$assignedTodaySql}) THEN 1 ELSE 0 END) AS ordered_count",
                array_merge(['ordered'], $todayBindings, $assignedTodayBindings)
            )
            ->selectRaw(
                "SUM(CASE WHEN status = ? AND {$createdTodaySql} THEN 1 ELSE 0 END) AS canceled_count",
                array_merge(['canceled'], $todayBindings)
            )
            ->selectRaw(
                "SUM(CASE WHEN {$createdTodaySql} OR {$assignedTodaySql} THEN 1 ELSE 0 END) AS all_count",
                array_merge($todayBindings, $assignedTodayBindings)
            )
            ->whereRaw(
                "{$createdTodaySql} OR {$assignedTodaySql}",
                array_merge($todayBindings, $assignedTodayBindings)
            )
            ->first();

        $deliveredTodayMetrics = Order::query()
            ->where('status', 'delivered')
            ->where('is_wholesale', false)
            ->where('delivered_at', '>=', $todayStart)
            ->where('delivered_at', '<', $tomorrow)
            ->selectRaw('COUNT(*) as delivered_count, COALESCE(SUM(total), 0) as delivered_amount')
            ->first();

        $wholesaleDeliveredTodayAmount = Order::query()
            ->where('status', 'delivered')
            ->where('is_wholesale', true)
            ->where('delivered_at', '>=', $todayStart)
            ->where('delivered_at', '<', $tomorrow)
            ->sum('subtotal');
        $totalDeliveredTodayAmount = (float) $deliveredTodayMetrics->delivered_amount;

        $Ordered = (int) $todayOrderMetrics->ordered_count;
        $Orderdelivered = (int) $deliveredTodayMetrics->delivered_count;
        $Ordercanceled = (int) $todayOrderMetrics->canceled_count;
        $Orderall = (int) $todayOrderMetrics->all_count;
        $OrderdeAmount = $deliveredTodayMetrics->delivered_amount;

        $startOfYear = now()->startOfYear();
        $startOfNextYear = $startOfYear->copy()->addYear();
        $expensive = Expensive::where('created_at', '>=', $startOfYear)
            ->where('created_at', '<', $startOfNextYear)
            ->sum('amount');

        $rupture = Product::where('qts_seuil', '>=', DB::raw('qt_initial'))
            ->orWhere(function ($query) {
                $query->where('qt_initial', 0);
            })
            ->count();

        return view('dashboard.dashboard', compact(
            'rupture',
            'totalCommandes', 'totalChiffreAffairesAnnuel', 'totalDeliveredTodayAmount', 'expensive', 'totalOrdersThisWeek', 'chart1',
            'chart2', 'chart3', 'chart4', 'createdTodayOrders', 'scheduledOrders', 'deliveryTodayOrders',
            'assignedTodayOrders', 'overdueOrders', 'Ordered',
            'Orderdelivered', 'Ordercanceled', 'Orderall', 'OrderdeAmount',
            'expensesLast12Months',
            'expensesPaidThisYear', 'historicalExpensesThisYear', 'yearEndStats', 'expensesAwaitingDecision', 'supplierInvoicesDue',
            'totalWholesaleCommandes', 'totalWholesaleOrdersThisWeek', 'wholesaleDeliveredTodayAmount', 'orderStatusCounts',
            'shopDailyPerformance', 'shopDailyBonusMonthTotal', 'shopDailyBonusRequest'
        ));
     }

    public function orderStatusBoard(Request $request)
    {
        $user = $request->user();
        abort_unless(in_array($user->user_type, [User::ROLE_ADMIN, User::ROLE_MANAGER], true), 403);

        $allowedTabs = ['scheduled', 'in_progress', 'waiting', 'delivered', 'canceled'];
        $activeTab = $request->query('tab', 'in_progress');
        if (! in_array($activeTab, $allowedTabs, true)) {
            $activeTab = 'in_progress';
        }

        $today = Carbon::today()->toDateString();
        $filters = $request->validate([
            'date_debut' => ['nullable', 'date_format:Y-m-d'],
            'date_fin' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_debut'],
        ]);
        $dateStart = $filters['date_debut'] ?? $today;
        $dateEnd = $filters['date_fin'] ?? $dateStart;
        $dateRange = [$dateStart, $dateEnd];

        $counts = $this->orderStatusCounts($user, $dateRange);
        $orders = Order::query()->with(['costumer', 'user'])
            ->where('brouillon', 1);
        $this->scopeDashboardOrders($orders, $user);

        match ($activeTab) {
            'scheduled' => $orders->where('status', 'ordered')->whereDate('date_order', '>', Carbon::today()->toDateString()),
            'waiting' => $orders->where('status', 'ordered')->where('delivery_waiting', true),
            'delivered' => $orders->where('status', 'delivered'),
            'canceled' => $orders->where('status', 'canceled'),
            default => $orders->where('status', 'ordered')->where(function (Builder $query): void {
                $query->where('delivery_waiting', false)->orWhereNull('delivery_waiting');
            }),
        };

        $this->applyOrderStatusDateFilter($orders, $activeTab, $dateRange);

        $orders = $orders->orderByDesc('updated_at')->paginate(15)->withQueryString();

        return view('dashboard.order-status-board', compact('orders', 'counts', 'activeTab', 'dateStart', 'dateEnd'));
    }

    private function orderStatusCounts(User $user, ?array $dateRange = null): array
    {
        $definitions = [
            'scheduled' => fn (Builder $query) => $query->where('status', 'ordered')->whereDate('date_order', '>', Carbon::today()->toDateString()),
            'in_progress' => fn (Builder $query) => $query->where('status', 'ordered')->where(fn (Builder $q) => $q->where('delivery_waiting', false)->orWhereNull('delivery_waiting'))->where(fn (Builder $q) => $q->whereNull('date_order')->orWhereDate('date_order', '<=', Carbon::today()->toDateString())),
            'waiting' => fn (Builder $query) => $query->where('status', 'ordered')->where('delivery_waiting', true)->where(fn (Builder $q) => $q->whereNull('date_order')->orWhereDate('date_order', '<=', Carbon::today()->toDateString())),
            'delivered' => fn (Builder $query) => $query->where('status', 'delivered'),
            'canceled' => fn (Builder $query) => $query->where('status', 'canceled'),
        ];

        $counts = [];
        foreach ($definitions as $status => $applyStatus) {
            $query = Order::query()->where('brouillon', 1);
            $this->scopeDashboardOrders($query, $user);
            $applyStatus($query);
            if ($dateRange !== null) {
                $this->applyOrderStatusDateFilter($query, $status, $dateRange);
            }
            $counts[$status] = $query->count();
        }

        return $counts;
    }

    private function applyOrderStatusDateFilter(Builder $query, string $status, array $dateRange): void
    {
        [$dateStart, $dateEnd] = $dateRange;
        $start = Carbon::parse($dateStart)->startOfDay();
        $end = Carbon::parse($dateEnd)->addDay()->startOfDay();

        // Active orders are grouped by their scheduled delivery date. Completed
        // and canceled orders use the timestamp of their final status change.
        $dateColumn = match ($status) {
            'delivered' => 'delivered_at',
            'canceled' => 'updated_at',
            default => 'date_order',
        };

        if ($dateColumn === 'date_order') {
            $query->whereBetween($dateColumn, [$dateStart, $dateEnd]);
            return;
        }

        $query->where($dateColumn, '>=', $start)->where($dateColumn, '<', $end);
    }

    private function scopeDashboardOrders(Builder $orders, User $user): void
    {
        if ($user->user_type !== User::ROLE_MANAGER) {
            return;
        }

        $employees = User::query()->when(
            $user->primary_stock_location_id,
            fn (Builder $query) => $query->where('primary_stock_location_id', $user->primary_stock_location_id),
            fn (Builder $query) => $query->whereKey($user->id),
        );

        $creatorIds = (clone $employees)->select('id');
        $courierIds = (clone $employees)->selectRaw('CAST(id AS CHAR)');
        $orders->where(function (Builder $query) use ($creatorIds, $courierIds): void {
            $query->whereIn('created_user', $creatorIds)
                ->orWhereIn('order_by', $creatorIds)
                ->orWhereIn('user_id', $courierIds);
        });
    }

    /**
     * Aggregate dashboard chart rows in MySQL instead of loading every source
     * record into PHP as LaravelChart does.
     */
    private function dashboardChartData(
        string $model,
        string $period,
        string $aggregate,
        ?string $aggregateField = null,
        ?int $filterDays = null,
        ?string $status = null,
        string $dateField = 'created_at',
        ?bool $isWholesale = null,
        bool $combineWholesaleSubtotal = false
    ): array {
        $formats = [
            'day' => '%Y-%m-%d',
            'month' => '%Y-%m',
            'year' => '%Y',
        ];

        if (!isset($formats[$period])) {
            throw new \InvalidArgumentException('Période de graphique non prise en charge.');
        }

        $query = $model::query()
            ->selectRaw('DATE_FORMAT(`'.$dateField.'`, ?) AS chart_period', [$formats[$period]])
            ->whereNotNull($dateField);

        if ($filterDays !== null) {
            $query->where($dateField, '>=', now()->subDays($filterDays)->format('Y-m-d'));
        }

        if ($status !== null) {
            $query->where('status', $status);
        }

        if ($isWholesale !== null) {
            $query->where('is_wholesale', $isWholesale);
        }

        if ($aggregate === 'count') {
            $query->selectRaw('COUNT(*) AS aggregate_value');
        } elseif ($aggregate === 'sum' && $aggregateField !== null) {
            $query->selectRaw($combineWholesaleSubtotal
                ? 'COALESCE(SUM(CASE WHEN is_wholesale = 1 THEN subtotal ELSE `'.$aggregateField.'` END), 0) AS aggregate_value'
                : 'COALESCE(SUM(`' . $aggregateField . '`), 0) AS aggregate_value');
        } else {
            throw new \InvalidArgumentException('Agrégat de graphique non pris en charge.');
        }

        return $query
            ->groupBy('chart_period')
            ->orderBy('chart_period')
            ->pluck('aggregate_value', 'chart_period')
            ->all();
    }

     private function monthlyExpenseChartData(): array
    {
        $firstMonth = now()->startOfMonth()->subMonths(11);
        $lastMonth = now()->startOfMonth()->addMonth();
        $amounts = FinanceCashMovement::query()
            ->where('movement_type', 'expense_payment')
            ->where('occurred_at', '>=', $firstMonth)
            ->where('occurred_at', '<', $lastMonth)
            ->selectRaw("DATE_FORMAT(occurred_at, '%Y-%m') AS chart_month, COALESCE(SUM(amount), 0) AS total_amount")
            ->groupBy('chart_month')
            ->pluck('total_amount', 'chart_month');

        $historical = app(\App\Services\Reports\HistoricalExpenseImportService::class)
            ->reportRows($firstMonth->copy(), $lastMonth->copy()->subDay())
            ->groupBy(fn ($row) => substr((string) $row->spent_on, 0, 7))
            ->map(fn ($rows) => (int) $rows->sum('amount'));

        $chartData = [];
        for ($month = $firstMonth->copy(); $month < $lastMonth; $month->addMonth()) {
            $key = $month->format('Y-m');
            $chartData[$month->format('m/Y')] = (int) $amounts->get($key, 0) + (int) $historical->get($key, 0);
        }

        return $chartData;
    }

    public function edit($id){
         $product=Product::findOrfail($id);
         return view('dashboard.edit',compact('product'));
     }



     public function updates (Request $request,$id){

        $product=Product::findOrfail($id);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'price_by' => ['nullable', 'numeric', 'min:0'],
            'price_market' => ['nullable', 'numeric', 'min:0'],
            'qts_seuil' => ['nullable', 'integer', 'min:0'],
            'commission_amount' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:2000'],
            'img' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if ($request->hasFile('img')) {
            File::ensureDirectoryExists(public_path('image'));
            $image = $request->file('img');
            $imageName = Str::uuid().'.'.$image->getClientOriginalExtension();
            $image->move(public_path('image'), $imageName);
            $validated['img'] = $imageName;
        }

        $product->update(['name'=>$validated['name'],'price'=>$validated['price'],
        'price_by'=>$validated['price_by'] ?? null,
        'price_market'=>$validated['price_market'] ?? null,
        'qts_seuil'=>$validated['qts_seuil'] ?? null,
        'commission_amount'=>$validated['commission_amount'] ?? null,
        'description'=>$validated['description'] ?? null,
        'img'=>$validated['img'] ?? $product->img,
    ]);

        return redirect()->route('product')->with('messages','produit modifié');

     }


     public function delete($id){
        Product::destroy($id);

        return redirect()->back()->with('messages','produit supprimé');
     }



     public function history(){

        $orders=Order::latest()
        ->whereDate('created_at',Carbon::today())
        ->where('brouillon',1)
        ->get();

        return view('dashboard.history',compact('orders'));
    }

     public function consultation(Request $request){

        $orders=Order::latest()
        ->whereMonth('created_at',8)
        ->where('brouillon',1)
        ->where('status', 'delivered')
        ->where('user_id',$request->user)
        ->get();
        $users =User::all();


        return view('dashboard.consutation',compact('orders','users'));
    }

    public function register() {

        return view('dashboard.register');
    }


    public function store_pathner(Request $request)
    {
         $request->validate([
                 'name' => ['required', 'string', 'max:255'],
                 'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
                 'password' => ['required', 'string', 'min:8', 'confirmed'],
                 'adresse' => ['required', 'string'],
                 'phone' => ['required', 'integer' ,'min:8','unique:users'],
         ],
          [
            'phone.required'=>'Le numéro de téléphone ne doit pas dépasser huit chiffres.'
          ]

        );



               User::create([
                'name' => $request->name,
                'email' =>$request->email ,
                'password' =>Hash::make($request->password),
                'adresse' => $request->adresse,
                'phone' => $request->phone,
                'user_type' => "PT",
               ]);

         return redirect()->route('login')->with('messages','Votre compte a bien été créé.');
    }


    public function getProductOrders()
{
    $currentMonth = Carbon::now()->month;

    $productOrders = DB::table('order_items')
        ->join('products', 'order_items.product_id', '=', 'products.id')
        ->select('products.name', 'order_items.product_id', DB::raw('count(*) as order_count'))
        ->whereMonth('order_items.created_at', $currentMonth)
        ->groupBy('products.name', 'order_items.product_id')
        ->get();

    return view('dashboard.product_orders', compact('productOrders'));
}

    public function rupture(){
        $Products = Product::where('qts_seuil', '>=', DB::raw('qt_initial'))
        ->orWhere(function ($query) {
            $query->where('qt_initial', 0);
        })->get();

        return view('dashboard.rupture',compact('Products'));
    }

    public function active($id){
     $user=User::findOrfail($id);

       if ($user->active==true) {
        # code...
          $user->active=false;
       } else if($user->active==false) {
        # code...
        $user->active=true;

       }
       $user->save();
       return back();


    }

    public function settings(Request $request){
        $settings = Setting::limit(1)->get();
        $appTheme = AppThemeSetting::currentTheme();
        $dgCalendar = \App\Models\DgAppointmentCalendar::with('dg')->first();
        $dgAvailabilities = $dgCalendar
            ? \App\Models\DgAppointmentAvailability::where('dg_user_id', $dgCalendar->dg_user_id)->orderBy('weekday')->orderBy('starts_at')->get()->groupBy('weekday')
            : collect();
        $appointmentToday = now()->toDateString();
        $appointmentNow = now()->format('H:i:s');
        $dgUpcomingAppointmentQuery = \App\Models\DgAppointment::query()->when($dgCalendar, fn ($query) => $query->where('dg_user_id', $dgCalendar->dg_user_id));
        $dgPastAppointmentQuery = \App\Models\DgAppointment::query()->when($dgCalendar, fn ($query) => $query->where('dg_user_id', $dgCalendar->dg_user_id));
        $dgUpcomingAppointmentQuery->where(function ($query) use ($appointmentToday, $appointmentNow) {
            $query->whereDate('appointment_date', '>', $appointmentToday)
                ->orWhere(fn ($sameDay) => $sameDay->whereDate('appointment_date', $appointmentToday)->where('ends_at', '>', $appointmentNow));
        });
        $dgPastAppointmentQuery->where(function ($query) use ($appointmentToday, $appointmentNow) {
            $query->whereDate('appointment_date', '<', $appointmentToday)
                ->orWhere(fn ($sameDay) => $sameDay->whereDate('appointment_date', $appointmentToday)->where('ends_at', '<=', $appointmentNow));
        });
        $dgUpcomingAppointmentCount = $dgCalendar ? (clone $dgUpcomingAppointmentQuery)->count() : 0;
        $dgPastAppointmentCount = $dgCalendar ? (clone $dgPastAppointmentQuery)->count() : 0;
        $dgUpcomingAppointments = $dgCalendar
            ? (clone $dgUpcomingAppointmentQuery)->with('requester')->orderBy('appointment_date')->orderBy('starts_at')->get()
            : collect();
        $dgPastAppointments = $dgCalendar
            ? (clone $dgPastAppointmentQuery)->with('requester')->orderByDesc('appointment_date')->orderByDesc('starts_at')->get()
            : collect();

        // Recherche utilisateurs pour la gestion des rôles
        $search = $request->input('user_search');
        $usersQuery = User::query();
        if ($search) {
            $usersQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }
        $users = $usersQuery->orderBy('name')->paginate(5, ['*'], 'users_page');

        return view('dashboard.settings', compact('settings', 'users', 'search', 'appTheme', 'dgCalendar', 'dgAvailabilities', 'dgUpcomingAppointmentCount', 'dgPastAppointmentCount', 'dgUpcomingAppointments', 'dgPastAppointments'));
    }

    public function updateTheme(Request $request)
    {
        $validated = $request->validate([
            'primary_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'secondary_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'accent_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'background_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'surface_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'text_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'corner_style' => ['required', 'in:square,soft,rounded'],
            'appearance_mode' => ['required', 'in:light,dark'],
        ]);

        AppThemeSetting::query()->updateOrCreate(['id' => 1], $validated);

        return back()->with('theme_success', 'Le thème personnalisé a été appliqué à l’application.');
    }

    public function updateUserRole(Request $request, $id)
    {
        // Double vérification : seul l'admin peut changer un rôle
        if (Auth::user()->user_type !== User::ROLE_ADMIN) {
            abort(403);
        }

        $request->validate([
            'user_type' => ['required', 'in:ADMINUSER,CALLCENTER,VDS,MNG,SCR,LVS,PT,CSA,COMPTABLE,RCM,INFO,INFOGRAPHISTE,VIDEASTE,User'],
        ]);

        $user = User::findOrFail($id);

        // Empêcher l'admin de changer son propre rôle par accident
        if ($user->id === Auth::id()) {
            return back()->with('role_error', 'Vous ne pouvez pas modifier votre propre rôle.');
        }

        // Un livreur est désactivé chaque nuit : s'il change de métier, son compte
        // doit redevenir actif sinon il est exclu des calculs (objectif, bonus…).
        $leavesCourierRole = $user->user_type === User::ROLE_LIVREUR && $request->user_type !== User::ROLE_LIVREUR;

        $user->update([
            'user_type' => $request->user_type,
            ...($leavesCourierRole ? ['active' => true] : []),
            ...($request->user_type === User::ROLE_IT ? ['primary_stock_location_id' => null] : []),
        ]);

        if ($request->user_type === User::ROLE_SECRETARY) {
            $hasMainShop = $user->primary_stock_location_id && \App\Models\StockLocation::query()
                ->whereKey($user->primary_stock_location_id)->where('type', 'shop')->where('is_active', true)
                ->whereRaw('LOWER(name) NOT LIKE ?', ['%grossiste%'])->whereRaw('LOWER(code) NOT LIKE ?', ['%grossiste%'])->exists();
            if (! $hasMainShop) {
                $defaultShopId = app(\App\Services\StockModuleSettingsService::class)->rules()['default_sales_location_id'] ?? null;
                if ($defaultShopId && \App\Models\StockLocation::query()->whereKey($defaultShopId)->where('type', 'shop')->where('is_active', true)
                    ->whereRaw('LOWER(name) NOT LIKE ?', ['%grossiste%'])->whereRaw('LOWER(code) NOT LIKE ?', ['%grossiste%'])->exists()) {
                    $user->update(['primary_stock_location_id' => $defaultShopId]);
                }
            }
        }

        return back()->with('role_success', "Le rôle de {$user->name} a été mis à jour avec succès.");
    }

    public function settinginfo(Request $request) {

        if ($request->hasFile('img')) {

            $image = $request->file('img');
            $originalName = $image->getClientOriginalName();
            $imageName = time() . '_' . $originalName;
            $image->move(public_path('image'), $imageName);
        } else {
            $imageName = 'noimage.jpg';
        }
        $setting=Setting::count();
          if($setting==0){
            Setting::create(['name'=>$request->name,
            'address'=>$request->address,'phone'=>$request->phone,
            'email'=>$request->email,'img'=>$imageName]);
           return back()->with('messages',"Paramètre de l'entreprise configuré");

          }else{
           return back()->with('messages','Veillez modifier les informations de l\'entreprise');
          }

    }
    public function settinginfoupdate(Request $request ,$id) {

        if ($request->hasFile('img')) {

            $image = $request->file('img');
            $originalName = $image->getClientOriginalName();
            $imageName = time() . '_' . $originalName;
            $image->move(public_path('image'), $imageName);
        } else {
            $imageName = 'noimage.jpg';
        }
         $setting=Setting::findOrfail($id);

         $setting->update(['name'=>$request->name,
            'address'=>$request->address,'phone'=>$request->phone,
            'email'=>$request->email,'img'=>$imageName]);
           return back()->with('messages',"Paramètre de l'entreprise configuré");



    }
}
