# Notas para quien trabaje en este repositorio

Tienda en línea modular hecha con Laravel 13 (PHP 8.4 en producción, mínimo 8.3).

## Reglas del proyecto

- Todo texto visible para el cliente pasa por `__()` y se traduce en `lang/es.json` y `lang/en.json`.
- Los precios se guardan en la moneda base (`store.base_currency`, USD) y se muestran con `@price(...)`.
- Nada de la tienda (nombre, colores, logo, tipo de negocio) va fijo en el código: se lee con `App\Support\Settings`,
  con valores por defecto en `config/store.php`.
- No crear usuarios con contraseñas conocidas en seeders.
- Cada cambio de fase se registra en `docs/HISTORIAL.md` y se marca en `docs/ROADMAP.md`;
  las decisiones de diseño van en `docs/DECISIONES.md`.

## Comandos

- Pruebas: `php artisan test`
- Estilo de código: `vendor/bin/pint`
- Tipos de cambio: `php artisan rates:update`
