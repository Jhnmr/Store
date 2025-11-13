<?php
namespace Config;

class Helpers
{
    public function getModal(string $nameModal, string $tituloModal)
    {
        $view = "Views/template/modals/{$nameModal}.php";
        require_once $view;
    }

    public function generateToken()
    {
        return bin2hex(random_bytes(32));
    }

    public function strClean($strCadena)
    {
        $string = preg_replace(['/\s+/', '/^\s|\s$/'], [' ', ''], $strCadena);
        $string = trim($string);
        $string = stripslashes($string);
        $string = str_ireplace("<script>", "", $string);
        $string = str_ireplace("</script>", "", $string);
        $string = str_ireplace("<script src>", "", $string);
        $string = str_ireplace("<script type=>", "", $string);
        $string = str_ireplace("SELECT * FROM", "", $string);
        $string = str_ireplace("DELETE FROM", "", $string);
        $string = str_ireplace("INSERT INTO", "", $string);
        $string = str_ireplace("SELECT COUNT(*) FROM", "", $string);
        $string = str_ireplace("DROP TABLE", "", $string);
        $string = str_ireplace("OR '1'='1", "", $string);
        $string = str_ireplace('OR "1"="1"', "", $string);
        $string = str_ireplace('OR ´1´=´1´', "", $string);
        $string = str_ireplace("is NULL; --", "", $string);
        $string = str_ireplace("LIKE '", "", $string);
        $string = str_ireplace('LIKE "', "", $string);
        $string = str_ireplace("LIKE ´", "", $string);
        $string = str_ireplace("OR 'a'='a", "", $string);
        $string = str_ireplace('OR "a"="a', "", $string);
        $string = str_ireplace("OR ´a´=´a", "", $string);
        $string = str_ireplace("--", "", $string);
        $string = str_ireplace("^", "", $string);
        $string = str_ireplace("[", "", $string);
        $string = str_ireplace("]", "", $string);
        $string = str_ireplace("==", "", $string);
        return $string;
    }

    public function hash($password)
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public function formatMoney($amount)
    {
        return number_format($amount, 2, '.', ',');
    }

    public function now()
    {
        return date('Y-m-d H:i:s');
    }

    public function uploadImage($file, $name, $folder = "products/")
    {
        $url_temp = $file['tmp_name'];
        $destino = 'assets/images/' . $folder . $name;
        
        if (move_uploaded_file($url_temp, $destino)) {
            return $destino;
        }
        return false;
    }

    public function deleteImage($name, $folder = "products/")
    {
        unlink('assets/images/' . $folder . $name);
    }

    /**
     * Generar token CSRF
     */
    public function generateCSRFToken()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['csrf_token_time'] = time();
        }

        return $_SESSION['csrf_token'];
    }

    /**
     * Validar token CSRF
     */
    public function validateCSRFToken($token)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Verificar que existe el token en sesión
        if (empty($_SESSION['csrf_token'])) {
            return false;
        }

        // Verificar que el token no haya expirado (1 hora)
        if (!empty($_SESSION['csrf_token_time'])) {
            $tiempo_transcurrido = time() - $_SESSION['csrf_token_time'];
            if ($tiempo_transcurrido > 3600) {
                unset($_SESSION['csrf_token']);
                unset($_SESSION['csrf_token_time']);
                return false;
            }
        }

        // Comparar tokens de forma segura
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Obtener campo oculto con token CSRF para formularios
     */
    public function csrfField()
    {
        $token = $this->generateCSRFToken();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
    }

    /**
     * Obtener meta tag con token CSRF para AJAX
     */
    public function csrfMeta()
    {
        $token = $this->generateCSRFToken();
        return '<meta name="csrf-token" content="' . htmlspecialchars($token) . '">';
    }

    /**
     * Regenerar token CSRF
     */
    public function regenerateCSRFToken()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();

        return $_SESSION['csrf_token'];
    }
}
