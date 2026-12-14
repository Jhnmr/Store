# Tienda en línea

Tienda en línea modular y parametrizable hecha con **Laravel 13** y **Bootstrap 5.3**. El mismo código sirve para
una tienda de productos (ropa, calzado…) o de servicios: nombre, colores, logo, países, monedas e idiomas se
configuran sin tocar código.

> Estado: **fase 1 de 6** (base del proyecto). Ver [docs/ROADMAP.md](docs/ROADMAP.md) para lo que falta y
> [docs/HISTORIAL.md](docs/HISTORIAL.md) para lo que se ha hecho.

## Qué incluye hoy

- Países con su moneda e impuesto: Nicaragua (C$) y Costa Rica (₡). Se pueden agregar más.
- Precios guardados en USD y mostrados en la moneda del país, con su equivalente en dólares.
- Tipo de cambio actualizado a diario o fijado a mano por el administrador.
- Español e inglés, con selector de país e idioma.
- Ajustes de tienda y tema (colores, bordes, tipografía, logo).
- Cabeceras de seguridad y pruebas automáticas.

## Requisitos

- PHP 8.3 o superior (se recomienda 8.4) con las extensiones `intl`, `pdo_mysql`, `mbstring`, `gd` y `zip`
- Composer 2
- Node.js 22 y npm
- MySQL 8.4 o MariaDB 11.4

O solamente **Docker**, que ya trae todo lo anterior.

## Desarrollo local con Docker

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
npm install && npm run build
```

- Tienda: http://localhost:8080
- Correos de prueba (Mailpit): http://localhost:8025

## Desarrollo local sin Docker

```bash
cp .env.example .env          # ajustar DB_* con los datos de tu MySQL
composer install
php artisan key:generate
php artisan migrate --seed
npm install && npm run build
php artisan serve             # http://localhost:8000
```

## Comandos útiles

| Comando | Qué hace |
| --- | --- |
| `php artisan test` | Ejecuta las pruebas automáticas |
| `vendor/bin/pint` | Ordena el estilo del código |
| `php artisan rates:update` | Actualiza los tipos de cambio automáticos |
| `php artisan schedule:work` | Ejecuta las tareas programadas (tipo de cambio diario a las 06:00) |

En producción, el programador de tareas se activa con un cron que ejecute `php artisan schedule:run` cada minuto.

## Estructura

| Carpeta | Contenido |
| --- | --- |
| `app/Models` | País, moneda, idioma y ajustes |
| `app/Services/Currency` | Conversión y formato de precios, proveedores de tipo de cambio |
| `app/Support` | Ajustes de tienda, tema y país/idioma actual |
| `config/store.php` | Valores por defecto de la tienda |
| `lang/` | Traducciones |
| `docs/` | Historial, decisiones y hoja de ruta |
| `docker/` | Configuración de PHP y Nginx para desarrollo |

## Licencia

Código privado. Todos los derechos reservados.
