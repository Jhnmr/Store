# Historial del proyecto

Registro de lo que se ha hecho, de la más reciente a la más antigua.

## 2026-12-14 · Fase 2: usuarios, roles y panel

- Cuentas con Laravel Fortify: registro, inicio de sesión, verificación de correo, recuperación y cambio de
  contraseña. Contraseñas de mínimo 10 caracteres con letras y números; 5 intentos por minuto.
- Las cuentas se pueden desactivar; una cuenta desactivada no puede iniciar sesión.
- Roles y permisos con spatie/laravel-permission: administrador (todo), empleado (catálogo y pedidos),
  editor (contenido, países e idiomas) y cliente. Se pueden crear roles nuevos desde el panel.
- Protecciones contra escalar privilegios: nadie reparte permisos que no tiene, solo un administrador da o
  quita el rol de administrador y siempre queda al menos un administrador activo.
- Panel de administración con ajustes de la tienda, diseño (colores, bordes, tipografía, logo, ícono),
  países, idiomas, monedas y tipos de cambio, usuarios, roles y registro de actividad.
- Registro de actividad: inicios y cierres de sesión, intentos fallidos (sin la contraseña) y cada cambio
  hecho en el panel con su valor anterior y nuevo.
- Comando `php artisan store:create-admin` para crear el primer administrador.
- Panel y correos traducidos a español e inglés.

## 2026-12-14 · Fase 1: nueva base en Laravel

- Se reemplazó el código anterior (MVC propio en PHP) por un proyecto limpio en **Laravel 13**.
- Países, monedas e idiomas configurables desde la base de datos. Iniciales: Nicaragua (C$) y Costa Rica (₡),
  español e inglés. Precios guardados en USD y mostrados en la moneda del país con su equivalente en dólares.
- Tipo de cambio automático diario (`php artisan rates:update`) o fijado a mano por moneda.
- Ajustes de tienda parametrizables (nombre, tipo de negocio, contacto, logo, colores, bordes, tipografía).
- Bootstrap 5.3.9 servido con Vite; colores del tema aplicados como variables CSS validadas.
- Cabeceras de seguridad, entorno Docker (PHP 8.4, MySQL 8.4, Mailpit) y pruebas automáticas en GitHub Actions.

## 2026-12-13 · Auditoría del código anterior

El código anterior queda en el historial de git, en el commit `3bd7267` (rama `main` antes de la fase 1).
Se puede consultar con `git show 3bd7267:README.md` o `git checkout 3bd7267`.

Resumen de por qué se reemplazó:

- No arrancaba en servidores Linux (error 500 por mayúsculas/minúsculas en `Config/Config.php`) y la mayoría
  de las vistas daban 404 fuera de Windows.
- El código consultaba tablas que el esquema no creaba (`ventas`, `clientes`, `detalle_pedido`, `estadisticas_diarias`).
- Faltaban 8 vistas y 4 modelos; checkout, pedidos del cliente, cupones, reseñas y logs no existían.
- El panel de administración era inaccesible (se validaba `id_rol` pero el login guardaba `rol_usuario`).
- Seguridad: inyección SQL en el panel, ningún formulario con CSRF, administrador por defecto con contraseña
  `password`, subidas de archivos inseguras, XSS en las vistas y errores visibles en pantalla.
- IVA (19 %), moneda y país (Colombia) estaban fijos en el código.

Se reutilizan del proyecto anterior la idea del modelo de datos (productos, categorías, carrito, pedidos,
cupones, reseñas, logs) y la lógica del carrito para invitados y usuarios.
