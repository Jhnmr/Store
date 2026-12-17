# Tienda en línea

[![Pruebas](https://github.com/Jhnmr/Store/actions/workflows/tests.yml/badge.svg)](https://github.com/Jhnmr/Store/actions/workflows/tests.yml)
![PHP 8.4](https://img.shields.io/badge/PHP-8.4-777bb4?logo=php&logoColor=white)
![Laravel 13](https://img.shields.io/badge/Laravel-13-ff2d20?logo=laravel&logoColor=white)
![Larastan](https://img.shields.io/badge/Larastan-nivel%205-2a6f97)
![Pruebas](https://img.shields.io/badge/pruebas-216-success)

Tienda en línea modular y parametrizable hecha con **Laravel 13** y **Bootstrap 5.3**. El mismo código sirve para
una tienda de productos (ropa, calzado…) o de servicios: nombre, colores, logo, países, monedas e idiomas se
configuran sin tocar código.

> Estado: **las 6 fases están terminadas**; falta publicarla en un servidor real. Ver [docs/ROADMAP.md](docs/ROADMAP.md)
> para lo que sigue y [docs/HISTORIAL.md](docs/HISTORIAL.md) para lo que se ha hecho.
> **Demo pública:** [tienda-demo-ofse.onrender.com](https://tienda-demo-ofse.onrender.com) (plan gratuito: tarda cerca de un
> minuto en despertar). Detalles en [docs/DEMO.md](docs/DEMO.md).

![Recorrido: inicio, tienda, producto y carrito](docs/capturas/recorrido.gif)

| Catálogo | Producto | Reportes del panel |
| --- | --- | --- |
| ![Catálogo](docs/capturas/catalogo.jpg) | ![Producto](docs/capturas/producto.jpg) | ![Reportes](docs/capturas/reportes.jpg) |

| Móvil: inicio | Móvil: tienda | Móvil: producto |
| --- | --- | --- |
| ![Inicio en el teléfono](docs/capturas/movil-inicio.jpg) | ![Tienda en el teléfono](docs/capturas/movil-catalogo.jpg) | ![Producto en el teléfono](docs/capturas/movil-producto.jpg) |

## Cómo está armada

```mermaid
flowchart LR
    C[Cliente<br/>navegador o PWA] --> W[Tienda Laravel<br/>Blade + Bootstrap]
    P[Personal<br/>/admin] --> W
    W --> DB[(MySQL / SQLite)]
    W --> FX[API de tipo de cambio]
    W --> PAY[Pasarelas de pago<br/>BAC · Pagadito · PayPal]
    W -- pedido pagado, API con token --> R[Rastreo<br/>entregas y transportistas]
    R -- webhook firmado con cambios de estado --> W
    W --> M[Correo<br/>SMTP / Brevo]
```

## Qué incluye hoy

- Países con su moneda e impuesto: Nicaragua (C$) y Costa Rica (₡). Se pueden agregar más.
- Precios guardados en USD y mostrados en la moneda del país, con su equivalente en dólares.
- Tipo de cambio actualizado a diario o fijado a mano por el administrador.
- Español e inglés, con selector de país e idioma.
- Ajustes de tienda y tema (colores, bordes, tipografía, logo).
- Cuentas de cliente con verificación de correo y recuperación de contraseña.
- Panel de administración (`/admin`) con ajustes, diseño, países, idiomas, monedas, usuarios, roles y registro de actividad.
- Roles: administrador, empleado, editor y cliente, y los que quieras crear.
- Catálogo con categorías y subcategorías, búsqueda, filtros de precio y orden.
- Productos con opciones (talla, color...) y una variante por combinación, cada una con su stock, SKU y precio.
- Inventario con historial de movimientos (quién, cuándo, por qué) y aviso de stock bajo.
- Imágenes reducidas y convertidas a WebP al subirlas, sin metadatos.
- Servicios con solicitud de cotización (con fotos privadas) y reserva de fecha y hora según el horario de atención.
- Avisos por correo al cliente y a la tienda; el cliente ve y cancela sus reservas desde su cuenta.
- Carrito para invitados y clientes (se une al iniciar sesión) y compra sin cuenta.
- Envíos por zona (departamento o provincia) y peso, retiro en tienda y envío gratis desde un monto.
- Pedidos con estados, historial, número de guía y descuento de stock en una sola transacción.
- Formas de pago configurables en el panel (`/admin/pagos`): transferencia o depósito, SINPE Móvil y pago contra
  entrega; BAC Credomatic, Pagadito y PayPal listos para conectar. El cliente sube su comprobante y el personal lo
  aprueba o rechaza.
- Comprobante del pedido en PDF (no es factura fiscal).
- Cupones de descuento (porcentaje, monto fijo o envío gratis) con vigencia, compra mínima y límites de uso.
- Reseñas de productos de clientes que compraron, publicadas después de moderarlas.
- Páginas editables (términos, privacidad, devoluciones y las que quieras) con plantillas iniciales.
- SEO: descripción y Open Graph por página, datos estructurados de producto, `sitemap.xml` y `robots.txt`.
- Clonar la tienda: exportar e importar su perfil (ajustes, diseño, países, monedas, idiomas y páginas).
- Copias de seguridad diarias y guía para publicarla en [`docs/PUBLICAR.md`](docs/PUBLICAR.md).
- Inicio del panel con pendientes del día y ventas de 30 días; reportes de ventas por periodo en PDF y Excel.
- Cabeceras de seguridad y pruebas automáticas.

## Requisitos

- PHP 8.3 o superior (se recomienda 8.4) con las extensiones `intl`, `pdo_mysql`, `mbstring`, `gd` y `zip`
- Composer 2
- Node.js 22 y npm
- MySQL 8.4 o MariaDB 11.4

O solamente **Docker**, que ya trae todo lo anterior.

## Probar en local con Docker (un solo comando)

```bash
./probar-local.sh
```

Levanta la aplicación, MySQL 8.4 y Mailpit, crea las tablas, carga datos de ejemplo y usuarios de prueba (con
contraseñas al azar que muestra al final). Guía paso a paso para principiantes: [docs/PROBAR-EN-LOCAL.md](docs/PROBAR-EN-LOCAL.md).

- Tienda: http://localhost:8080 · Panel: http://localhost:8080/admin
- Correos de prueba (Mailpit): http://localhost:8025
- MySQL desde tu computadora: `localhost:3307`

## Desarrollo local sin Docker

```bash
cp .env.example .env          # ajustar DB_* con los datos de tu MySQL
composer install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan store:create-admin   # crea tu usuario administrador
npm install && npm run build
php artisan serve             # http://localhost:8000
```

## Comandos útiles

| Comando | Qué hace |
| --- | --- |
| `php artisan test` | Ejecuta las pruebas automáticas |
| `vendor/bin/pint` | Ordena el estilo del código |
| `php artisan rates:update` | Actualiza los tipos de cambio automáticos |
| `php artisan store:create-admin` | Crea un usuario administrador |
| `php artisan store:demo` | Solo en local: datos de ejemplo, pedidos y usuarios de prueba con contraseñas al azar que se conservan (`--nuevas-contrasenas` para cambiarlas) |
| `php artisan store:backup` | Copia de seguridad de la base de datos y los archivos subidos |
| `php artisan store:export-profile perfil.json` | Exporta el perfil de la tienda (para clonarla) |
| `php artisan store:import-profile perfil.json` | Importa un perfil de tienda |
| `php artisan db:seed --class=DemoCatalogSeeder` | Carga productos de ejemplo (ropa y calzado) y zonas de envío de ejemplo |
| `php artisan db:seed --class=DemoServicesSeeder` | Carga servicios de ejemplo y un horario de atención |
| `php artisan storage:link` | Publica las imágenes subidas (se ejecuta una vez) |
| `php artisan schedule:work` | Ejecuta las tareas programadas (tipo de cambio diario a las 06:00) |

En producción, el programador de tareas se activa con un cron que ejecute `php artisan schedule:run` cada minuto.

## Estructura

| Carpeta | Contenido |
| --- | --- |
| `app/Models` | Usuario, país, moneda, idioma, ajustes y registro de actividad |
| `app/Http/Controllers/Admin` | Panel de administración |
| `app/Support/Permissions.php` | Lista de permisos y roles |
| `app/Services/Currency` | Conversión y formato de precios, proveedores de tipo de cambio |
| `app/Support` | Ajustes de tienda, tema y país/idioma actual |
| `config/store.php` | Valores por defecto de la tienda |
| `lang/` | Traducciones |
| `docs/` | Historial, decisiones y hoja de ruta |
| `docker/` | PHP y Nginx para desarrollo; `docker/demo` para la demo pública |

## Licencia

Código privado. Todos los derechos reservados.
