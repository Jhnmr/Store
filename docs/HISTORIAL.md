# Historial del proyecto

Registro de lo que se ha hecho, de la más reciente a la más antigua.

## 2026-12-17 · Demo pública, capturas y análisis estático

- Demo pública gratuita en Render (`render.yaml`, `docker/demo/`, guía en `docs/DEMO.md`). `store:demo` acepta
  `STORE_DEMO_PUBLIC=true` para correr fuera del entorno local y le pone nombre y color a la tienda de muestra.
- Ilustraciones de muestra más claras: camiseta, polo, pantalón, tenis, sandalias, gorra, mochila y casa para los
  servicios (antes eran cilindros iguales y los servicios no tenían imagen).
- Portada sin imagen con un degradado del color principal de la tienda; menos espacio arriba en el teléfono.
- `TRUSTED_PROXIES` para servir bien con HTTPS detrás de un proxy.
- CI: pruebas con cobertura (pcov) y un job de Larastan nivel 5 (`vendor/bin/phpstan analyse`, en `require-dev`).
- README con GIF del recorrido, capturas de escritorio y teléfono, diagrama y badges.

## 2026-12-16 · Probar en local: arranques rápidos

- `probar-local.sh` solo instala composer y npm cuando cambian `composer.lock` o `package-lock.json` (o faltan
  `vendor/` y `node_modules/`), y solo recompila los estilos si cambió algo en `resources/`.

## 2026-12-16 · Correos y contraseñas de los usuarios de prueba

- `./probar-local.sh` pregunta una vez con qué correo entrar como administrador y como cliente, y lo guarda en el
  `.env` (`DEMO_ADMIN_EMAIL`, `DEMO_CUSTOMER_EMAIL`). Vacíos, siguen `admin@tienda.test` y `cliente@tienda.test`.
- `store:demo` conserva las contraseñas de una ejecución a otra; `--nuevas-contrasenas` las cambia.

## 2026-12-16 · Probar la tienda junto con Rastreo en local

- El contenedor de la tienda ahora llega a otros programas de tu computadora por `host.docker.internal`, para
  hablar con Rastreo cuando también corre en local (puerto 8090).
- Guía: `docs/PROBAR-EN-LOCAL.md`, sección 7. El ejemplo de puertos alternativos ya no usa los de Rastreo.

## 2026-12-16 · Conexión con Rastreo (entregas y transportistas)

- El sistema de transportistas vive ahora en su propia app, **Rastreo** (repositorio `Jhnmr/rastreo`). La tienda
  se conecta con tres variables (`RASTREO_URL`, `RASTREO_TOKEN`, `RASTREO_WEBHOOK_SECRET`); vacías, no cambia nada.
- Los pedidos a domicilio se mandan solos a Rastreo al pasar a pagado o en preparación, con el monto a cobrar si
  no están pagados. Si se cancelan en la tienda, se cancelan allá. Botón **Mandar a Rastreo ahora** por si falló.
- **Webhook `/webhooks/rastreo`** con firma: "en camino" marca el pedido como enviado y "entregado" como
  entregado (y pagado si el transportista cobró).
- El cliente ve **Rastrear mi pedido** en "Mi cuenta" y en los correos; el panel muestra el código y el último
  estado. Guía de conexión en `docs/RASTREO.md`.

## 2026-12-15 · Etapa 10: carritos abandonados y copias de seguridad en el panel

- **Marketing → Carritos abandonados**: carritos con productos sin tocar desde hace una hora (últimos 30 días),
  con cliente, productos, total y recordatorios enviados, más el número de compras hechas después de un
  recordatorio. Se ve con el permiso de pedidos; los ajustes, con el de ajustes.
- **Recordatorios por correo** (apagados al principio): un primer correo a las N horas y un segundo a las M horas,
  con un cupón opcional que solo se manda si sigue vigente. Solo a clientes con cuenta y correo verificado, como
  máximo dos por carrito, y la cuenta vuelve a cero si el cliente cambia algo. Cada correo trae un enlace firmado
  para dejar de recibirlos. Tarea `carts:remind` cada 15 minutos; también se puede mandar uno a mano.
- **Mi tienda → Copias de seguridad**: lista, crear ahora, descargar, borrar (la última no se puede) y cuántas
  guardar. Permiso nuevo **Copias de seguridad** (solo el administrador lo tiene al principio). Cada descarga y
  cada borrado queda en Actividad.
