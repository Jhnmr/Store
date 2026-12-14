<?php

use Illuminate\Support\Facades\Schedule;

// Tipos de cambio: una vez al día (el proveedor gratuito se actualiza a diario).
Schedule::command('rates:update')->dailyAt('06:00')->withoutOverlapping();
