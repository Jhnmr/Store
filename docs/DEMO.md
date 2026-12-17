# Demo pública gratuita (Render)

La demo sirve para mostrar la tienda funcionando, por ejemplo en un portafolio. **No es una tienda real**:
usa SQLite dentro del contenedor y en cada arranque borra la base y vuelve a cargar los datos de muestra
(`php artisan store:demo` con `STORE_DEMO_PUBLIC=true`).

## Publicarla (una sola vez)

1. Entra a [render.com](https://render.com) con tu cuenta de GitHub.
2. **New → Blueprint** y elige el repositorio `Jhnmr/Store`. Render lee `render.yaml` y crea el servicio
   `tienda-demo` con el plan gratuito.
3. Espera a que termine el primer despliegue (unos minutos) y abre la dirección `https://….onrender.com`.

Cada vez que se une algo a `main`, Render vuelve a desplegar solo.

## Qué esperar del plan gratuito

- Se duerme tras 15 minutos sin visitas; la primera visita después tarda cerca de un minuto en despertar.
- Al despertar o redesplegar, la base vuelve a los datos de muestra: lo que alguien cambie no se queda.
- Los correos no se envían: quedan en el registro (`MAIL_MAILER=log`).

## Usuarios del panel

Los usuarios de prueba (administrador, empleado, editor y cliente) se crean con **contraseñas al azar en cada
arranque**. Solo aparecen en los registros del servicio en Render (**Logs**), así nunca quedan escritas en el
repositorio ni son las mismas dos veces.

## Archivos

| Archivo | Qué hace |
| --- | --- |
| `render.yaml` | Define el servicio web gratuito con Docker |
| `docker/demo/Dockerfile` | Compila los estilos con Node y sirve Laravel con FrankenPHP (PHP 8.4) |
| `docker/demo/start.sh` | Crea la base, carga la demo, guarda la caché de configuración y arranca el servidor |
