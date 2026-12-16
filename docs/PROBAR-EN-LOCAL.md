# Probar la tienda en tu computadora

Esta guía es para ver la tienda funcionando en tu propia máquina, con datos de prueba, sin publicar nada.
Está pensada para Ubuntu (probada la idea en 26.04) y no hace falta saber Docker.

> **Importante:** todo lo de esta guía es solo para pruebas en tu computadora. Los usuarios, contraseñas,
> cuentas bancarias y pedidos que se crean son falsos. No uses este `.env` ni estos usuarios en un servidor real
> (para eso está [PUBLICAR.md](PUBLICAR.md)).

## Por qué GitHub Pages no muestra la tienda

`https://jhnmr.github.io/Store/` solo puede mostrar archivos fijos (HTML). La tienda necesita PHP y una base de
datos, así que ahí nunca va a funcionar. Para verla hay que ejecutarla en una computadora o en un servidor.

## 1. Instalar Docker (una sola vez)

Docker descarga y ejecuta por ti PHP 8.4, MySQL 8.4 y un buzón de correo de prueba, sin instalarlos en tu sistema.
Abre una terminal y ejecuta:

```bash
sudo apt update
sudo apt install -y docker.io docker-compose-v2 git
sudo usermod -aG docker $USER
```

Después **cierra sesión y vuelve a entrar** (o reinicia la computadora) para que tu usuario pueda usar Docker sin
`sudo`. Comprueba que quedó bien:

```bash
docker run --rm hello-world
```

Si ves "Hello from Docker!", listo.

## 2. Descargar el proyecto

Si todavía no lo tienes:

```bash
cd ~
git clone https://github.com/Jhnmr/Store.git
cd Store
```

Si ya lo tienes, actualízalo:

```bash
cd ~/Store
git checkout main
git pull
```

## 3. Arrancar la tienda con un solo comando

Dentro de la carpeta del proyecto:

```bash
./probar-local.sh
```

La primera vez tarda varios minutos (descarga imágenes, instala dependencias y compila los estilos). Las siguientes
veces es mucho más rápido. El script:

1. Revisa que Docker esté instalado y te dice qué hacer si no.
2. Crea el archivo `.env` con una contraseña de base de datos al azar (solo si no existe).
   La primera vez te pregunta **con qué correo quieres entrar como administrador y como cliente**
   (Enter deja `admin@tienda.test` y `cliente@tienda.test`). Se guardan solo en tu `.env`, en
   `DEMO_ADMIN_EMAIL` y `DEMO_CUSTOMER_EMAIL`; para cambiarlos después, edítalos ahí y corre el script otra vez.
3. Levanta la aplicación, MySQL y Mailpit.
4. Crea las tablas y carga datos de ejemplo: productos, servicios, zonas de envío, páginas legales, 28 pedidos de
   los últimos 30 días, el cupón `PRUEBA10` y métodos de pago de prueba.
5. Crea cuatro usuarios de prueba y **te muestra sus contraseñas al final**.

Las contraseñas se crean al azar la primera vez y **se conservan** las siguientes veces que corres el script.
Quedan guardadas en `storage/app/private/usuarios-de-prueba.txt` (ese archivo no se sube a GitHub). Si quieres
contraseñas nuevas: `./probar-local.sh --nuevas-contrasenas`.

Los correos que envía la tienda en tu computadora (verificación, pedidos) **no llegan a tu Gmail**: se quedan en
Mailpit, en http://localhost:8025, aunque uses un correo real.

## 4. Usar la tienda

Abre en el navegador:

| Qué | Dirección |
| --- | --- |
| Tienda | http://localhost:8080 |
| Panel de administración | http://localhost:8080/admin |
| Correos que envía la tienda (Mailpit) | http://localhost:8025 |

### Como invitado (sin iniciar sesión)

Entra a http://localhost:8080 y navega: catálogo, búsqueda, filtros, cambio de país (Nicaragua / Costa Rica) e idioma
(español / inglés) arriba. Puedes agregar productos al carrito y comprar sin cuenta. Prueba también una cotización o
una reserva en la sección de servicios.

### Como cliente

Inicia sesión con el correo de cliente (`cliente@tienda.test` si no pusiste otro) y la contraseña que mostró el script. En **Mi cuenta** verás sus pedidos
(ya tiene algunos de ejemplo) y sus reservas. En un pedido entregado puede dejar una reseña, que el editor
aprueba en el panel antes de que se publique. También
puedes registrar un cliente nuevo con tu propio correo inventado: el correo de verificación aparece en Mailpit.

Compra de prueba completa:

1. Agrega productos al carrito y usa el cupón `PRUEBA10` (10 % de descuento).
2. Elige **Transferencia bancaria** o **SINPE Móvil** (los datos dicen "DATOS DE PRUEBA").
3. Confirma y sube cualquier imagen o PDF como comprobante.
4. Revisa el correo del pedido en http://localhost:8025.
5. Entra al panel como admin o empleado y aprueba el comprobante en **Pedidos**.

