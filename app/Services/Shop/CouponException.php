<?php

namespace App\Services\Shop;

use RuntimeException;

/** El cupón del carrito dejó de valer al confirmar el pedido. El mensaje es para el cliente. */
class CouponException extends RuntimeException {}
