# Publicar la tienda

Guía para poner la tienda en internet con un presupuesto de unos **US$ 20 al mes**.
Precios revisados en diciembre de 2026; cambian con el tiempo.

## 1. Qué contratar

| Qué | Opción recomendada | Costo aprox. |
|---|---|---|
| Servidor (VPS) | DigitalOcean, droplet Basic de 2 GB (región Nueva York o Atlanta, la más cercana a Centroamérica) | US$ 12/mes |
| Copias del servidor | Backups semanales de DigitalOcean (20 % del droplet) | US$ 2.40/mes |
| Dominio | `.com` en Cloudflare Registrar, Namecheap o Porkbun | ~US$ 11/año (~US$ 1/mes) |
| Correo de la tienda (envío) | Brevo, plan gratis (300 correos al día) | US$ 0 |
| HTTPS | Let's Encrypt | US$ 0 |
| **Total** | | **~US$ 15.40/mes** |

Alternativa más barata: Hetzner CX23 (2 vCPU, 4 GB) a €5.99/mes, pero sus servidores económicos están en Europa
(más lentos desde Nicaragua y Costa Rica) y a veces no hay disponibles.

Si prefieres no administrar el servidor a mano, **Laravel Forge** (plan Hobby, US$ 12/mes) instala y actualiza
todo por ti. Con un droplet de US$ 12 pasa un poco del presupuesto (US$ 24).

Precios: [DigitalOcean](https://www.digitalocean.com/pricing/droplets) ·
[Hetzner](https://www.hetzner.com/cloud/cost-optimized) · [Forge](https://laravel.com/forge/pricing) ·
[Brevo](https://www.brevo.com/free-smtp-server/)

## 2. Preparar el servidor (Ubuntu 24.04)

```bash
# Como root, una sola vez
adduser tienda && usermod -aG sudo tienda
apt update && apt upgrade -y
apt install -y nginx mysql-server unzip git ufw software-properties-common
add-apt-repository -y ppa:ondrej/php && apt update
apt install -y php8.4-fpm php8.4-mysql php8.4-intl php8.4-zip php8.4-gd php8.4-bcmath php8.4-mbstring php8.4-xml php8.4-curl
curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
curl -fsSL https://deb.nodesource.com/setup_22.x | bash - && apt install -y nodejs

# Cortafuegos: solo SSH y web
ufw allow OpenSSH && ufw allow 'Nginx Full' && ufw enable
```

Base de datos (usa una contraseña larga y aleatoria, por ejemplo `openssl rand -base64 24`):

```sql
CREATE DATABASE tienda CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'tienda'@'localhost' IDENTIFIED BY 'CONTRASEÑA-LARGA';
GRANT ALL PRIVILEGES ON tienda.* TO 'tienda'@'localhost';
```

## 3. Instalar la tienda

```bash
cd /var/www && git clone https://github.com/Jhnmr/Store.git tienda && cd tienda
composer install --no-dev --optimize-autoloader
npm ci && npm run build
cp .env.example .env && php artisan key:generate
```

En `.env` cambia como mínimo:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://tudominio.com
DB_PASSWORD=CONTRASEÑA-LARGA
SESSION_SECURE_COOKIE=true

MAIL_MAILER=smtp
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=587
MAIL_USERNAME=usuario-de-brevo
MAIL_PASSWORD=clave-smtp-de-brevo
MAIL_FROM_ADDRESS=pedidos@tudominio.com
```

```bash
php artisan migrate --force --seed       # tablas, países, idiomas, roles y páginas legales
php artisan store:create-admin           # te pide nombre, correo y contraseña
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache
```

Nunca subas el archivo `.env` a GitHub.

## 4. Nginx y HTTPS

Usa como base `docker/nginx/default.conf`, cambiando `fastcgi_pass app:9000;` por
`fastcgi_pass unix:/run/php/php8.4-fpm.sock;`, `root` por `/var/www/tienda/public` y `server_name` por tu dominio.

Copia también los límites de subida de fotos, para que PHP acepte imágenes de hasta 5 MB:

```bash
cp docker/php/uploads.ini /etc/php/8.4/fpm/conf.d/99-tienda.ini && systemctl reload php8.4-fpm
```

```bash
apt install -y certbot python3-certbot-nginx
certbot --nginx -d tudominio.com -d www.tudominio.com
```

## 5. Tareas automáticas

Una sola línea de cron (`crontab -e -u www-data`) activa todas las tareas programadas: tipo de cambio diario
(06:00), copia de seguridad diaria (03:00) y recordatorios de carritos abandonados (cada 15 minutos, si están
activados en el panel).

```cron
* * * * * cd /var/www/tienda && php artisan schedule:run >> /dev/null 2>&1
```

## 6. Copias de seguridad

`php artisan store:backup` guarda en `storage/app/backups` un ZIP con la base de datos y los archivos subidos
(fotos, logo, comprobantes de pago y fotos de cotizaciones). Se conservan las últimas 14 (`STORE_BACKUPS_KEEP`);
el número se cambia también en el panel, en **Mi tienda → Copias de seguridad**, donde además se pueden crear,
descargar y borrar.

**Una copia que solo está en el mismo servidor no sirve si el servidor se pierde.** Hay dos formas de guardarla fuera:

**A) Una carpeta en otro disco o en Google Drive.** Pon la ruta en `.env`:

```dotenv
STORE_BACKUPS_COPY_PATH=/respaldos-externos
```

Cada copia se guarda también ahí, y se borran las viejas igual que en el servidor. Con Docker, monta la carpeta
de tu computadora en el servicio `app` de `compose.yaml` (por ejemplo, la carpeta de «Google Drive para
escritorio» o un segundo disco):

```yaml
    volumes:
      - .:/var/www/html
      - /ruta/en/tu/pc/Respaldos-tienda:/respaldos-externos
```

El panel muestra **Activa** cuando la carpeta existe y se puede escribir.

**B) rclone** a Google Drive o a un bucket, en otra línea de cron (para un servidor sin escritorio):

```cron
30 3 * * * rclone copy /var/www/tienda/storage/app/backups remoto:respaldos-tienda --max-age 48h
```

Para restaurar: descomprime el ZIP, carga `database/*.sql` con `mysql tienda < archivo.sql` y copia
`files/public` y `files/private` a `storage/app/public` y `storage/app/private`.

Prueba una restauración al menos una vez, en otra máquina, antes de necesitarla.

## 7. Actualizar a una versión nueva

```bash
cd /var/www/tienda
php artisan down
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```

## 8. Antes de abrir

- [ ] En el panel: nombre, contacto, logo y colores (Ajustes y Diseño).
- [ ] Métodos de pago con tus cuentas reales y número SINPE.
- [ ] Zonas y precios de envío reales.
- [ ] Revisar las páginas de términos, privacidad y devoluciones.
- [ ] Hacer un pedido de prueba completo y revisar que llegan los correos.
- [ ] Confirmar que `https://tudominio.com/robots.txt` muestra las reglas y el `Sitemap:` (solo con `APP_ENV=production`).
- [ ] Registrar el sitio y su `sitemap.xml` en Google Search Console.
- [ ] Ejecutar `php artisan store:backup` y revisar que la copia también llega fuera del servidor.
