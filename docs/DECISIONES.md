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

## 2026-12-14 · Todo producto tiene al menos una variante
El stock, el SKU y el precio propio viven siempre en la variante; un producto sin opciones tiene una variante
"única". Así el carrito, los pedidos y el inventario tratan igual a todos los productos.

## 2026-12-14 · El stock solo cambia por movimientos
`InventoryService` es la única forma de cambiar el stock: bloquea la fila, rechaza quedar en negativo y guarda un
movimiento con motivo, usuario y stock resultante. El motivo "Venta" queda reservado para los pedidos.

## 2026-12-14 · Textos por idioma en columnas JSON
Nombres y descripciones se guardan como `{"es": "...", "en": "..."}`. Si falta un idioma se muestra el de
respaldo. Agregar un idioma nuevo no requiere cambiar la base de datos. Los acentos se guardan sin escapar para que
la búsqueda funcione.

## 2026-12-14 · Opciones con "Español | English"
Para no complicar el formulario, cada opción y valor se escribe una sola vez con sus idiomas separados por `|`, en el
orden de los idiomas configurados. El texto en el idioma de respaldo identifica la opción, así que corregir la
traducción al inglés no borra variantes ni stock.

## 2026-12-14 · Imágenes re-codificadas a WebP
Toda imagen subida se decodifica y se vuelve a codificar (Intervention Image con GD). Esto reduce el peso, quita
metadatos como la ubicación GPS y descarta cualquier contenido escondido en el archivo.

## 2026-12-14 · Productos eliminados se archivan
Se usa borrado lógico: el producto desaparece de la tienda y del panel, pero sigue existiendo para los pedidos y el
historial de inventario.

## 2026-12-14 · Reservas en la zona horaria de la tienda, guardadas en UTC
El horario, los turnos y los correos usan la zona horaria de la tienda (Managua por defecto, editable en
Horario de atención). En la base de datos las horas se guardan en UTC para que cambiar de servidor no las mueva.

## 2026-12-14 · Capacidad común para todas las reservas
"Reservas a la vez" limita cuántos servicios se atienden al mismo tiempo, sin importar cuál. Encaja con un
negocio pequeño donde el mismo equipo hace todos los trabajos. Si más adelante hay equipos por servicio, se puede
agregar capacidad por servicio.

## 2026-12-14 · Un candado al reservar
Antes de crear la reserva se toma un candado (`Cache::lock`) y se vuelve a comprobar que el turno siga libre,
así dos clientes no pueden quedarse con el mismo turno.

## 2026-12-14 · Fotos de cotizaciones en el disco privado
Pueden mostrar casas o personas, así que no se publican: se guardan en `storage/app/private` y solo se
muestran a quien tiene el permiso de pedidos.

## 2026-12-14 · Cotizaciones y reservas usan el permiso de pedidos
Son la forma en que se "vende" un servicio, así que las gestiona quien gestiona pedidos (administrador y
empleado). No hizo falta un permiso nuevo.

## 2026-12-14 · Correos enviados al momento
Con un hosting de unos 20 USD al mes puede no haber un proceso en segundo plano para colas. Los correos se
envían en la misma solicitud y, si fallan, no impiden guardar la cotización o la reserva.

## 2026-12-14 · Carrito en la base de datos
Guardarlo en la base (y no solo en la sesión) permite unirlo al de la cuenta al iniciar sesión y, más adelante,
recordar carritos abandonados. El invitado se identifica con un código aleatorio en su sesión.

## 2026-12-14 · Envíos con proveedores intercambiables
`ShippingCalculator` junta las opciones de cada proveedor listado en `config/store.php` → `shipping.providers`.
Hoy hay dos: retiro en tienda y tarifas por zona y peso. Para cobrar por distancia o usar una transportadora se
agrega otra clase con la interfaz `ShippingProvider`. El checkout no cambia.

## 2026-12-14 · El pedido copia los datos
Nombre, variante, SKU, precio y peso de cada artículo se copian al pedido, junto con la moneda y el tipo de
cambio del cliente. Si después cambia el producto o el tipo de cambio, el pedido sigue mostrando lo que se compró y
cuánto costó.

