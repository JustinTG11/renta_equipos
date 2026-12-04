<?php

use Illuminate\Support\Facades\Schedule;

/*
| Tareas automáticas (Módulo 6). En desarrollo se ejecutan con:
|   php artisan schedule:work
*/
Schedule::command('reservas:expirar')->everyMinute()->withoutOverlapping();        // RF-29
Schedule::command('reservas:marcar-retrasadas')->hourly()->withoutOverlapping();   // RF-30
Schedule::command('reservas:recordar-devolucion')->dailyAt('09:00');               // RF-31
