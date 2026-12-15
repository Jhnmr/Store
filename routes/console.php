<?php

use Illuminate\Support\Facades\Schedule;

// Tipos de cambio: una vez al día (el proveedor gratuito se actualiza a diario).
Schedule::command('rates:update')->dailyAt('06:00')->withoutOverlapping();

// Copia de seguridad diaria de la base de datos y los archivos subidos (se conservan las últimas 14).
Schedule::command('store:backup')->dailyAt('03:00')->withoutOverlapping();

// Recordatorios de carritos abandonados (solo si están activados en el panel).
Schedule::command('carts:remind')->everyFifteenMinutes()->withoutOverlapping();
