<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\AttendanceService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Employees who clock in must record their arrival (GPS, phone only) before using the app.
 * Out of the workplace they may only take orders ("mode commande").
 */
class RequireAttendanceCheckIn
{
    public const ORDER_MODE_SESSION_KEY = 'attendance_order_mode';

    private const ALWAYS_ALLOWED = ['attendance.*', 'logout', 'login', 'livewire.*'];

    private const ORDER_MODE_ROUTES = [
        'product', 'productcart', 'palceorder', 'shipping.cities',
        'orders.delivery-location-search', 'costumer.anonymize-all',
    ];

    public function __construct(private AttendanceService $attendance)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user instanceof User || $request->routeIs(...self::ALWAYS_ALLOWED)) {
            return $next($request);
        }

        if (! $this->attendance->mustCheckIn($user)) {
            return $next($request);
        }

        $orderMode = $request->session()->get(self::ORDER_MODE_SESSION_KEY);
        if (is_array($orderMode) && ($orderMode['date'] ?? null) === $this->attendance->now()->toDateString()
            && $request->routeIs(...self::ORDER_MODE_ROUTES)) {
            return $next($request);
        }

        $message = is_array($orderMode)
            ? 'Mode commande : seule la prise de commande est disponible tant que ton arrivée n’est pas pointée.'
            : 'Pointe ton arrivée depuis ton téléphone pour accéder à ton espace.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'attendance_required' => true], 423);
        }

        return redirect()->route('attendance.check-in')->with('attendance_notice', $message);
    }
}
