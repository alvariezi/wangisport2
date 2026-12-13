<?php
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Support\Booking\BookingLifecycle;
Artisan::command('booking:expire',function(){ $this->info('Expired: '.BookingLifecycle::expireDue()); })->purpose('Release expired unpaid online bookings');
Schedule::command('booking:expire')->everyMinute()->withoutOverlapping();
