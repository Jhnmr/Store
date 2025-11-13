<?php
namespace Controllers;

use App\Controller;
use App\Views;
use Config\Query;
use Models\UsuariosModel;

class Auth extends Controller
{
    protected $query;
    protected $views;
    protected $model;
    
    public function __construct()
    {
        parent::__construct();
        $this->views = new Views();
        $this->query = new Query();
        $this->model = new UsuariosModel();
        session_start();
    }
    
    public function index()
    {
        if (isset($_SESSION['id_usuario'])) {
            header('Location: ' . BASE_URL);
            exit;
        }
        header('Content-Type: text/html');
        $data['title'] = 'Iniciar Sesión';
        $this->views->getView('auth', "login", $data);
    }

    public function register()
    {
        $data['title'] = 'Crear Cuenta';
        $this->views->getView('auth', 'register', $data);
    }

    public function registrar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit;
        }

        header('Content-Type: application/json');

        try {
            // Validar campos requeridos
            $nombres = trim($_POST['nombres'] ?? $_POST['nombre'] ?? '');
            $apellidos = trim($_POST['apellidos'] ?? '');
            $email = trim($_POST['email'] ?? $_POST['correo'] ?? '');
            $clave = trim($_POST['clave'] ?? '');

            if (empty($nombres) || empty($apellidos) || empty($email) || empty($clave)) {
                throw new \Exception('Todos los campos son obligatorios');
            }

            // Validar email
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new \Exception('Email inválido');
            }

            $datos = [
                'nombres' => $nombres,
                'apellidos' => $apellidos,
                'email' => $email,
                'clave' => password_hash($clave, PASSWORD_DEFAULT),
                'id_rol' => 2, // Cliente por defecto
                'estado' => 1,
                'fecha_creacion' => date('Y-m-d H:i:s')
            ];

            $resultado = $this->model->registrarCliente($datos);

            if ($resultado) {
                echo json_encode([
                    'type' => 'success',
                    'status' => true,
                    'msg' => 'Cuenta creada correctamente',
                    'redirect' => BASE_URL . 'auth'
                ]);
            } else {
                echo json_encode([
                    'type' => 'error',
                    'status' => false,
                    'msg' => 'El correo ya existe'
                ]);
            }
        } catch (\Exception $e) {
            echo json_encode([
                'type' => 'error',
                'status' => false,
                'msg' => $e->getMessage()
            ]);
        }
        exit;
    }

    public function login()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit;
        }

        header('Content-Type: application/json');

        try {
            $email = trim($_POST['email'] ?? '');
            $clave = trim($_POST['clave'] ?? '');

            if (empty($email) || empty($clave)) {
                throw new \Exception('Todos los campos son obligatorios');
            }

            $usuario = $this->model->validarLogin($email);

            if ($usuario && password_verify($clave, $usuario['clave'])) {
                // Actualizar sesión
                $_SESSION['id_usuario'] = $usuario['id'];
                $_SESSION['nombre_usuario'] = $usuario['nombres'] . ' ' . $usuario['apellidos'];
                $_SESSION['email_usuario'] = $usuario['email'];
                $_SESSION['rol_usuario'] = $usuario['id_rol'];

                echo json_encode([
                    'type' => 'success',
                    'icono' => 'success',
                    'titulo' => 'Bienvenido',
                    'msg' => 'Inicio de sesión exitoso',
                    'mensaje' => 'Inicio de sesión exitoso'
                ]);
            } else {
                echo json_encode([
                    'type' => 'error',
                    'icono' => 'error',
                    'titulo' => 'Error',
                    'msg' => 'Datos incorrectos',
                    'mensaje' => 'Email o contraseña incorrectos'
                ]);
            }

        } catch (\Exception $e) {
            echo json_encode([
                'type' => 'error',
                'icono' => 'error',
                'titulo' => 'Error',
                'msg' => 'Error en el servidor',
                'mensaje' => 'Error en el servidor'
            ]);
        }
        exit;
    }

    public function logout()
    {
        session_destroy();
        header('Location: ' . BASE_URL . 'auth');
        exit;
    }
} 