<?php
namespace Controllers;

use App\Controller;
use App\Views;
use Models\CarritoModel;
use Models\PrincipalModel;

class Carrito extends Controller
{
    protected $carritoModel;
    protected $productoModel;
    protected $views;

    public function __construct()
    {
        parent::__construct();
        $this->carritoModel = new CarritoModel();
        $this->productoModel = new PrincipalModel();
        $this->views = new Views();
        session_start();
    }

    /**
     * Obtener ID de usuario o session_id
     */
    private function getIdentificador()
    {
        return [
            'id_usuario' => $_SESSION['id_usuario'] ?? null,
            'session_id' => $_SESSION['id_usuario'] ?? session_id()
        ];
    }

    /**
     * Mostrar vista del carrito
     */
    public function index()
    {
        $identificador = $this->getIdentificador();

        $data['title'] = 'Carrito de Compras';
        $data['items'] = $this->carritoModel->obtenerCarrito(
            $identificador['id_usuario'],
            $identificador['session_id']
        );
        $data['total'] = $this->carritoModel->calcularTotal(
            $identificador['id_usuario'],
            $identificador['session_id']
        );
        $data['count'] = $this->carritoModel->contarItems(
            $identificador['id_usuario'],
            $identificador['session_id']
        );

        $this->views->getView('carrito', 'index', $data);
    }