- **Copia fuera del servidor**: `STORE_BACKUPS_COPY_PATH` copia cada respaldo a otra carpeta (otro disco, Google
  Drive para escritorio, un NAS) y borra ahí las viejas. El panel dice si funciona.
- Guías nuevas "Carritos abandonados" y "Copias de seguridad".

## 2026-12-15 · Etapa 9: plantillas de tienda

- **Mi tienda → Plantillas** con seis estilos listos: Clásica, Moda y ropa, Comida y restaurante, Servicios y citas,
  Tecnología y Natural y belleza. Cada tarjeta muestra una miniatura con los colores, la letra y los bordes.
- Una plantilla cambia los colores, la letra, los bordes y los bloques del inicio. No toca productos, páginas,
  menú, pie de página ni el logo.
- **Vista previa** (`/?plantilla=moda`): solo quien puede cambiar ajustes ve la tienda con la plantilla; no se
  guarda nada y los enlaces mantienen la vista previa. El service worker no guarda esas páginas.
- **Usar esta plantilla** guarda antes cómo estaba la tienda en el Historial, así que se deshace con un toque. Si
  había un borrador en el Editor visual, su inicio pasa a ser el de la plantilla.
- Los botones con borde (por ejemplo «Mi cuenta» y «Carrito») ahora usan el color principal de la tienda.
- Guía nueva "Plantillas".

## 2026-12-15 · Etapa 8: editor visual con vista previa

- **Mi tienda → Editor visual** con tres pestañas: Inicio, Menú y Pie de página. Cada una es una lista de bloques
  que se ordena arrastrando (SortableJS, funciona con el dedo en el celular) o con flechas ↑ ↓, se oculta sin
  borrar y se edita en el lugar (textos por idioma, enlaces, imágenes).
- Bloques del inicio: portada (con imagen de fondo opcional), banner con imagen, categorías, productos (destacados
  o más nuevos), texto, sucursales y botón de WhatsApp. Menú y pie: Tienda, una categoría, una página, Sucursales,
  Ayuda, Soporte, otro enlace; en el pie también las páginas legales y un texto propio.
- Los cambios se guardan solos como **borrador** y se ven en la **vista previa** (celular 390 px o computadora
  1280 px, reducida a la pantalla). La tienda cambia al pulsar **Publicar**; publicar queda en el Historial.
- Una tienda nueva se ve igual que antes: los bloques por defecto están en `config/store.php` (`layout`).

## 2026-12-15 · Etapa 7: historial y deshacer cambios

- Cada vez que se guarda un producto, categoría, página, sucursal, cupón, los ajustes, el diseño o los métodos de
  pago, se anota cómo estaba antes (quién y cuándo). Se guardan las últimas 50 versiones de cada cosa.
- El aviso verde de "guardado" trae el botón **Deshacer**.
- Botón **Historial** en cada pantalla de edición: muestra qué campos cambiaron (en esa versión y ahora; los colores
  con su muestra) y **Volver a esta versión**. Volver también queda guardado, así que se puede deshacer.
- No se versionan las fotos ni el stock ni las variantes. Los archivos de logo e ícono ya no se borran al
  reemplazarlos, para poder recuperarlos.
- Guía nueva "Historial y deshacer".

## 2026-12-15 · Etapa 6: sucursales, días no laborables y vacaciones

- **Sucursales** (Mi tienda → Sucursales): nombre, dirección, ciudad, enlace de Google Maps (solo se aceptan
  enlaces de Google Maps), teléfono, WhatsApp Business, correo, horario e indicaciones por idioma, y hasta 6 fotos
  (se reducen y se guardan en WebP sin metadatos). Página pública `/sucursales` con botones **Cómo llegar**,
  **WhatsApp**, **Llamar** y **Correo**; aparece en el menú y el pie de la tienda cuando hay alguna activa.
- **Días no laborables**: los días sin horario de atención (p. ej. sábado) y los bloqueados son días sin trabajo.
  Esos días la tienda sigue vendiendo y muestra "Hoy no trabajamos. Puedes comprar igual: revisaremos tu pedido el
  lunes 21/12." El mismo aviso sale al terminar la compra y en el correo de confirmación. Se puede apagar.