## 2026-12-14 · El stock se descuenta al confirmar el pedido
Se descuenta al crear el pedido (aunque falte el pago) para no vender dos veces la misma unidad. Si el pedido se
cancela, el stock vuelve con el motivo "Pedido cancelado".

## 2026-12-14 · Pago coordinado mientras llegan los métodos de pago
Hasta la fase 5 los pedidos quedan "pendientes de pago" y la tienda coordina el cobro con el cliente.


## 2026-12-14 · Formas de pago como módulos
Cada forma de pago es una clase que hereda de `PaymentMethod` y se registra en `config/store.php`. Una pasarela
nueva (BAC, Pagadito, PayPal u otra) se agrega escribiendo su clase con el cobro, la confirmación y los reembolsos;
mientras no esté conectada, el panel no deja activarla.

## 2026-12-14 · Las cuentas bancarias no van en el código
Los números de cuenta y de SINPE se escriben en el panel y se guardan en los ajustes. El registro de actividad
anota qué ajuste cambió, no su contenido. Así el repositorio puede ser público sin exponer datos de pago.

## 2026-12-14 · Comprobantes privados y enlaces firmados
Los comprobantes de pago se guardan en el disco privado y se sirven solo al personal con permiso de pedidos.
Las imágenes se vuelven a codificar (sin metadatos) y los PDF solo se descargan, no se muestran en el navegador.
Un invitado ve su pedido en la sesión con que compró o con el enlace firmado del correo, que vence a los 30 días.

## 2026-12-14 · Comprobante de pedido, no factura
Por ahora el negocio no tiene RUC, así que el PDF es un comprobante de pedido y lo dice. Cuando haya RUC se
agrega la factura (numeración autorizada por la DGI) como otro documento, sin cambiar los pedidos.

## 2026-12-14 · Cupones sobre el subtotal
El descuento se aplica al subtotal de productos, nunca lo deja en negativo, y el impuesto se calcula sobre lo que
queda. El envío gratis "desde un monto" también mira el subtotal con descuento. Los cupones los crea quien tiene
permiso de ajustes (no los empleados), porque cada cupón es dinero que la tienda deja de cobrar.

## 2026-12-14 · Reseñas solo de compradores y siempre moderadas
Pedir una compra pagada evita reseñas falsas o de competidores; moderar todas evita publicar datos personales o
insultos. El nombre público es nombre e inicial del apellido.

## 2026-12-14 · Reportes en la moneda base y Excel sin fórmulas
Los reportes suman en USD, la moneda en que se guardan los precios, para no mezclar tipos de cambio. En el Excel
todo texto se escribe como texto: un nombre de cliente que empiece con "=" no se ejecuta como fórmula.

## 2026-12-14 · Páginas en Markdown sin HTML
Quien edita contenido no necesita saber HTML y tampoco puede meter scripts: el Markdown se convierte quitando
todo HTML y los enlaces inseguros. Las plantillas legales son un punto de partida y lo dicen; no son asesoría legal.

## 2026-12-14 · El perfil clona la identidad, no el negocio
Para crear otra tienda (zapatos, servicios) se copia lo que la define: ajustes, diseño, países, monedas, idiomas y
páginas. No viajan productos, pedidos, clientes, datos de pago ni la moneda base (cambiarla rompería los precios).
Al importar, cada valor pasa por la misma validación que en el panel y el logo se vuelve a codificar.

## 2026-12-14 · Copias en ZIP y fuera del servidor
Una copia diaria con la base de datos y los archivos subidos, con permisos solo para el dueño del proceso. La
guía insiste en copiarla fuera del servidor (rclone), porque una copia en la misma máquina no protege de perderla.

## 2026-12-14 · Usuarios de prueba sin contraseñas conocidas
`store:demo` solo funciona con `APP_ENV=local` y genera contraseñas al azar; se muestran en
pantalla y se guardan en `storage/app/private` con permisos solo para el dueño. Así nunca existe una cuenta con una
contraseña publicada en el repositorio, aunque el `.env` de pruebas llegara por error a un servidor.

