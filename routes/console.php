<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('orders:cancel-expired')->everyFiveMinutes();
Schedule::command('db:backup')->dailyAt('02:00');
Schedule::command('app:prune-old-data')->monthlyOn(1, '03:00');