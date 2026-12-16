#!/usr/bin/env bash
# Levanta la tienda en tu computadora con Docker para probarla.
#
#   ./probar-local.sh              primera vez, o para volver a levantarla
#   ./probar-local.sh --reiniciar  borra la base de datos local y empieza de cero
#   ./probar-local.sh --nuevas-contrasenas  cambia las contraseñas de los usuarios de prueba
#
# Al terminar muestra las direcciones y los usuarios de prueba (solo para uso local).
set -euo pipefail
cd "$(dirname "$0")"

verde() { printf '\033[32m%s\033[0m\n' "$*"; }
amarillo() { printf '\033[33m%s\033[0m\n' "$*"; }
rojo() { printf '\033[31m%s\033[0m\n' "$*" >&2; }
paso() { printf '\n\033[1m==> %s\033[0m\n' "$*"; }

REINICIAR=0
NUEVAS=()
for arg in "$@"; do
    case "$arg" in
        --reiniciar) REINICIAR=1 ;;
        --nuevas-contrasenas) NUEVAS=(--nuevas-contrasenas) ;;
    esac
done

# --- 1. Docker ---------------------------------------------------------------
paso "Revisando Docker"
if ! command -v docker >/dev/null 2>&1; then
    rojo "Docker no está instalado."
    cat <<'TXT'

Instálalo en Ubuntu con estos comandos (te pedirá tu contraseña):

    sudo apt update
    sudo apt install -y docker.io docker-compose-v2
    sudo usermod -aG docker $USER

Después cierra sesión y vuelve a entrar (o reinicia) para que tu usuario pueda usar Docker,
y ejecuta otra vez:  ./probar-local.sh
TXT
    exit 1
fi

if ! docker info >/dev/null 2>&1; then
    rojo "Docker está instalado pero tu usuario no puede usarlo (o el servicio está apagado)."
    cat <<'TXT'

Prueba con:

    sudo systemctl enable --now docker
    sudo usermod -aG docker $USER

y luego cierra sesión y vuelve a entrar. Después ejecuta otra vez:  ./probar-local.sh
TXT
    exit 1
fi

if ! docker compose version >/dev/null 2>&1; then
    rojo "Falta Docker Compose. Instálalo con:  sudo apt install -y docker-compose-v2"
    exit 1
fi
verde "Docker listo: $(docker --version)"

# --- 2. Archivo .env ---------------------------------------------------------
paso "Preparando la configuración (.env)"
export HOST_UID="$(id -u)" HOST_GID="$(id -g)"
if [[ ! -f .env ]]; then
    cp .env.example .env
    # Contraseña aleatoria para la base de datos local.
    DBPASS="$(tr -dc 'A-Za-z0-9' </dev/urandom | head -c 24 || true)"
    sed -i \
        -e "s|^APP_ENV=.*|APP_ENV=local|" \
        -e "s|^APP_DEBUG=.*|APP_DEBUG=true|" \
        -e "s|^APP_URL=.*|APP_URL=http://localhost:${APP_PORT:-8080}|" \
        -e "s|^DB_CONNECTION=.*|DB_CONNECTION=mysql|" \
        -e "s|^DB_HOST=.*|DB_HOST=mysql|" \
        -e "s|^DB_PORT=.*|DB_PORT=3306|" \
        -e "s|^DB_PASSWORD=.*|DB_PASSWORD=${DBPASS}|" \
        .env
    verde "Creado .env para uso local."
else
    if grep -q '^APP_ENV=production' .env; then
        rojo "Tu .env dice APP_ENV=production. Este script es solo para probar en tu computadora."
        exit 1
    fi
    verde "Ya existe .env; se usa tal cual."
fi

# Correos del administrador y del cliente de prueba. Se guardan solo en tu .env (no se suben a GitHub).
# Se preguntan una sola vez; para cambiarlos después edita DEMO_ADMIN_EMAIL y DEMO_CUSTOMER_EMAIL en .env.
poner_env() {
    if grep -q "^$1=" .env; then
        sed -i "s|^$1=.*|$1=$2|" .env
    else
        printf '%s=%s\n' "$1" "$2" >> .env
    fi
}
preguntar_correo() {
    local clave="$1" texto="$2" defecto="$3" actual correo
    actual="$(grep -m1 "^${clave}=" .env 2>/dev/null | cut -d= -f2- | tr -d '"' || true)"
    [[ -n "$actual" ]] && return 0
    correo="$defecto"
    if [[ -t 0 ]]; then
        while true; do
            read -r -p "  ${texto} [Enter = ${defecto}]: " correo || correo=""
            correo="${correo// /}"
            correo="${correo:-$defecto}"
            [[ "$correo" =~ ^[^@[:space:]]+@[^@[:space:]]+\.[^@[:space:]]+$ ]] && break
            amarillo "  Ese correo no parece válido; prueba otra vez."
        done
    fi
    poner_env "$clave" "${correo,,}"
}
preguntar_correo DEMO_ADMIN_EMAIL "Correo para entrar como administrador" "admin@tienda.test"
preguntar_correo DEMO_CUSTOMER_EMAIL "Correo para entrar como cliente" "cliente@tienda.test"
verde "Administrador de prueba: $(grep -m1 '^DEMO_ADMIN_EMAIL=' .env | cut -d= -f2-) · Cliente: $(grep -m1 '^DEMO_CUSTOMER_EMAIL=' .env | cut -d= -f2-)"

