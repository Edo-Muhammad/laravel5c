<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('courtside:sync-bookings')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('courtside:generate-schedules')->dailyAt('01:00');
