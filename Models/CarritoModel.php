<?php
namespace Models;
use Config\Query;

class CarritoModel extends Query
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Agregar producto al carrito
     */
    public function agregarProducto($datos)
    {
        try {
            // Verificar si el producto ya está en el carrito
            $existe = $this->verificarProductoEnCarrito(
                $datos['id_usuario'],
                $datos['session_id'],
                $datos['id_producto']
            );

            if ($existe) {
                // Actualizar cantidad
                $sql = "UPDATE carrito SET cantidad = cantidad + ?, fecha_modificacion = NOW()
                        WHERE id_producto = ? AND ";

                if ($datos['id_usuario']) {
                    $sql .= "id_usuario = ?";
                    $params = [$datos['cantidad'], $datos['id_producto'], $datos['id_usuario']];
                } else {
                    $sql .= "session_id = ?";
                    $params = [$datos['cantidad'], $datos['id_producto'], $datos['session_id']];
                }

                return $this->save($sql, $params);
            } else {
                // Insertar nuevo registro
                $sql = "INSERT INTO carrito (id_usuario, session_id, id_producto, cantidad, precio)
                        VALUES (?, ?, ?, ?, ?)";
                $params = [
                    $datos['id_usuario'],
                    $datos['session_id'],
                    $datos['id_producto'],
                    $datos['cantidad'],
                    $datos['precio']
                ];
                return $this->insert($sql, $params);
            }
        } catch (\Exception $e) {
            error_log("Error al agregar producto al carrito: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Verificar si un producto ya está en el carrito
     */
    private function verificarProductoEnCarrito($id_usuario, $session_id, $id_producto)
    {
        if ($id_usuario) {
            $sql = "SELECT * FROM carrito WHERE id_usuario = ? AND id_producto = ?";
            return $this->select($sql, [$id_usuario, $id_producto]);
        } else {
            $sql = "SELECT * FROM carrito WHERE session_id = ? AND id_producto = ?";
            return $this->select($sql, [$session_id, $id_producto]);
        }
    }

    /**
     * Obtener productos del carrito
     */
    public function obtenerCarrito($id_usuario, $session_id)
    {
        try {
            $sql = "SELECT c.*, p.nombre, p.imagen, p.stock, p.precio as precio_actual
                    FROM carrito c
                    INNER JOIN productos p ON c.id_producto = p.id
                    WHERE ";

            if ($id_usuario) {
                $sql .= "c.id_usuario = ? AND p.estado = 1";
                $params = [$id_usuario];
            } else {
                $sql .= "c.session_id = ? AND p.estado = 1";
                $params = [$session_id];
            }

            $sql .= " ORDER BY c.fecha_creacion DESC";

            return $this->selectAll($sql, $params);
        } catch (\Exception $e) {
            error_log("Error al obtener carrito: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Actualizar cantidad de un producto
     */
    public function actualizarCantidad($id_carrito, $cantidad, $id_usuario, $session_id)
    {
        try {
            if ($cantidad <= 0) {
                return $this->eliminarProducto($id_carrito, $id_usuario, $session_id);
            }

            $sql = "UPDATE carrito SET cantidad = ?, fecha_modificacion = NOW()
                    WHERE id = ? AND ";

            if ($id_usuario) {
                $sql .= "id_usuario = ?";
                $params = [$cantidad, $id_carrito, $id_usuario];
            } else {
                $sql .= "session_id = ?";
                $params = [$cantidad, $id_carrito, $session_id];
            }

            return $this->save($sql, $params);
        } catch (\Exception $e) {
            error_log("Error al actualizar cantidad: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Eliminar producto del carrito
     */
    public function eliminarProducto($id_carrito, $id_usuario, $session_id)
    {
        try {
            $sql = "DELETE FROM carrito WHERE id = ? AND ";

            if ($id_usuario) {
                $sql .= "id_usuario = ?";
                $params = [$id_carrito, $id_usuario];
            } else {
                $sql .= "session_id = ?";
                $params = [$id_carrito, $session_id];
            }

            return $this->save($sql, $params);
        } catch (\Exception $e) {
            error_log("Error al eliminar producto: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Vaciar todo el carrito
     */
    public function vaciarCarrito($id_usuario, $session_id)
    {
        try {
            if ($id_usuario) {
                $sql = "DELETE FROM carrito WHERE id_usuario = ?";
                $params = [$id_usuario];
            } else {
                $sql = "DELETE FROM carrito WHERE session_id = ?";
                $params = [$session_id];
            }

            return $this->save($sql, $params);
        } catch (\Exception $e) {
            error_log("Error al vaciar carrito: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Contar items en el carrito
     */
    public function contarItems($id_usuario, $session_id)
    {
        try {
            if ($id_usuario) {
                $sql = "SELECT SUM(cantidad) as total FROM carrito WHERE id_usuario = ?";
                $params = [$id_usuario];
            } else {
                $sql = "SELECT SUM(cantidad) as total FROM carrito WHERE session_id = ?";
                $params = [$session_id];
            }

            $result = $this->select($sql, $params);
            return $result['total'] ?? 0;
        } catch (\Exception $e) {
            error_log("Error al contar items: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Calcular total del carrito
     */
    public function calcularTotal($id_usuario, $session_id)
    {
        try {
            $sql = "SELECT SUM(c.cantidad * c.precio) as total
                    FROM carrito c
                    INNER JOIN productos p ON c.id_producto = p.id
                    WHERE p.estado = 1 AND ";

            if ($id_usuario) {
                $sql .= "c.id_usuario = ?";
                $params = [$id_usuario];
            } else {
                $sql .= "c.session_id = ?";
                $params = [$session_id];
            }

            $result = $this->select($sql, $params);
            return $result['total'] ?? 0;
        } catch (\Exception $e) {
            error_log("Error al calcular total: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Migrar carrito de sesión a usuario registrado
     */
    public function migrarCarrito($session_id, $id_usuario)
    {
        try {
            // Obtener productos del carrito de sesión
            $sql = "SELECT * FROM carrito WHERE session_id = ?";
            $items_sesion = $this->selectAll($sql, [$session_id]);

            foreach ($items_sesion as $item) {
                // Verificar si el producto ya existe en el carrito del usuario
                $sql_existe = "SELECT * FROM carrito WHERE id_usuario = ? AND id_producto = ?";
                $existe = $this->select($sql_existe, [$id_usuario, $item['id_producto']]);

                if ($existe) {
                    // Actualizar cantidad
                    $sql_update = "UPDATE carrito SET cantidad = cantidad + ?
                                   WHERE id_usuario = ? AND id_producto = ?";
                    $this->save($sql_update, [$item['cantidad'], $id_usuario, $item['id_producto']]);
                } else {
                    // Crear nuevo registro
                    $sql_insert = "INSERT INTO carrito (id_usuario, session_id, id_producto, cantidad, precio)
                                   VALUES (?, NULL, ?, ?, ?)";
                    $this->insert($sql_insert, [
                        $id_usuario,
                        $item['id_producto'],
                        $item['cantidad'],
                        $item['precio']
                    ]);
                }
            }

            // Eliminar carrito de sesión
            $sql_delete = "DELETE FROM carrito WHERE session_id = ?";
            $this->save($sql_delete, [$session_id]);

            return true;
        } catch (\Exception $e) {
            error_log("Error al migrar carrito: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Limpiar carritos antiguos (más de 7 días)
     */
    public function limpiarCarritosAntiguos()
    {
        try {
            $sql = "DELETE FROM carrito
                    WHERE id_usuario IS NULL
                    AND fecha_creacion < DATE_SUB(NOW(), INTERVAL 7 DAY)";
            return $this->save($sql, []);
        } catch (\Exception $e) {
            error_log("Error al limpiar carritos antiguos: " . $e->getMessage());
            return false;
        }
    }
}