- **Vacaciones**: en Horario y vacaciones se bloquea un rango de días (hasta 120) con su motivo; los días seguidos
  se muestran juntos y se quitan de una vez. "Horario de atención" ahora se llama "Horario y vacaciones".
- Guías nuevas "Horario, feriados y vacaciones" y "Sucursales".

## 2026-12-15 · Etapa 5: roles de contador, agente de inventario y transportista; horas extra

- Roles nuevos listos para usar (y permisos que se pueden combinar en cualquier rol):
  - **Contador**: ve pedidos, comprobantes, el PDF de cada pedido y los reportes (Excel y PDF), sin poder cambiar
    nada. En el pedido ve un aviso de solo lectura en lugar de los formularios.
  - **Agente de inventario**: entra a Catálogo → Inventario y hace entradas, salidas y conteos, sin editar productos.
  - **Transportista**: pantalla **Mis entregas** pensada para el celular, con solo sus pedidos, botón para abrir la
    dirección en Google Maps, llamar o escribir por WhatsApp al cliente, el monto a cobrar si es pago contra
    entrega, y botones **Voy en camino** y **Entregado** (el cliente recibe el aviso por correo). Si cobró,
    lo marca y el pedido queda pagado.
- En el pedido, quien gestiona pedidos elige el **transportista**; a esa persona le llega un correo.
- **Horas extra**: cada persona registra las suyas (día, horas y qué hizo; hasta 60 días atrás) en
  Equipo → Mis horas extra. Quien tiene el permiso "Aprobar horas extra" las aprueba o rechaza con nota en
  Equipo → Horas extra del equipo, ve el total del mes por persona y descarga el Excel del mes. Nadie aprueba sus
  propias horas, salvo el administrador.
- Salud de la cuenta: entregas asignadas hace más de 2 días (para el transportista) y horas extra sin revisar
  por más de 7 días (para quien las aprueba).
- Guías nuevas "Entregas con transportista" y "Horas extra"; la guía de equipo explica cada rol.
- Las tiendas que ya existen reciben los permisos y roles nuevos con `php artisan migrate`.

## 2026-12-15 · Etapa 4: panel de vendedor, salud de la cuenta, ayuda y soporte

- Menú de la tienda adaptado al celular: marca, carrito y botón de menú; lo demás se despliega. Nuevo enlace "Ayuda".
- Menú del panel agrupado como un "seller central": Ventas, Catálogo, Clientes, Marketing, Finanzas, Mi tienda,
  Equipo y Ayuda. En el celular se abre como menú lateral. Cada persona ve solo las secciones de su rol.
- Inicio del panel con **salud de la cuenta** (puntaje de 0 a 100 y semáforo): pedidos pagados sin preparar,
  comprobantes y cotizaciones sin revisar, soporte sin responder, productos agotados o sin foto, reseñas pendientes,
  tipos de cambio viejos y última copia de seguridad. Y **primeros pasos** para dejar lista una tienda nueva.
- **Guías de ayuda** en Markdown (`resources/help/{es,en}/{panel,clientes}`): 13 para el panel y 5 para compradores.
  Botón ⓘ junto al título de cada sección del panel con un resumen y enlace a la guía. Página pública `/ayuda`.
- **Soporte** con solicitudes y conversación: clientes con cuenta (también en "Mi cuenta → Soporte"), invitados con
  un enlace privado por correo, y el personal desde "Pedir ayuda" (se marcan como internas). Bandeja en
  Clientes → Soporte con filtros y búsqueda; al responder, el cliente recibe un correo. Permiso nuevo
  "Atender las solicitudes de soporte" para administrador y empleado.

## 2026-12-15 · Etapa 3: modo oscuro y app instalable (PWA)

- Modo oscuro automático según el sistema del cliente, con un botón (claro, oscuro o automático) en la tienda y en
  el panel; se recuerda en el navegador y se aplica antes de dibujar la página, sin parpadeo. En Diseño el dueño
  elige si los clientes pueden escoger o si la tienda va siempre en claro u oscuro. En oscuro se usan los fondos de
  Bootstrap y el color principal aclarado para los enlaces.
- App instalable: manifiesto con el nombre y los colores de la tienda, e íconos de 192 y 512 px hechos con el logo
  (o con la inicial del nombre si no hay logo). Botón "Instalar la app en tu celular" en el pie de página; en
  iPhone muestra los pasos.