Actualización 2026-12-16: la contraseña se crea la primera vez y se conserva en las siguientes ejecuciones (se lee
del archivo privado y se comprueba contra el hash); `--nuevas-contrasenas` la cambia. Los correos del administrador
y del cliente de prueba se leen del `.env` (`DEMO_ADMIN_EMAIL`, `DEMO_CUSTOMER_EMAIL`) en vez de escribirse en el
código, porque el repositorio es público y no debe llevar correos personales.

## 2026-12-14 · Búsqueda en columnas traducibles igual en SQLite y MySQL
Los nombres traducibles se guardan como JSON. MySQL compara JSON en binario (distingue mayúsculas y acentos), así que
la búsqueda usa `whereJsonLike`, que en MySQL convierte la columna a texto con la intercalación `utf8mb4_unicode_ci`.
La integración continua sigue en SQLite por rapidez; antes de cada fase grande conviene correr las pruebas en MySQL.

## 2026-12-15 · Unidades disponibles solo para clientes con sesión
Mostrar el stock exacto a cualquiera deja que la competencia vea cuánto vende la tienda. Por eso los invitados ven
"Disponible" o "Agotado", y solo los clientes con cuenta ven cuántas unidades quedan. La ficha consulta
`/producto/{slug}/stock` cada 20 segundos mientras la pestaña está visible (sin WebSockets, para que funcione en
cualquier hosting), con un límite de 30 consultas por minuto.

## 2026-12-15 · Las fotos se achican en el navegador
En lugar de pedir al vendedor que reduzca sus fotos, el navegador las lleva a 2000 px como máximo antes de subirlas
(WebP si eran PNG, para no perder la transparencia; JPEG en los demás casos). El servidor sigue validando el tamaño
igual que antes. El ícono de la pestaña no se toca porque debe ser PNG.

## 2026-12-15 · Avisos de stock desde el servicio de inventario
El aviso se dispara en `InventoryService`, que es la única puerta para cambiar el stock, así que funciona igual al
reabastecer, al corregir un conteo o al cancelar un pedido. Se envía después de confirmar la transacción y un correo
que falla no bloquea el ajuste. Cada persona recibe un solo aviso por variante: si quiere otro, lo vuelve a pedir.

## 2026-12-15 · WhatsApp con enlaces wa.me
Los botones usan enlaces `wa.me` con el mensaje ya escrito: no cuestan nada, no necesitan cuenta de empresa ni API y
abren la app en el celular o WhatsApp Web en la computadora. Si más adelante se quiere responder automáticamente, se
puede conectar la API de WhatsApp Business sin cambiar los botones.

## 2026-12-15 · Qué guarda la app para verse sin internet
Las páginas siempre se piden primero a la tienda, para que precios y stock estén al día; la copia guardada solo se usa
sin conexión. Se guardan únicamente páginas públicas (inicio, catálogo, productos y páginas legales), las últimas 40,
y nunca la cuenta, el carrito, el pago ni el panel, porque tienen datos personales. Al cerrar sesión se borran.
El service worker se arma en `/sw.js` desde Laravel para conocer los nombres de los estilos compilados y cambiar de
versión con cada compilación, así los clientes reciben los cambios sin tener que reinstalar.

## 2026-12-15 · Íconos de la app generados desde el diseño
El ícono se crea con el logo de la tienda sobre su color de fondo (o la inicial del nombre sobre el color principal)
y se guarda en `storage/app/private/pwa`. Así cada tienda clonada tiene su propio ícono sin subir nada más, y cambiar
el logo o los colores genera uno nuevo.

## 2026-12-15 · Guías de ayuda como archivos Markdown
Las guías son textos largos, así que no van en `lang/*.json` sino en `resources/help/{idioma}/...`, un archivo por
guía e idioma (si falta una traducción se muestra la de español). Se revisan en GitHub como cualquier cambio y se
convierten a HTML sin permitir HTML propio ni enlaces inseguros. El botón ⓘ del panel elige la guía según la ruta.

## 2026-12-15 · Soporte para invitados con clave privada
Un cliente sin cuenta ve su solicitud con un enlace que lleva una clave aleatoria de 40 caracteres (se compara en
tiempo constante). Sin la clave la página responde "no encontrada", igual que si no existiera. Con cuenta basta
iniciar sesión. Lo que pide el personal desde el panel usa el mismo formulario y se marca como interno.