# --- 3. Contenedores ---------------------------------------------------------
paso "Construyendo y levantando los contenedores (la primera vez tarda varios minutos)"
if [[ $REINICIAR == 1 ]]; then
    amarillo "Borrando la base de datos local (--reiniciar)…"
    docker compose down -v --remove-orphans
fi
docker compose up -d --build

app() { docker compose exec -T -u www-data app "$@"; }

# Las dependencias solo se instalan cuando cambian (o faltan): así volver a encender es rápido y no se descarga
# nada de nuevo. Cada carpeta guarda una "huella" de lo que se instaló; si la huella no cambió, se salta el paso.
huella() { cat "$@" 2>/dev/null | sha256sum | cut -c1-16; }
huella_fuentes() { find resources vite.config.js package.json package-lock.json -type f -print0 2>/dev/null | sort -z | xargs -0 cat 2>/dev/null | sha256sum | cut -c1-16; }

paso "Dependencias de PHP (composer)"
HUELLA_PHP="$(huella composer.json composer.lock)"
if [[ -f vendor/autoload.php && "$(cat vendor/.huella 2>/dev/null)" == "$HUELLA_PHP" ]]; then
    verde "Sin cambios; no se instala nada."
else
    app composer install --no-interaction --prefer-dist
    echo "$HUELLA_PHP" > vendor/.huella
fi

if ! grep -q '^APP_KEY=base64:' .env; then
    app php artisan key:generate --force
fi

paso "Estilos y JavaScript (npm)"
HUELLA_NPM="$(huella package.json package-lock.json)"
HUELLA_FUENTES="$(huella_fuentes)"
if [[ -d node_modules && "$(cat node_modules/.huella 2>/dev/null)" == "$HUELLA_NPM" ]]; then
    if [[ -f public/build/manifest.json && "$(cat public/build/.huella 2>/dev/null)" == "$HUELLA_FUENTES" ]]; then
        verde "Sin cambios; no se compila nada."
    else
        docker compose run --rm node npm run build
        echo "$HUELLA_FUENTES" > public/build/.huella
    fi
else
    docker compose run --rm node sh -c "npm ci --no-audit --no-fund && npm run build"
    echo "$HUELLA_NPM" > node_modules/.huella
    echo "$HUELLA_FUENTES" > public/build/.huella
fi

paso "Esperando a la base de datos"
for i in $(seq 1 60); do
    if app php artisan db:show >/dev/null 2>&1; then
        verde "Base de datos lista."
        break
    fi
    [[ $i == 60 ]] && { rojo "La base de datos no respondió. Revisa:  docker compose logs mysql"; exit 1; }
    sleep 2
done

paso "Creando las tablas"
app php artisan migrate --force
app php artisan storage:link --force >/dev/null 2>&1 || true

paso "Cargando datos y usuarios de prueba"
app php artisan config:clear >/dev/null 2>&1 || true
app php artisan store:demo "${NUEVAS[@]}"

PORT="${APP_PORT:-8080}"
cat <<TXT

$(verde "¡Listo! La tienda está corriendo en tu computadora.")

  Tienda (como invitado):     http://localhost:${PORT}
  Panel de administración:    http://localhost:${PORT}/admin
  Correos que envía la tienda: http://localhost:8025   (no salen a internet)
  Base de datos (NetBeans):   localhost:${FORWARD_DB_PORT:-3307}, base "tienda", usuario "tienda",
                              contraseña en DB_PASSWORD de tu archivo .env

  Cupón de prueba: PRUEBA10

  Apagar:            docker compose stop
  Volver a encender: ./probar-local.sh
  Borrar todo:       ./probar-local.sh --reiniciar
  Contraseñas nuevas: ./probar-local.sh --nuevas-contrasenas

Guía completa: docs/PROBAR-EN-LOCAL.md
TXT