- Sin conexión: la app guarda las páginas de la tienda que ya se visitaron (inicio, categorías, productos y páginas
  legales; nunca la cuenta, el carrito, el pago ni el panel) y las fotos vistas. Si se pide otra página, sale
  "Estás sin conexión" con la lista de páginas disponibles. Las páginas guardadas se borran al cerrar sesión.
- "Agregar al carrito" sin conexión se guarda en el dispositivo y se envía solo cuando vuelve internet.

## 2026-12-15 · Etapa 2: "Mi cuenta", lista de deseos, avisos de stock y WhatsApp

- "Mi cuenta" ahora es un tablero: saludo con foto de perfil (o iniciales) y pestañas de pedidos, lista de deseos,
  avisos de stock, reservas y cotizaciones. Los datos personales, la foto y la contraseña quedan detrás del botón
  "Editar mis datos", que se abre solo si hubo un error al guardarlos. Se puede enlazar a una pestaña (`/cuenta#deseos`).
- Foto de perfil: se reduce a 400 px y se guarda en WebP sin metadatos. Aparece también en el botón "Mi cuenta".
- Lista de deseos: corazón en cada tarjeta y en la ficha del producto; se marca sin recargar la página.
  Los invitados que lo tocan van a iniciar sesión.
- "Avísame cuando haya stock": cuando la variante elegida está agotada, invitados (con su correo) y clientes (con un
  clic) piden un aviso. Al reabastecer, por cualquier motivo, se envía un solo correo por persona.
