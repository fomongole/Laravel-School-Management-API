<?php

declare(strict_types=1);

namespace App\Providers;

use App\Events\PaymentReceived;
use App\Events\StudentMarkedAbsent;
use App\Listeners\NotifyParentsOfAbsence;
use App\Listeners\SendPaymentReceipt;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register Event → Listener mappings
        // Finance announces "payment happened" — Notification module reacts
        Event::listen(
            PaymentReceived::class,
            SendPaymentReceipt::class
        );

        // Attendance announces "student absent" — Notification module fans out to parents
        Event::listen(
            StudentMarkedAbsent::class,
            NotifyParentsOfAbsence::class
        );
    }
}
