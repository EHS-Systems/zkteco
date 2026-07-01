<?php

/*
|--------------------------------------------------------------------------
| Programación de la sincronización (Laravel 11 / 12)
|--------------------------------------------------------------------------
| Pega estas líneas en tu routes/console.php existente.
| En Laravel 10 va dentro del método schedule() de app/Console/Kernel.php:
|     $schedule->command('zkteco:sync')->everyTenMinutes()->withoutOverlapping();
*/

use Illuminate\Support\Facades\Schedule;

Schedule::command('zkteco:sync')
    ->everyTenMinutes()
    ->withoutOverlapping()   // evita que dos sincronizaciones se encimen
    ->runInBackground();
