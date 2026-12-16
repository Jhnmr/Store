# Conectar la tienda con Rastreo

Rastreo es la app de entregas y transportistas (repositorio `Jhnmr/rastreo`). La tienda le manda cada pedido a
domicilio y Rastreo lo asigna, lo sigue y le avisa al cliente. La tienda funciona igual sin Rastreo: si las
variables de abajo están vacías, no se manda nada.

## Pasos

1. En Rastreo: **Tiendas conectadas → Conectar tienda**.
   - Nombre: el de la tienda.
   - Webhook: `https://TU-TIENDA/webhooks/rastreo`
   - Deja marcado "Rastreo le escribe al cliente por correo en cada cambio" (la tienda no repite esos correos).
2. Copia el **token** (se muestra una sola vez) y el **secreto del webhook** de la ficha de la tienda.
3. En el `.env` de la tienda:

   ```
   RASTREO_URL=https://TU-RASTREO/api/v1
   RASTREO_TOKEN=rst_...
   RASTREO_WEBHOOK_SECRET=...
   ```

4. `php artisan config:clear` (o `config:cache` en producción).

En tu computadora no hace falta copiar nada: el `./probar-local.sh` de Rastreo crea la conexión y la escribe en
el `.env` de la tienda (ver `docs/PROBAR-EN-LOCAL.md`, sección 7).

## Qué pasa después

- Cuando un pedido a domicilio pasa a **Pagado** o **En preparación**, se manda a Rastreo con la dirección, lo
  que lleva y, si no está pagado, el monto a cobrar en la moneda del cliente. El pedido guarda el código
  `TRK-...` y su enlace.
- Si Rastreo no respondía, en el pedido aparece **Mandar a Rastreo ahora**.
- Si se cancela el pedido en la tienda, también se cancela en Rastreo.
- Rastreo avisa cada cambio al webhook (firmado con HMAC-SHA256). **En camino** pasa el pedido a *Enviado* y
  **Entregado** a *Entregado*; si el transportista cobró, el pedido queda pagado. El último estado de Rastreo se
  ve en la ficha del pedido.
- El cliente ve **Rastrear mi pedido** en "Mi cuenta" y el enlace en los correos de cambio de estado.

Los pedidos con retiro en tienda no se mandan.