## 2026-12-15 · Salud de la cuenta con tiempos fijos
Los límites (48 horas para preparar un pedido pagado, 24 horas para responder soporte o revisar un comprobante,
3 días para reseñas) están en `App\Services\Seller\AccountHealth`. Son razonables para una tienda pequeña; si
algún negocio necesita otros, se pueden pasar a `config/store.php`.

## 2026-12-15 · Ver sin cambiar: habilidades compuestas
Para que el contador vea pedidos y reportes sin poder cambiarlos no se duplicaron pantallas: las rutas de solo
lectura piden la habilidad `view-orders` (gestionar pedidos **o** ver finanzas) y las que cambian algo siguen pidiendo
"gestionar pedidos". Igual con el inventario (`manage-inventory`: catálogo **o** inventario). Ambas se definen con
`Gate::define` en `AppServiceProvider`, así se pueden combinar con roles creados a mano.

## 2026-12-15 · Transportista sin mapas pagados
La dirección se abre con un enlace de búsqueda de Google Maps y el contacto con `tel:` y `wa.me`, sin API ni costo.
No se guarda ubicación en vivo del transportista: no hace falta para una tienda pequeña y evita datos sensibles.
El transportista solo puede marcar "en camino" y "entregado" en pedidos asignados a él (si no, la página responde
"no encontrada"); cancelar o cambiar precios sigue siendo del personal de pedidos.

## 2026-12-15 · Horas extra en horas decimales
Se registran horas en cuartos (0.25 = 15 minutos), un registro por tarea, hasta 60 días atrás. No se calcula el
pago: cada país y empresa paga distinto, así que el reporte da las horas aprobadas por persona y mes para la
planilla. Nadie aprueba sus propias horas salvo el administrador.

## 2026-12-15 · Un solo calendario de trabajo
Los días de trabajo salen del mismo horario de atención que usan las reservas: un día sin horario es un día libre,
y los días bloqueados (feriados, vacaciones) también. Así el dueño configura todo en un lugar. Si no cargó ningún
horario, se trabaja todos los días que no estén bloqueados, para no mostrar avisos en tiendas que no usan horario.
La tienda no se cierra esos días: sigue vendiendo y solo avisa cuándo se revisa el pedido (`App\Services\Schedule\WorkCalendar`).

## 2026-12-15 · Sucursales con enlaces de Google Maps
Para no pagar una API de mapas, cada sucursal guarda el enlace de "Compartir" de Google Maps; si falta, se arma una
búsqueda con la dirección. Solo se aceptan enlaces https de Google Maps para que un error al pegar no mande a los
clientes a otra página. Nombre y dirección van en un solo idioma (son nombres propios); horario e indicaciones
van por idioma.

## 2026-12-15 · Historial guardando el estado anterior
Cada versión guarda solo los campos como estaban **antes** del cambio (no un diff), en la tabla `revisions`. Para los
modelos lo hace el trait `HasRevisions` al actualizar (así no se olvida en ningún controlador); para los ajustes,
los controladores llaman a `RevisionRecorder::recordSettings()` antes de guardar, y se recuerda qué claves estaban
en su valor por defecto para poder volver a él. Volver a una versión es otro cambio más, así que también se puede
deshacer. Fotos, stock y variantes quedan fuera: el stock ya tiene su propio registro y las fotos son archivos.
Los archivos de logo e ícono se conservan al reemplazarlos para que el historial pueda recuperarlos.

## 2026-12-15 · Editor visual con bloques en los ajustes
El inicio, el menú y el pie se describen como listas de bloques `{type, visible, data}` guardadas en los ajustes
(`layout.home`, `layout.menu`, `layout.footer`), no en plantillas editables: el dueño no puede romper la página ni
meter código. Todo lo que manda el editor pasa por `StoreLayout::sanitize()` (tipos y campos conocidos, textos
sin HTML, enlaces solo `/ruta` o `https://`, imágenes solo las subidas por el editor). El borrador vive en
`layout.draft` y solo lo ven, con `?vista-previa=1`, quienes pueden cambiar ajustes; el service worker no guarda
esas páginas. Para arrastrar se usa SortableJS (pequeña, sin dependencias y con soporte táctil); las flechas
↑ ↓ quedan para quien no puede arrastrar.

