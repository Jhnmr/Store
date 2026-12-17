# Tienda en línea

[![Pruebas](https://github.com/Jhnmr/Store/actions/workflows/tests.yml/badge.svg)](https://github.com/Jhnmr/Store/actions/workflows/tests.yml)
![PHP 8.4](https://img.shields.io/badge/PHP-8.4-777bb4?logo=php&logoColor=white)
![Laravel 13](https://img.shields.io/badge/Laravel-13-ff2d20?logo=laravel&logoColor=white)
![Larastan](https://img.shields.io/badge/Larastan-nivel%205-2a6f97)
![Pruebas](https://img.shields.io/badge/pruebas-216-success)

Tienda en línea modular y parametrizable hecha con **Laravel 13** y **Bootstrap 5.3**. El mismo código sirve para
una tienda de productos (ropa, calzado…) o de servicios: nombre, colores, logo, países, monedas e idiomas se
configuran sin tocar código.

> Estado: **las 6 fases están terminadas**; falta publicarla en un servidor real. Ver [docs/ROADMAP.md](docs/ROADMAP.md)
> para lo que sigue y [docs/HISTORIAL.md](docs/HISTORIAL.md) para lo que se ha hecho.
> **Demo pública:** [tienda-demo-ofse.onrender.com](https://tienda-demo-ofse.onrender.com) (plan gratuito: tarda cerca de un
> minuto en despertar). Detalles en [docs/DEMO.md](docs/DEMO.md).

![Recorrido: inicio, tienda, producto y carrito](docs/capturas/recorrido.gif)

| Catálogo | Producto | Reportes del panel |
| --- | --- | --- |
| ![Catálogo](docs/capturas/catalogo.jpg) | ![Producto](docs/capturas/producto.jpg) | ![Reportes](docs/capturas/reportes.jpg) |

| Móvil: inicio | Móvil: tienda | Móvil: producto |
| --- | --- | --- |
| ![Inicio en el teléfono](docs/capturas/movil-inicio.jpg) | ![Tienda en el teléfono](docs/capturas/movil-catalogo.jpg) | ![Producto en el teléfono](docs/capturas/movil-producto.jpg) |

## Cómo está armada

```mermaid
flowchart LR
    C[Cliente<br/>navegador o PWA] --> W[Tienda Laravel<br/>Blade + Bootstrap]
    P[Personal<br/>/admin] --> W
    W --> DB[(MySQL / SQLite)]
    W --> FX[API de tipo de cambio]
    W --> PAY[Pasarelas de pago<br/>BAC · Pagadito · PayPal]
    W -- pedido pagado, API con token --> R[Rastreo<br/>entregas y transportistas]
    R -- webhook firmado con cambios de estado --> W
    W --> M[Correo<br/>SMTP / Brevo]
```

## Lo más importante

- **Multipaís y multimoneda:** precios en USD mostrados en córdobas o colones, con tipo de cambio diario.
- **Catálogo completo:** variantes (talla, color) con stock y SKU propios, inventario con historial y servicios con cotización o reserva.
- **Compra de punta a punta:** carrito de invitado, envíos por zona y peso, cupones, varias formas de pago con comprobante y PDF del pedido.
- **Panel por roles:** administrador, empleado y editor; reportes en PDF y Excel, registro de actividad y editor de diseño.
- **Sin nada fijo en el código:** nombre, colores, logo, países, idiomas y páginas se cambian desde el panel; la tienda se puede clonar con un perfil.
- **Calidad:** 216 pruebas automáticas, Larastan en CI y despliegue con Docker.

**Stack:** Laravel 13 · PHP 8.4 · Bootstrap 5.3 · Vite · MySQL / SQLite · Docker · GitHub Actions

## Probar en local

```bash
./probar-local.sh
```

Necesita Docker. Guía paso a paso en [docs/PROBAR-EN-LOCAL.md](docs/PROBAR-EN-LOCAL.md); requisitos, comandos y estructura en
[docs/DETALLES.md](docs/DETALLES.md).

## Licencia

Código privado. Todos los derechos reservados. Se puede ver como muestra de trabajo; no se permite copiarlo,
usarlo ni redistribuirlo sin permiso del autor.