### En el panel (/admin)

Cierra sesión del cliente (o usa otra ventana privada) y entra con cada usuario para ver qué puede hacer cada rol:

| Usuario | Rol | Qué puede hacer |
| --- | --- | --- |
| `admin@tienda.test` (o el que pusiste) | Administrador | Todo: ajustes de la tienda, diseño, países y monedas, pagos, usuarios, reportes |
| `empleado@tienda.test` | Empleado | Productos, inventario, pedidos, comprobantes, reservas, cotizaciones y reportes |
| `editor@tienda.test` | Contenido | Páginas legales, moderar reseñas, países e idiomas |
| `cliente@tienda.test` (o el que pusiste) | Cliente | Solo la tienda; no entra al panel |

En **Panel → Reportes** verás las ventas de los pedidos de ejemplo, y puedes descargarlas en Excel.

## 5. Ver la base de datos (NetBeans u otro programa)

MySQL queda disponible en tu computadora en el puerto **3307** (no 3306, para no chocar con un MySQL que ya tengas).

En NetBeans: pestaña **Services → Databases → clic derecho → New Connection → MySQL (Connector/J)**:

| Campo | Valor |
| --- | --- |
| Host | `localhost` |
| Port | `3307` |
| Database | `tienda` |
| User Name | `tienda` |
| Password | el valor de `DB_PASSWORD` en el archivo `.env` del proyecto |

Para ver la contraseña: `grep DB_PASSWORD .env`.

Las tablas se crean con las migraciones de `database/migrations/`: si quieres entender la estructura, ese es el
lugar donde mirar. No hace falta crear tablas a mano.

## 6. Detener, volver a arrancar y empezar de cero

```bash
docker compose stop          # apaga todo (los datos se conservan)
docker compose start         # lo vuelve a encender
./probar-local.sh            # también sirve para encender y actualizar después de un git pull
./probar-local.sh --reiniciar   # borra la base de datos de prueba y empieza desde cero
./probar-local.sh --nuevas-contrasenas   # cambia las contraseñas de los usuarios de prueba
```

**¿Se descarga todo cada vez? No.** La primera vez se bajan las imágenes de Docker y las librerías de PHP
(`vendor/`) y de JavaScript (`node_modules/`). Después el script solo las instala de nuevo si cambian (por
ejemplo, tras un `git pull` que agrega una librería), y solo recompila los estilos si cambió algo en `resources/`.
Volver a encender no llena el disco: se reutiliza lo mismo. Para ver cuánto ocupa Docker: `docker system df`;
para borrar lo que ya no usa: `docker system prune`.

## 7. Probar junto con Rastreo (entregas y transportistas)

Rastreo es otra app, en su propio repositorio. Se descarga al lado de la tienda y se arranca con su propio script,
que además conecta la tienda sola (escribe `RASTREO_URL`, `RASTREO_TOKEN` y `RASTREO_WEBHOOK_SECRET` en este `.env`):

```bash
cd ~
git clone https://github.com/Jhnmr/Rastreo.git
cd ~/Rastreo
./probar-local.sh
```

Rastreo queda en http://localhost:8090. La prueba completa (comprar con entrega a domicilio, marcar el pedido como
pagado, asignarlo en Rastreo y entregarlo como transportista) está en `docs/PROBAR-EN-LOCAL.md` de Rastreo.

## Problemas comunes

**`permission denied while trying to connect to the Docker daemon`**: no cerraste sesión después de
`usermod -aG docker`. Cierra sesión y vuelve a entrar. Si sigue, ejecuta `sudo systemctl enable --now docker`.

**`port is already allocated` o `address already in use`**: otro programa usa el puerto 8080 o 3307. Elige otros:

```bash
APP_PORT=8081 FORWARD_DB_PORT=3309 ./probar-local.sh
```

(y abre http://localhost:8081). No uses 8090 ni 3308: son los de Rastreo.

**`toomanyrequests` al descargar imágenes**: Docker Hub limita descargas seguidas. Espera unos minutos y vuelve a
ejecutar el script.

**La página se ve sin estilos**: vuelve a ejecutar `./probar-local.sh`, que compila los estilos de nuevo.

**Olvidé las contraseñas**: están en `storage/app/private/usuarios-de-prueba.txt`, o ejecuta
`./probar-local.sh --nuevas-contrasenas` para generar nuevas.

**Cambié los correos y el cliente nuevo no tiene pedidos**: los pedidos de ejemplo se crean solo cuando la base está
vacía. Usa `./probar-local.sh --reiniciar` para empezar de cero con los correos nuevos. Los usuarios con los correos
anteriores siguen existiendo hasta que reinicies.

Si aparece otro error, copia el mensaje completo de la terminal y compártelo.
