<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\FinanceWorkflowNotification;
use App\Services\DirectorDailySummaryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class SendDirectorDailySummary extends Command
{
    protected $signature = 'finance:send-daily-summary';

    protected $description = 'Envoie chaque soir au DG le résumé de la journée (ventes, dépenses, remises, compartiments).';

    public function handle(DirectorDailySummaryService $service): int
    {
        $today = now('Africa/Lome')->startOfDay();
        $summary = $service->build($today);
        $money = fn (int $amount): string => number_format($amount, 0, ',', ' ').' F';

        $message = 'Ventes livrées : '.$money($summary['sales_total'])
            .' · Dépenses payées : '.$money($summary['payments_total'])
            .' · Remises reçues : '.$money($summary['received_total'])
            .($summary['awaiting_director_count'] > 0 ? ' · '.$summary['awaiting_director_count'].' dépense(s) attendent ta décision' : '')
            .'.';

        $directors = User::query()->where('user_type', User::ROLE_ADMIN)->where('active', true)->get();
        Notification::send($directors, new FinanceWorkflowNotification(
            'Résumé du '.$today->format('d/m/Y'),
            $message,
            route('finance.daily-summary.index', ['date' => $today->toDateString()]),
            'today',
        ));

        $this->info('Résumé envoyé à '.$directors->count().' administrateur(s).');

        return self::SUCCESS;
    }
}