- Botón de WhatsApp en la ficha del producto ("Preguntar por WhatsApp") y en el pedido ("Consultar mi pedido por
  WhatsApp"), con el mensaje ya escrito. Solo aparece si en Ajustes hay un número de WhatsApp.

## 2026-12-15 · Etapa 1: arreglos rápidos y avisos amigables

- Botón de ojo para ver u ocultar la contraseña en inicio de sesión, registro, recuperar contraseña y "Mi cuenta".
  Se vuelve a ocultar antes de enviar el formulario.
- Fotos grandes: PHP en Docker aceptaba solo 2 MB aunque la tienda permite 5 MB, y daba un error en blanco.
  Ahora `docker/php/uploads.ini` sube el límite (Nginx igual), y el navegador achica las fotos de más de 2000 px
  o 1,5 MB antes de subirlas. Si aun así pesan demasiado, se avisa antes de enviar.
- Páginas de error propias y en el idioma de la tienda: 403, 404, 413 (archivo muy grande), 419 (sesión vencida),
  429, 500 y 503. Funcionan aunque falle la base de datos.
- Avisos tipo "toast" para los mensajes de éxito, y aviso permanente cuando se va el internet. Mientras no hay
  conexión, los formularios no se envían y se explica por qué.
- Carrito: el botón "Cambiar" sí guardaba pero no avisaba nada. Ahora hay botones − y + que guardan solos, y
  siempre sale un mensaje ("Cantidad actualizada", "Solo hay 5 unidades disponibles; ajustamos tu carrito").
- Clientes con sesión iniciada ven las unidades disponibles en la ficha del producto (se actualizan cada 20
  segundos) y en el carrito. Los invitados siguen viendo solo "Disponible" o "Agotado".

## 2026-12-14 · Probar la tienda en local

- `probar-local.sh`: un solo comando que revisa Docker, crea el `.env` con una contraseña de base de datos al azar,
  levanta la aplicación, MySQL 8.4 y Mailpit, compila los estilos, crea las tablas y carga los datos de prueba.
- `php artisan store:demo` (solo en entorno local): productos y servicios de ejemplo, 28 pedidos de los últimos
  30 días, el cupón `PRUEBA10`, transferencia y SINPE Móvil con datos de prueba, y cuatro usuarios (administrador,
  empleado, editor y cliente) con contraseñas nuevas al azar en cada ejecución.
- Docker: los archivos que crea el contenedor quedan a nombre de tu usuario, puertos configurables
  (`APP_PORT`, `FORWARD_DB_PORT`) y servicio de Node para compilar sin instalar nada.
- Las pruebas se ejecutaron también contra MySQL 8.4 (antes solo SQLite) y se corrigió un error: en MySQL la búsqueda
  de productos distinguía mayúsculas ("pantalón" no encontraba "Pantalón").
- Guía para principiantes en `docs/PROBAR-EN-LOCAL.md`.

## 2026-12-14 · Fase 6b: páginas legales, SEO, clonar la tienda y publicación

- Páginas de contenido editables por el rol de contenido, en cada idioma, con formato Markdown seguro (se elimina
  el HTML y los enlaces `javascript:`). Plantillas iniciales de términos, privacidad (Ley 787 de Nicaragua y
  Ley 8968 de Costa Rica) y devoluciones, con marcadores como `{tienda}` y `{correo}` que toman los datos de la
  tienda. Enlaces en el pie de página y aviso de términos al confirmar la compra.
- SEO: descripción, enlace canónico, Open Graph y tarjeta de Twitter en cada página; datos estructurados de
  producto (precio, disponibilidad y estrellas); `sitemap.xml` y `robots.txt` generados (fuera de producción
  bloquea todo).
- Perfil de la tienda: exportar e importar (panel y comandos) ajustes, diseño con logo e ícono, países, monedas,
  idiomas y páginas. No incluye datos de pago ni la moneda base, y cada valor importado se valida.
- `php artisan store:backup`: ZIP diario con la base de datos y los archivos subidos; conserva las últimas 14.
- Guía `docs/PUBLICAR.md` para un servidor de ~US$ 15–20 al mes, con HTTPS, correo, tareas y copias fuera del servidor.
- Corrección: la imagen de Docker no tenía soporte WebP en GD (las imágenes subidas habrían fallado); se agregó,
  junto con el cliente de MySQL para las copias.

## 2026-12-14 · Fase 6a: cupones, reseñas y reportes

- Cupones: porcentaje, monto fijo o envío gratis, con fechas de vigencia (en la zona horaria de la tienda),
  compra mínima, usos en total y usos por cliente (por correo). Se aplican en el carrito; al confirmar el pedido
  se vuelven a validar con el cupón bloqueado, y si ya no valen se quitan con un aviso. El pedido guarda el código
  y el descuento; el impuesto se calcula sobre el subtotal con descuento. Un cupón usado no se borra: se desactiva.
- Reseñas: solo clientes con cuenta verificada que compraron el producto (pedido pagado o más avanzado), una por
  producto, editable. Todas pasan por moderación (permiso de contenido) y se publican con nombre e inicial del
  apellido. Se pueden apagar o abrir a todos los clientes en Ajustes.
- Inicio del panel: pendientes según los permisos de cada persona (pagos, comprobantes, pedidos por preparar,
  cotizaciones, reservas, stock bajo, reseñas) y ventas de los últimos 30 días.
- Reportes de ventas por periodo (máximo un año): ventas, cobrado, ticket promedio, descuentos, ventas por día,
  productos más vendidos, por forma de pago y por país. Descarga en PDF y en Excel (OpenSpout).

## 2026-12-14 · Fase 5: pagos y comprobantes

- Formas de pago como módulos: cada una es una clase registrada en `config/store.php` y se activa, se limita a
  ciertos países y recibe sus instrucciones (cuentas, número SINPE) en el panel, en cada idioma.
- Incluidas: transferencia o depósito bancario y SINPE Móvil (solo Costa Rica por defecto), ambas con comprobante;
  pago contra entrega o al retirar (activo por defecto). BAC Credomatic, Pagadito y PayPal aparecen como
  pasarelas "sin conectar" y no se pueden activar hasta escribir su integración.
- El cliente elige la forma de pago al comprar. El pedido guarda las instrucciones que vio, así un cambio de cuenta
  no altera pedidos anteriores.
- Comprobantes de pago: el cliente sube foto o PDF (máximo 5 MB, hasta 5 por pedido) desde la página del pedido o
  el enlace firmado del correo, válido 30 días. Se guardan fuera de la carpeta pública y solo el personal los ve.
- Panel: estado del pago en cada pedido, filtro "Comprobantes por revisar", aprobar (el pedido pasa a pagado) o
  rechazar con un motivo que recibe el cliente por correo.
- Comprobante del pedido en PDF para el cliente y el panel, en el idioma del pedido. Aclara que no es factura fiscal.
- Página "Métodos de pago" en el panel, con permiso de ajustes.

## 2026-12-14 · Fase 4: carrito, checkout, envíos y pedidos

- Carrito guardado en la base de datos. Los invitados se identifican por su sesión; al iniciar sesión, su carrito
  se une al de la cuenta. Las cantidades nunca pasan del stock ni del máximo por artículo (20, configurable), y lo
  que deja de venderse se quita con un aviso.
- Departamentos de Nicaragua (17) y provincias de Costa Rica (7) cargados con `db:seed`.
- Envíos: zonas por país con sus departamentos/provincias, tarifas por peso, tiempo de entrega y envío gratis desde
  un subtotal; retiro en tienda opcional. Los cálculos los hacen "proveedores" intercambiables, así una
  transportadora se conecta agregando una clase sin tocar el checkout.
- Checkout con o sin cuenta: datos de contacto, dirección (solo si es a domicilio) y forma de entrega, que se
  recalcula al elegir el departamento/provincia.
- Pedido en una sola transacción: copia precios y nombres, descuenta el stock con bloqueo de fila y, si alguien
  compró las últimas unidades, no se crea nada. Guarda la moneda y el tipo de cambio del cliente.
- Impuesto del país (hoy 0 %), incluido o sumado según el país.
- Estados: pendiente de pago, pagado, en preparación, enviado, entregado o cancelado, con transiciones
  permitidas e historial. Cancelar devuelve el stock.
- Panel: pedidos con filtros y conteo por estado, detalle, número de guía, notas internas; zonas de envío.
- Correos: pedido recibido (cliente y tienda) y cada cambio de estado. Mi cuenta muestra los pedidos.

## 2026-12-14 · Fase 3b: servicios con cotización y reserva

- Cada servicio se contrata por cotización, por reserva o de ambas formas; los de reserva tienen una duración.
- Cotizaciones: el cliente (con o sin cuenta) describe el trabajo, el lugar, la fecha deseada y sube hasta 3 fotos.
  Las fotos van al disco privado y solo las ve el personal. El personal responde con un precio (en USD, que el
  cliente ve en su moneda) y un mensaje que le llega por correo.
- Reservas: horario de atención semanal con varios tramos por día, días bloqueados, cada cuánto se ofrecen horas,
  cuántas reservas se atienden a la vez, anticipación mínima y hasta cuántos días adelante. Un turno no se puede
  tomar dos veces aunque dos clientes reserven al mismo tiempo.
- Estados: cotización nueva, en revisión, cotizada, aceptada, rechazada o cancelada; reserva por confirmar,
  confirmada, realizada o cancelada. Cada cambio de una reserva avisa al cliente por correo.
- Correos al cliente en su idioma y avisos a la tienda (correo de avisos o de contacto). Si el correo falla, la
  solicitud se guarda igual y el error queda en el log.
- Mi cuenta muestra las reservas y cotizaciones del cliente; puede cancelar una reserva con la anticipación mínima.
- Formularios protegidos con límite de envíos y un campo trampa para robots.
- Servicios de ejemplo opcionales: `php artisan db:seed --class=DemoServicesSeeder`.

## 2026-12-14 · Fase 3a: catálogo e inventario

- Categorías y subcategorías a cualquier profundidad; una categoría no puede quedar dentro de sí misma y solo se
  elimina si está vacía (si no, se desactiva).
- Productos físicos y servicios con nombre, resumen y descripción en cada idioma, marca, peso, precio y precio
  anterior (descuento). Hasta 8 imágenes por producto, convertidas a WebP y reducidas a 1600 px.
- Opciones (talla, color...) escritas como "Negro | Black". Se crea una variante por combinación (máximo 100), cada
  una con su SKU, precio propio opcional, estado y stock. Cambiar las opciones conserva el stock de las
  combinaciones que siguen existiendo.
- Inventario: el stock solo cambia por movimientos (sumar, restar o fijar tras un conteo) con motivo, nota,
  usuario y stock resultante. Nunca queda negativo; la fila se bloquea durante el cambio.
- Tienda pública: `/tienda` con categorías, búsqueda (nombre, marca, SKU), filtro de precio en la moneda del
  visitante y orden; ficha de producto con galería y selector de variantes; inicio con destacados y categorías.
- Datos de ejemplo opcionales: `php artisan db:seed --class=DemoCatalogSeeder` (10 productos de ropa y calzado).
- Los productos eliminados se archivan (borrado lógico) para no romper pedidos futuros.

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