    /**
     * Agregar producto al carrito (AJAX)
     */
    public function agregar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit;
        }

        header('Content-Type: application/json');

        try {
            $id_producto = intval($_POST['id_producto'] ?? 0);
            $cantidad = intval($_POST['cantidad'] ?? 1);

            if ($id_producto <= 0 || $cantidad <= 0) {
                throw new \Exception('Datos inválidos');
            }

            // Obtener información del producto
            $producto = $this->productoModel->getProducto($id_producto);

            if (!$producto) {
                throw new \Exception('Producto no encontrado');
            }

            // Verificar stock
            if ($producto['stock'] < $cantidad) {
                throw new \Exception('Stock insuficiente. Disponible: ' . $producto['stock']);
            }

            $identificador = $this->getIdentificador();

            // Preparar datos
            $datos = [
                'id_usuario' => $identificador['id_usuario'],
                'session_id' => $identificador['session_id'],
                'id_producto' => $id_producto,
                'cantidad' => $cantidad,
                'precio' => $producto['precio_oferta'] ?? $producto['precio']
            ];

            $resultado = $this->carritoModel->agregarProducto($datos);

            if ($resultado) {
                $total_items = $this->carritoModel->contarItems(
                    $identificador['id_usuario'],
                    $identificador['session_id']
                );

                echo json_encode([
                    'type' => 'success',
                    'msg' => 'Producto agregado al carrito',
                    'total_items' => $total_items
                ]);
            } else {
                throw new \Exception('Error al agregar producto');
            }

        } catch (\Exception $e) {
            echo json_encode([
                'type' => 'error',
                'msg' => $e->getMessage()
            ]);
        }
        exit;
    }

    /**
     * Actualizar cantidad de un producto (AJAX)
     */
    public function actualizar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit;
        }

        header('Content-Type: application/json');

        try {
            $id_carrito = intval($_POST['id_carrito'] ?? 0);
            $cantidad = intval($_POST['cantidad'] ?? 0);

            if ($id_carrito <= 0 || $cantidad < 0) {
                throw new \Exception('Datos inválidos');
            }

            $identificador = $this->getIdentificador();

            $resultado = $this->carritoModel->actualizarCantidad(
                $id_carrito,
                $cantidad,
                $identificador['id_usuario'],
                $identificador['session_id']
            );

            if ($resultado) {
                $total = $this->carritoModel->calcularTotal(
                    $identificador['id_usuario'],
                    $identificador['session_id']
                );
                $total_items = $this->carritoModel->contarItems(
                    $identificador['id_usuario'],
                    $identificador['session_id']
                );

                echo json_encode([
                    'type' => 'success',
                    'msg' => 'Carrito actualizado',
                    'total' => number_format($total, 2),
                    'total_items' => $total_items
                ]);
            } else {
                throw new \Exception('Error al actualizar carrito');
            }

        } catch (\Exception $e) {
            echo json_encode([
                'type' => 'error',
                'msg' => $e->getMessage()
            ]);
        }
        exit;
    }

    /**
     * Eliminar producto del carrito (AJAX)
     */
    public function eliminar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit;
        }

        header('Content-Type: application/json');

        try {
            $id_carrito = intval($_POST['id_carrito'] ?? 0);

            if ($id_carrito <= 0) {
                throw new \Exception('Datos inválidos');
            }

            $identificador = $this->getIdentificador();

            $resultado = $this->carritoModel->eliminarProducto(
                $id_carrito,
                $identificador['id_usuario'],
                $identificador['session_id']
            );

            if ($resultado) {
                $total = $this->carritoModel->calcularTotal(
                    $identificador['id_usuario'],
                    $identificador['session_id']
                );
                $total_items = $this->carritoModel->contarItems(
                    $identificador['id_usuario'],
                    $identificador['session_id']
                );

                echo json_encode([
                    'type' => 'success',
                    'msg' => 'Producto eliminado',
                    'total' => number_format($total, 2),
                    'total_items' => $total_items
                ]);
            } else {
                throw new \Exception('Error al eliminar producto');
            }

        } catch (\Exception $e) {
            echo json_encode([
                'type' => 'error',
                'msg' => $e->getMessage()
            ]);
        }
        exit;
    }

    /**
     * Vaciar todo el carrito (AJAX)
     */
    public function vaciar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit;
        }

        header('Content-Type: application/json');

        try {
            $identificador = $this->getIdentificador();

            $resultado = $this->carritoModel->vaciarCarrito(
                $identificador['id_usuario'],
                $identificador['session_id']
            );

            if ($resultado) {
                echo json_encode([
                    'type' => 'success',
                    'msg' => 'Carrito vaciado',
                    'total_items' => 0
                ]);
            } else {
                throw new \Exception('Error al vaciar carrito');
            }

        } catch (\Exception $e) {
            echo json_encode([
                'type' => 'error',
                'msg' => $e->getMessage()
            ]);
        }
        exit;
    }

    /**
     * Obtener cantidad de items en el carrito (AJAX)
     */
    public function contador()
    {
        header('Content-Type: application/json');

        try {
            $identificador = $this->getIdentificador();

            $total_items = $this->carritoModel->contarItems(
                $identificador['id_usuario'],
                $identificador['session_id']
            );

            echo json_encode([
                'total_items' => $total_items
            ]);

        } catch (\Exception $e) {
            echo json_encode([
                'total_items' => 0
            ]);
        }
        exit;
    }

    /**
     * Obtener carrito completo (AJAX)
     */
    public function obtener()
    {
        header('Content-Type: application/json');

        try {
            $identificador = $this->getIdentificador();

            $items = $this->carritoModel->obtenerCarrito(
                $identificador['id_usuario'],
                $identificador['session_id']
            );

            $total = $this->carritoModel->calcularTotal(
                $identificador['id_usuario'],
                $identificador['session_id']
            );

            $total_items = $this->carritoModel->contarItems(
                $identificador['id_usuario'],
                $identificador['session_id']
            );

            echo json_encode([
                'type' => 'success',
                'items' => $items,
                'total' => number_format($total, 2),
                'total_items' => $total_items
            ]);

        } catch (\Exception $e) {
            echo json_encode([
                'type' => 'error',
                'msg' => $e->getMessage()
            ]);
        }
        exit;
    }

    /**
     * Proceder al checkout
     */
    public function checkout()
    {
        // Verificar que el usuario esté autenticado
        if (!isset($_SESSION['id_usuario'])) {
            header('Location: ' . BASE_URL . 'auth?redirect=carrito/checkout');
            exit;
        }

        $identificador = $this->getIdentificador();

        // Verificar que haya productos en el carrito
        $items = $this->carritoModel->obtenerCarrito(
            $identificador['id_usuario'],
            $identificador['session_id']
        );

        if (empty($items)) {
            header('Location: ' . BASE_URL . 'carrito');
            exit;
        }

        $data['title'] = 'Finalizar Compra';
        $data['items'] = $items;
        $data['subtotal'] = $this->carritoModel->calcularTotal(
            $identificador['id_usuario'],
            $identificador['session_id']
        );
        $data['impuestos'] = $data['subtotal'] * 0.19; // 19% IVA
        $data['envio'] = 5.00; // Costo fijo de envío
        $data['total'] = $data['subtotal'] + $data['impuestos'] + $data['envio'];

        $this->views->getView('carrito', 'checkout', $data);
    }
}
