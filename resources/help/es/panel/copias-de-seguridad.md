---
title: Copias de seguridad
summary: Mira, descarga y borra las copias, y guarda una fuera del servidor.
order: 14
---
## Qué guarda una copia

Un archivo ZIP con la base de datos (productos, pedidos, clientes, ajustes) y los archivos subidos (fotos, logo,
comprobantes de pago). Se hace una sola cada día. Solo quien tiene el permiso **Copias de seguridad** puede
verlas, porque traen todos los datos de tus clientes.

## En Mi tienda → Copias de seguridad

- **Crear copia ahora**: útil antes de un cambio grande.
- **Descargar**: baja el ZIP a tu equipo. Cada descarga queda anotada en **Actividad**.
- **Borrar**: quita una copia. La última que queda no se puede borrar.
- **Cuántas copias guardar**: por ejemplo 14 guarda las de las últimas dos semanas. Las más viejas se borran solas.

## Guardar una copia fuera del servidor

Si el servidor se daña o se pierde, también se pierden las copias que están en él. Por eso conviene guardar otra
en un lugar distinto. La tienda copia cada respaldo a la carpeta que pongas en `STORE_BACKUPS_COPY_PATH` (en el
archivo `.env`). Esa carpeta puede ser:

- **Otro disco** de la misma computadora (por ejemplo un segundo M.2 o un disco USB).
- **Una carpeta de Google Drive** sincronizada con la app «Google Drive para escritorio». Lo que la tienda guarda
  ahí sube solo a tu Drive.
- Un disco de red (NAS).

Con Docker, la carpeta de tu computadora tiene que estar montada dentro del contenedor. Los pasos están en
`docs/PUBLICAR.md`, sección «Copias de seguridad». Cuando funciona, esta página muestra **Activa** y cada copia
marca **Fuera del servidor: ✓ Sí**.

## Para restaurar

Descomprime el ZIP. La base de datos está en `database/` y los archivos en `files/`. Los pasos completos están en
`docs/PUBLICAR.md`. Prueba restaurar una vez, en otra máquina, antes de necesitarlo.
