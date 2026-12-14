# Hoja de ruta

Lo que falta por hacer, por fases. Se marca cada punto al terminarlo.

## Fase 1 · Base (terminada)
- [x] Proyecto Laravel 13 con PHP 8.3+ (8.4 en producción)
- [x] Países, monedas, tipos de cambio (automático o manual) e idiomas configurables
- [x] Ajustes de tienda y tema (colores, bordes, tipografía, logo) con valores validados
- [x] Bootstrap 5.3.9 con Vite
- [x] Cabeceras de seguridad
- [x] Docker para desarrollo local y pruebas en GitHub Actions

## Fase 2 · Usuarios, roles y seguridad
- [ ] Registro, inicio de sesión, verificación de correo y recuperación de contraseña
- [ ] Roles y permisos: administrador, empleado, cliente; permisos por módulo (p. ej. editor de contenido e idiomas)
- [ ] Comando para crear el primer administrador
- [ ] Límite de intentos de inicio de sesión
- [ ] Panel de administración: ajustes de tienda, países, idiomas y tipos de cambio
- [ ] Registro de actividad (logs)

## Fase 3 · Catálogo e inventario
- [ ] Categorías y subcategorías
- [ ] Productos con variantes (talla, color...) y stock por variante
- [ ] Servicios con cotización y reserva de fecha/hora
- [ ] Movimientos de inventario con historial
- [ ] Búsqueda, filtros y paginación; página de producto
- [ ] Textos traducibles por idioma; imágenes optimizadas
- [ ] Datos de ejemplo (ropa y calzado)

## Fase 4 · Carrito, checkout y pedidos
- [ ] Carrito para invitados y usuarios (se une al iniciar sesión)
- [ ] Checkout como invitado o con cuenta
- [ ] Envíos por zona (departamento/provincia) y peso, preparado para conectar transportistas
- [ ] Pedidos con estados, historial del cliente y correos de confirmación
- [ ] Descuento de stock en una sola transacción

## Fase 5 · Pagos y comprobantes
- [ ] Transferencia con comprobante subido y pago contra entrega
- [ ] SINPE Móvil para Costa Rica
- [ ] Pasarelas (BAC Credomatic, Pagadito, PayPal) preparadas pero inactivas
- [ ] Comprobante de pedido en PDF

## Fase 6 · Extras y lanzamiento
- [ ] Cupones, reseñas, dashboard y reportes (PDF/Excel)
- [ ] Editor de diseño en el panel; exportar/importar el perfil de la tienda
- [ ] Términos y condiciones, privacidad y devoluciones
- [ ] SEO (URLs amigables, sitemap)
- [ ] Hosting, dominio, HTTPS y copias de seguridad
