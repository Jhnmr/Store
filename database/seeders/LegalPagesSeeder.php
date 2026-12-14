<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Plantillas de páginas legales. Son un punto de partida, no asesoría legal: hay que
 * revisarlas y adaptarlas al negocio (idealmente con un abogado) desde el panel.
 * Los marcadores {tienda}, {correo}, {telefono} y {direccion} se reemplazan con los
 * datos de la tienda al mostrar la página. No sobrescribe páginas que ya existan.
 */
class LegalPagesSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->pages() as $sort => $page) {
            Page::query()->firstOrCreate(['slug' => $page['slug']], $page + ['sort' => $sort, 'published' => true, 'in_footer' => true]);
        }
    }

    /** @return list<array{slug: string, title: array<string, string>, body: array<string, string>}> */
    private function pages(): array
    {
        return [
            [
                'slug' => 'terminos',
                'title' => ['es' => 'Términos y condiciones', 'en' => 'Terms and conditions'],
                'body' => [
                    'es' => <<<'MD'
                    Estos términos aplican a las compras, cotizaciones y reservas que hagas en {tienda}. Al confirmar un pedido aceptas estas condiciones.

                    ## Precios y moneda
                    Los precios se muestran en la moneda de tu país con su equivalente en dólares. El tipo de cambio usado es el del momento del pedido y queda guardado en él.

                    ## Pedidos y pagos
                    - Tu pedido queda registrado al confirmarlo, pero lo preparamos cuando el pago esté confirmado (salvo pago contra entrega).
                    - Si pagas por transferencia o SINPE Móvil, sube tu comprobante desde la página del pedido o el enlace del correo.
                    - Podemos cancelar un pedido si no recibimos el pago en un plazo razonable o si hay un error evidente de precio o de existencias. En ese caso te avisamos y, si ya pagaste, te devolvemos el dinero.

                    ## Envíos
                    El costo y el tiempo de entrega dependen de tu zona y del peso del pedido, y se muestran antes de confirmar. Los tiempos son estimados.

                    ## Servicios, cotizaciones y reservas
                    Una cotización no es un compromiso hasta que la aceptes. Las reservas se confirman por correo y puedes cancelarlas desde tu cuenta con la anticipación indicada.

                    ## Comprobante
                    El comprobante de pedido en PDF no sustituye una factura fiscal.

                    ## Contacto
                    Escríbenos a {correo} o llámanos al {telefono}.
                    MD,
                    'en' => <<<'MD'
                    These terms apply to purchases, quote requests and bookings made at {tienda}. By confirming an order you accept them.

                    ## Prices and currency
                    Prices are shown in your country's currency with their US dollar equivalent. The exchange rate used is the one at the time of the order and is stored with it.

                    ## Orders and payments
                    - Your order is recorded when you confirm it, but we prepare it once the payment is confirmed (except cash on delivery).
                    - If you pay by bank transfer or SINPE Móvil, upload your proof from the order page or the link in the email.
                    - We may cancel an order if payment is not received within a reasonable time or if there is an obvious price or stock error. We will let you know and refund any payment.

                    ## Shipping
                    Delivery cost and time depend on your area and the order weight, and are shown before you confirm. Times are estimates.

                    ## Services, quotes and bookings
                    A quote is not binding until you accept it. Bookings are confirmed by email and can be cancelled from your account with the notice shown.

                    ## Receipt
                    The PDF order receipt does not replace a tax invoice.

                    ## Contact
                    Write to {correo} or call {telefono}.
                    MD,
                ],
            ],
            [
                'slug' => 'privacidad',
                'title' => ['es' => 'Política de privacidad', 'en' => 'Privacy policy'],
                'body' => [
                    'es' => <<<'MD'
                    En {tienda} cuidamos tus datos personales. Esta política explica qué datos recogemos, para qué y cuáles son tus derechos, de acuerdo con la Ley 787 de Protección de Datos Personales de Nicaragua y la Ley 8968 de Protección de la Persona frente al Tratamiento de sus Datos Personales de Costa Rica.

                    ## Qué datos recogemos
                    - Nombre, correo, teléfono y dirección de entrega, para procesar tus pedidos, cotizaciones y reservas.
                    - Comprobantes de pago que subas, para confirmar tus pagos. Solo el personal autorizado los ve.
                    - Datos técnicos mínimos (dirección IP y registros de acceso) por seguridad.

                    No guardamos datos de tarjetas.

                    ## Para qué los usamos
                    Para atender tus pedidos, comunicarnos contigo sobre ellos y cumplir obligaciones legales. No vendemos tus datos. Solo los compartimos con quien los necesita para entregarte el pedido (por ejemplo, la empresa de envíos).

                    ## Cuánto tiempo
                    Mientras tengas cuenta o mientras la ley nos pida conservarlos.

                    ## Tus derechos
                    Puedes pedir acceso, corrección o eliminación de tus datos escribiendo a {correo}.

                    ## Cookies
                    Usamos solo las cookies necesarias para que funcionen la sesión, el carrito y tus preferencias de país e idioma.
                    MD,
                    'en' => <<<'MD'
                    At {tienda} we take care of your personal data. This policy explains what we collect, why, and your rights, in line with Nicaragua's Personal Data Protection Law (Law 787) and Costa Rica's Law 8968 on the protection of personal data.

                    ## What we collect
                    - Name, email, phone and delivery address, to process your orders, quote requests and bookings.
                    - Payment proofs you upload, to confirm your payments. Only authorised staff can see them.
                    - Minimal technical data (IP address and access logs) for security.

                    We do not store card details.

                    ## How we use it
                    To handle your orders, contact you about them and meet legal obligations. We do not sell your data. We only share it with those who need it to deliver your order (for example, the courier).

                    ## How long
                    While you have an account or as long as the law requires.

                    ## Your rights
                    You can request access, correction or deletion of your data by writing to {correo}.

                    ## Cookies
                    We only use the cookies needed for your session, cart and country and language preferences.
                    MD,
                ],
            ],
            [
                'slug' => 'devoluciones',
                'title' => ['es' => 'Cambios y devoluciones', 'en' => 'Returns and exchanges'],
                'body' => [
                    'es' => <<<'MD'
                    Queremos que quedes contento con tu compra en {tienda}.

                    ## Plazo y condiciones
                    - Tienes **7 días** desde que recibes el pedido para pedir un cambio o devolución.
                    - El producto debe estar sin usar, con sus etiquetas y en su empaque.
                    - Escríbenos a {correo} con tu número de pedido y el motivo.

                    ## Productos con defecto
                    Si el producto llegó dañado o con defecto, lo cambiamos o te devolvemos el dinero, y cubrimos el envío. Tus derechos como consumidor están protegidos por la Ley 842 de Nicaragua y la Ley 7472 de Costa Rica.

                    ## Reembolsos
                    Devolvemos el dinero por el mismo medio de pago, o por transferencia si pagaste en efectivo, después de recibir y revisar el producto.

                    ## Servicios
                    Las reservas se pueden cancelar desde tu cuenta con la anticipación indicada. Un servicio ya realizado no se devuelve, pero si algo salió mal escríbenos y lo resolvemos.
                    MD,
                    'en' => <<<'MD'
                    We want you to be happy with your purchase at {tienda}.

                    ## Time limit and conditions
                    - You have **7 days** from delivery to request an exchange or return.
                    - The product must be unused, with its tags and packaging.
                    - Write to {correo} with your order number and the reason.

                    ## Defective products
                    If the product arrived damaged or defective, we replace it or refund you and cover the shipping. Your consumer rights are protected by Nicaragua's Law 842 and Costa Rica's Law 7472.

                    ## Refunds
                    We refund through the same payment method, or by bank transfer if you paid cash, after receiving and checking the product.

                    ## Services
                    Bookings can be cancelled from your account with the notice shown. A completed service is not refundable, but if something went wrong, write to us and we will sort it out.
                    MD,
                ],
            ],
        ];
    }
}
