# Hoja de ruta

Lo que falta por hacer, por fases. Se marca cada punto al terminarlo.

## Fase 1 · Base (terminada)
- [x] Proyecto Laravel 13 con PHP 8.3+ (8.4 en producción)
- [x] Países, monedas, tipos de cambio (automático o manual) e idiomas configurables
- [x] Ajustes de tienda y tema (colores, bordes, tipografía, logo) con valores validados
- [x] Bootstrap 5.3.9 con Vite
- [x] Cabeceras de seguridad
- [x] Docker para desarrollo local y pruebas en GitHub Actions

## Fase 2 · Usuarios, roles y seguridad (terminada)
- [x] Registro, inicio de sesión, verificación de correo y recuperación de contraseña
- [x] Roles y permisos: administrador, empleado, editor, cliente; permisos por módulo
- [x] Comando para crear el primer administrador (`php artisan store:create-admin`)
- [x] Límite de intentos de inicio de sesión
- [x] Panel de administración: ajustes, diseño, países, idiomas, monedas, usuarios, roles
- [x] Registro de actividad (logs)
- [ ] Pendiente para más adelante: verificación en dos pasos para el personal

## Fase 3 · Catálogo, inventario y servicios (terminada)
- [x] Categorías y subcategorías
- [x] Productos con variantes (talla, color...) y stock por variante
- [x] Movimientos de inventario con historial
- [x] Búsqueda, filtros y paginación; página de producto
- [x] Textos traducibles por idioma; imágenes optimizadas
- [x] Datos de ejemplo (ropa y calzado)
- [x] Servicios con cotización y reserva de fecha/hora

## Fase 3 · Pendiente para más adelante
- [ ] Correos en cola (worker) cuando el hosting lo permita; hoy se envían al momento

## Fase 4 · Carrito, checkout y pedidos (terminada)
- [x] Carrito para invitados y usuarios (se une al iniciar sesión)
- [x] Checkout como invitado o con cuenta
- [x] Envíos por zona (departamento/provincia) y peso, preparado para conectar transportistas
- [x] Pedidos con estados, historial del cliente y correos de confirmación
- [x] Descuento de stock en una sola transacción
- [ ] Pendiente para más adelante: proveedor de envío por distancia o de una transportadora
- [ ] Pendiente para más adelante: borrar carritos abandonados viejos

## Fase 5 · Pagos y comprobantes
- [x] Transferencia con comprobante subido y pago contra entrega
- [x] SINPE Móvil para Costa Rica
- [x] Pasarelas (BAC Credomatic, Pagadito, PayPal) preparadas pero inactivas
- [x] Comprobante de pedido en PDF

## Fase 6 · Extras y lanzamiento
- [x] Cupones, reseñas, dashboard y reportes (PDF/Excel)
- [x] Editor de diseño en el panel; exportar/importar el perfil de la tienda
- [x] Términos y condiciones, privacidad y devoluciones (plantillas editables)
- [x] SEO (URLs amigables, sitemap)
- [x] Copias de seguridad y guía de publicación (`docs/PUBLICAR.md`)
- [x] Probar la tienda en local con un solo comando y datos de prueba (`docs/PROBAR-EN-LOCAL.md`)
- [ ] Contratar hosting y dominio, y publicar (lo hace el dueño con la guía)

## Después del lanzamiento
- [ ] Verificación en dos pasos para el personal
- [ ] Zonas y precios de envío reales; conectar una transportadora
- [ ] Conectar una pasarela de pago cuando haya contrato (BAC, Pagadito o PayPal)
- [ ] Factura electrónica cuando el negocio tenga RUC

## Plan de mejoras (seller central)

- [x] Etapa 1 · Ver contraseña, fotos grandes, páginas de error, avisos sin internet, carrito y stock en vivo
- [x] Etapa 2 · "Mi cuenta", lista de deseos, aviso de stock y WhatsApp
- [x] Etapa 3 · Modo oscuro y app instalable (PWA) con modo sin conexión
- [x] Etapa 4 · Panel de vendedor ordenado, salud de la cuenta, ayuda y soporte
- [x] Etapa 5 · Roles de contador, agente de inventario y transportista; horas extra
- [x] Etapa 6 · Ubicaciones con fotos, mapa y WhatsApp; días no laborables y vacaciones
- [x] Etapa 7 · Historial de cambios y deshacer
- [x] Etapa 8 · Editor visual de bloques con vista previa
- [x] Etapa 9 · Plantillas de tienda
- [x] Etapa 10 · Carritos abandonados y copias de seguridad desde el panel

## Plan de transportistas

- [x] Etapa 11 · Código y página de seguimiento, prueba de entrega (foto, firma), entregas fallidas y WhatsApp
- [ ] Etapa 12 · Ficha del transportista (licencias, vehículo, documentos), zonas y asignación, ruta del día, ubicación y mapa para administradores, rol Despachador
- [ ] Etapa 13 · Pago al transportista (por entrega, km y zona), cierre de caja, gastos, reportes y calificación
- [ ] Etapa 14 · Reembolsos y devoluciones con reglas automáticas, guías y páginas de ayuda
