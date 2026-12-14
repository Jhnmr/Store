# Decisiones de diseño

Cada decisión con su fecha y motivo, para no volver a discutirla sin contexto.

## 2026-12-14 · Laravel en lugar de reparar el MVC propio
Reparar el código anterior costaba casi lo mismo que migrar, y Laravel trae resueltos login, recuperación de
contraseña, CSRF, validación, migraciones, colas y correos. Ver la auditoría en `HISTORIAL.md`.

## 2026-12-14 · Bootstrap 5.3 en lugar de Tailwind
El proyecto anterior ya usaba Bootstrap y su sistema de variables CSS permite cambiar colores, bordes y
tipografía desde el panel sin recompilar. Laravel trae Tailwind por defecto; se quitó.

## 2026-12-14 · Una tienda por instalación, toda la identidad en ajustes
Para tener mañana una zapatería y otra tienda de servicios se instala el mismo código dos veces con ajustes
distintos (nombre, colores, logo, tipo de negocio, países, idiomas). Es más simple y seguro que varias tiendas en
una misma base de datos. Más adelante se podrá exportar e importar el perfil de una tienda para copiarla.

## 2026-12-14 · Precios en USD, mostrados en la moneda local
Los precios se guardan en una sola moneda base (USD, configurable) y se convierten con el tipo de cambio del día.
Cada moneda puede actualizarse sola (proveedor gratuito open.er-api.com) o fijarse a mano; fijarla a mano
desactiva la actualización automática para esa moneda. Los pedidos guardarán el tipo de cambio usado.

## 2026-12-14 · Impuesto en 0 % mientras no haya registro fiscal
Sin RUC no se cobra IVA ni se emiten facturas legales; la tienda emitirá comprobantes de pedido. Cada país tiene
su tasa e indicador de "precio con impuesto incluido", listos para activar (Nicaragua 15 %, Costa Rica 13 %)
cuando el negocio se registre.

## 2026-12-14 · Sin administrador por defecto
El proyecto anterior traía `admin@tienda.com` con contraseña `password`. El administrador se crea con
`php artisan store:create-admin`, que pide la contraseña sin mostrarla.

## 2026-12-14 · Fortify y spatie/laravel-permission para cuentas y permisos
Fortify da el inicio de sesión, registro y contraseñas sin imponer un diseño, así las pantallas usan el mismo
Bootstrap y tema de la tienda. spatie/laravel-permission es el paquete de roles más usado en Laravel. La lista de
permisos vive en `App\Support\Permissions`; el administrador los tiene todos siempre, incluso los que se
agreguen después.

## 2026-12-14 · Logos solo en PNG, JPG o WebP
No se aceptan SVG porque pueden llevar código que se ejecuta en el navegador.

## 2026-12-14 · Verificación en dos pasos, más adelante
Fortify la trae lista, pero necesita pantallas propias. Se activará para el personal antes del lanzamiento.