## 2026-12-15 · Plantillas como valores de ajustes, con vista previa sin guardar
Una plantilla es solo un conjunto de valores de ajustes (`theme.*` y `layout.home`) definido en
`App\Support\StoreTemplates`; aplicarla es guardar esos valores, igual que en Diseño y en el Editor visual, y
antes se anota el estado anterior en el Historial (área `template`). No se copian productos ni páginas: el
«clonar tienda» ya cubre eso. La vista previa usa `Settings::override()`, que cambia los valores solo durante esa
petición y solo para quien puede cambiar ajustes (middleware `PreviewTemplate`); la respuesta va con
`Cache-Control: no-store`. Los textos de las plantillas vienen en español e inglés; en otros idiomas se usa el
idioma de respaldo (`app.fallback_locale`), como en el resto del Editor visual.

## 2026-12-15 · Recordatorios de carrito solo a clientes con cuenta
Un invitado no deja su correo hasta que compra, así que solo se le escribe a quien tiene cuenta y correo
verificado. Cada carrito guarda cuántos recordatorios recibió (`carts.reminders_sent`); cualquier cambio en sus
productos lo vuelve a cero, y mandar un recordatorio no cuenta como actividad (no mueve `updated_at`). Vienen
apagados: el dueño decide activarlos. Cada correo lleva un enlace firmado para darse de baja sin iniciar sesión
(`users.cart_reminders`). Un pedido hecho con un carrito que tenía recordatorios se marca `recovered_cart` para
saber si sirven.

## 2026-12-15 · Copia externa por carpeta y no por servicio en la nube
Para la copia fuera del servidor se usa una carpeta (`STORE_BACKUPS_COPY_PATH`) en lugar de conectar Google Drive
o S3 desde la tienda: no hace falta instalar paquetes ni guardar claves de la nube en la tienda, y sirve igual
con un segundo disco, con «Google Drive para escritorio» o con un NAS. En un servidor sin escritorio sigue
documentado rclone. Las copias traen todos los datos, así que tienen su propio permiso (`backups.manage`) y cada
descarga queda en Actividad.

## 2026-12-16 · Transportistas en una app aparte (Rastreo)
Daniel pidió que el sistema de transportistas no viva en esta tienda. Rastreo es una app propia; la tienda solo
le manda los pedidos a domicilio por su API y recibe los cambios por un webhook firmado. Las credenciales van en
`.env` (`config/services.php`) y no en Ajustes, porque son secretos. El pedido se manda al pasar a pagado o en
preparación (no al comprar) para no ocupar a los transportistas con pedidos sin confirmar. Los correos al cliente
sobre la entrega los manda Rastreo; por eso el webhook no manda correos desde la tienda. El rol de transportista
de la Etapa 5 sigue funcionando para quien no use Rastreo.

## Demo pública en Render (2026-12-17)

La demo usa el plan gratuito de Render con Docker y SQLite dentro del contenedor, y recarga los datos de muestra en
cada arranque. Así no hace falta una base de datos aparte ni pagar nada, y lo que cambien los visitantes se borra
solo. `store:demo` sigue negándose fuera del entorno local salvo con `STORE_DEMO_PUBLIC=true`, que solo pone la
imagen de la demo. Las contraseñas de los usuarios de prueba se generan al azar y solo se ven en los registros.

Larastan va en `require-dev` (no llega a producción, que instala con `--no-dev`). Al agregarlo, Composer subió
Laravel y Symfony a sus versiones de parche más recientes (13.48 y 7.4.27), las mismas que ya usa Rastreo.

Al activarlo aparecieron 73 avisos en código que ya existía (tipos de fechas en vistas, `translate()` sobre
modelos genéricos, parámetros de rutas firmadas...). Quedan en `phpstan-baseline.neon` para que el CI falle solo
con avisos nuevos; se van quitando de ahí a medida que se corrigen.

