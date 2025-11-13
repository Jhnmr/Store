# 🛒 Tienda E-commerce - Sistema Completo de Comercio Electrónico

![PHP](https://img.shields.io/badge/PHP-7.4+-777BB4?style=flat&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-5.7+-4479A1?style=flat&logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5-7952B3?style=flat&logo=bootstrap&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-green.svg)

Sistema de comercio electrónico completo desarrollado en PHP con arquitectura MVC personalizada. Incluye gestión de productos, categorías, usuarios, pedidos y panel de administración.

---

## 📋 Tabla de Contenidos

- [Características](#-características)
- [Requisitos](#-requisitos)
- [Instalación](#-instalación)
- [Configuración](#-configuración)
- [Estructura del Proyecto](#-estructura-del-proyecto)
- [Uso](#-uso)
- [API](#-api)
- [Seguridad](#-seguridad)
- [Contribuir](#-contribuir)
- [Licencia](#-licencia)

---

## ✨ Características

### Para Clientes
- ✅ Registro e inicio de sesión de usuarios
- ✅ Catálogo de productos con búsqueda y filtros
- ✅ Carrito de compras persistente
- ✅ Proceso de checkout completo
- ✅ Historial de pedidos
- ✅ Perfil de usuario editable
- ✅ Sistema de reseñas y calificaciones
- ✅ Cupones de descuento

### Para Administradores
- ✅ Panel de administración completo
- ✅ Gestión de productos (CRUD)
- ✅ Gestión de categorías
- ✅ Gestión de usuarios y roles
- ✅ Gestión de pedidos
- ✅ Exportación de reportes (PDF/Excel)
- ✅ Dashboard con estadísticas
- ✅ Sistema de logs de actividad

### Características Técnicas
- ✅ Arquitectura MVC personalizada
- ✅ PDO para acceso a base de datos
- ✅ Prepared statements (anti SQL Injection)
- ✅ Password hashing con bcrypt
- ✅ Sistema de enrutamiento
- ✅ Autoloader PSR-4
- ✅ Responsive design (Bootstrap 5)
- ✅ AJAX para operaciones asíncronas
- ✅ Validación de formularios (cliente y servidor)

---

## 💻 Requisitos

### Requisitos del Sistema
- **PHP:** >= 7.4
- **MySQL:** >= 5.7 o MariaDB >= 10.2
- **Apache:** >= 2.4 (con mod_rewrite habilitado)
- **Composer:** >= 2.0

### Extensiones PHP Requeridas
```bash
- pdo
- pdo_mysql
- mbstring
- openssl
- json
- fileinfo
- gd (para manipulación de imágenes)
```

### Dependencias (instaladas vía Composer)
- phpmailer/phpmailer ^6.8
- tecnickcom/tcpdf ^6.7
- phpoffice/phpspreadsheet ^2.1

---

## 🚀 Instalación

### 1. Clonar el Repositorio
```bash
git clone https://github.com/tu-usuario/tienda-ecommerce.git
cd tienda-ecommerce
```

### 2. Instalar Dependencias
```bash
composer install
```

### 3. Configurar Variables de Entorno
```bash
# Copiar el archivo de ejemplo
cp .env.example .env

# Editar el archivo .env con tus configuraciones
nano .env
```

### 4. Crear la Base de Datos
```bash
# Opción 1: Desde línea de comandos
mysql -u root -p < database/schema.sql

# Opción 2: Importar desde phpMyAdmin
# - Abrir phpMyAdmin
# - Crear base de datos "tienda"
# - Importar el archivo database/schema.sql
```

### 5. Configurar Apache

#### Opción A: Virtual Host (Recomendado)
```apache
<VirtualHost *:80>
    ServerName tienda.local
    DocumentRoot "/ruta/a/Store"

    <Directory "/ruta/a/Store">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog "/ruta/a/logs/tienda-error.log"
    CustomLog "/ruta/a/logs/tienda-access.log" common
</VirtualHost>
```

Agregar al archivo hosts:
```bash
# Linux/Mac: /etc/hosts
# Windows: C:\Windows\System32\drivers\etc\hosts
127.0.0.1 tienda.local
```

#### Opción B: Subdirectorio
Colocar el proyecto en `htdocs/Tienda` y acceder vía `http://localhost/Tienda`

### 6. Configurar Permisos (Linux/Mac)
```bash
# Dar permisos de escritura a directorios
chmod -R 775 tmp/
chmod -R 775 Assets/img/productos/
chmod -R 775 Assets/img/categorias/
chmod -R 775 database/backups/

# Si usas SELinux
chcon -R -t httpd_sys_rw_content_t tmp/
chcon -R -t httpd_sys_rw_content_t Assets/img/
```

### 7. Verificar Instalación
Abrir en el navegador:
```
http://tienda.local
```

**Credenciales de Administrador por Defecto:**
- Email: `admin@tienda.com`
- Contraseña: `admin123`

⚠️ **IMPORTANTE:** Cambiar estas credenciales inmediatamente después del primer acceso.

---

## ⚙️ Configuración

### Configuración de Base de Datos (.env)
```env
DB_HOST=localhost
DB_PORT=3306
DB_NAME=tienda
DB_USER=root
DB_PASS=tu_contraseña
```

### Configuración de Email (Gmail)
```env
EMAIL_HOST=smtp.gmail.com
EMAIL_PORT=465
EMAIL_USER=tu@gmail.com
EMAIL_PASS=tu_app_password
EMAIL_FROM=no-reply@tienda.com
EMAIL_ENCRYPTION=ssl
```

**Nota:** Para Gmail, necesitas generar una "Contraseña de Aplicación":
1. Ir a https://myaccount.google.com/security
2. Activar verificación en 2 pasos
3. Generar contraseña de aplicación

### Configuración de PayPal
```env
PAYPAL_MODE=sandbox
PAYPAL_CLIENT_ID=tu_client_id
PAYPAL_CLIENT_SECRET=tu_client_secret
```

**Para obtener credenciales de PayPal:**
1. Crear cuenta en https://developer.paypal.com
2. Ir a Dashboard > My Apps & Credentials
3. Crear aplicación
4. Copiar Client ID y Secret

### Configuración de Producción
Antes de subir a producción, modificar:
```env
APP_ENV=production
APP_DEBUG=false
DISPLAY_ERRORS=false
PAYPAL_MODE=live
```

---

## 📁 Estructura del Proyecto

```
Store/
├── App/                        # Clases base del framework
│   ├── autoload.php           # Autoloader PSR-4
│   ├── Controller.php         # Controlador base
│   ├── Views.php              # Motor de vistas
│   ├── Session.php            # Gestión de sesiones
│   ├── Validation.php         # Validaciones
│   └── Middleware.php         # Middlewares (auth, CSRF)
│
├── Assets/                    # Recursos estáticos
│   ├── css/                   # Hojas de estilo
│   ├── js/                    # JavaScript
│   │   └── modulos/          # Módulos JS por funcionalidad
│   └── img/                   # Imágenes
│       ├── productos/         # Imágenes de productos
│       └── categorias/        # Imágenes de categorías
│
├── Config/                    # Configuración
│   ├── config.php            # Configuración principal
│   ├── App.php               # Lógica de aplicación
│   ├── Database.php          # Conexión a BD
│   ├── Query.php             # Clase para queries
│   └── helpers.php           # Funciones auxiliares
│
├── Controllers/               # Controladores MVC
│   ├── Principal.php         # Página principal
│   ├── Auth.php              # Autenticación
│   ├── Admin.php             # Panel admin
│   ├── Productos.php         # Gestión productos
│   ├── Categorias.php        # Gestión categorías
│   ├── Usuarios.php          # Gestión usuarios
│   ├── Pedidos.php           # Gestión pedidos
│   ├── Carrito.php           # Carrito de compras
│   └── Errors.php            # Manejo de errores
│
├── Models/                    # Modelos de datos
│   ├── PrincipalModel.php    # Modelo principal
│   ├── UsuariosModel.php     # Modelo usuarios
│   ├── AdminModel.php        # Modelo admin
│   └── CarritoModel.php      # Modelo carrito
│
├── Views/                     # Vistas
│   ├── Principal/            # Vistas públicas
│   ├── Admin/                # Vistas admin
│   ├── Auth/                 # Login/registro
│   ├── Template_Principal/   # Templates públicos
│   └── template/             # Templates admin
│
├── database/                  # Base de datos
│   ├── schema.sql            # Esquema de BD
│   └── seeders.sql           # Datos de prueba
│
├── vendor/                    # Dependencias Composer
├── tmp/                       # Archivos temporales
├── .env                       # Configuración (NO subir a Git)
├── .env.example              # Ejemplo de configuración
├── .gitignore                # Archivos ignorados por Git
├── .htaccess                 # Configuración Apache
├── composer.json             # Dependencias PHP
├── index.php                 # Punto de entrada
└── README.md                 # Este archivo
```

---

## 🎯 Uso

### Para Usuarios

#### Registro
```
1. Ir a http://tutienda.com/auth/register
2. Completar formulario
3. Confirmar email (si está configurado)
4. Iniciar sesión
```

#### Comprar Productos
```
1. Navegar por el catálogo
2. Agregar productos al carrito
3. Ir al carrito
4. Proceder al checkout
5. Completar datos de facturación/envío
6. Realizar pago
7. Recibir confirmación
```

### Para Administradores

#### Acceder al Panel Admin
```
URL: http://tutienda.com/admin
Requiere: Rol de Administrador (id_rol = 1)
```

#### Gestionar Productos
```php
// Crear producto
POST /productos/registrar
{
    "codigo": "PROD-001",
    "nombre": "Producto Ejemplo",
    "precio": 99.99,
    "stock": 10,
    "id_categoria": 1,
    ...
}

// Actualizar producto
POST /productos/actualizar
{
    "id": 1,
    "nombre": "Nuevo Nombre",
    ...
}

// Eliminar producto
GET /productos/eliminar/1
```

#### Generar Reportes
```
PDF: /admin/exportarPDF
Excel: /admin/exportarExcel
```

---

## 📡 API

### Endpoints Públicos

#### Autenticación
```http
POST /auth/login
Content-Type: application/json

{
    "email": "usuario@example.com",
    "clave": "password123"
}

Response:
{
    "type": "success",
    "msg": "Login exitoso",
    "usuario": {...}
}
```

```http
POST /auth/registrar
Content-Type: application/json

{
    "nombres": "Juan",
    "apellidos": "Pérez",
    "email": "juan@example.com",
    "clave": "password123"
}

Response:
{
    "type": "success",
    "msg": "Cuenta creada correctamente"
}
```

#### Productos
```http
GET /api/productos
GET /api/productos/{id}
GET /api/productos/categoria/{id_categoria}
GET /api/productos/buscar?q=termino
```

#### Carrito
```http
POST /carrito/agregar
POST /carrito/actualizar
POST /carrito/eliminar
GET /carrito/obtener
```

### Endpoints Protegidos (Requieren Autenticación)

#### Pedidos
```http
GET /pedidos/listar
GET /pedidos/detalle/{id}
POST /pedidos/crear
```

#### Admin (Requiere Rol Administrador)
```http
GET /admin/dashboard
GET /admin/estadisticas
POST /productos/crear
PUT /productos/actualizar/{id}
DELETE /productos/eliminar/{id}
```

---

## 🔒 Seguridad

### Medidas Implementadas

✅ **Prepared Statements** - Prevención de SQL Injection
```php
$sql = "SELECT * FROM usuarios WHERE email = ?";
$this->select($sql, [$email]);
```

✅ **Password Hashing** - Contraseñas encriptadas con bcrypt
```php
$hash = password_hash($password, PASSWORD_DEFAULT);
```

✅ **Validación de Entrada** - Sanitización de datos
```php
$email = filter_var($email, FILTER_VALIDATE_EMAIL);
```

✅ **.htaccess** - Protección de archivos sensibles
```apache
<FilesMatch "\.(env|sql|log)$">
    Require all denied
</FilesMatch>
```

✅ **CSRF Protection** - Tokens anti falsificación
```php
// Implementado en App/Middleware.php
```

✅ **Session Security** - Configuración segura de sesiones
```php
session_set_cookie_params([
    'lifetime' => 7200,
    'secure' => true,
    'httponly' => true,
    'samesite' => 'Strict'
]);
```

### Mejores Prácticas

🔐 **Cambiar Credenciales por Defecto**
```sql
UPDATE usuarios SET clave = ? WHERE email = 'admin@tienda.com';
```

🔐 **Usar HTTPS en Producción**
```apache
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

🔐 **Ocultar Errores PHP en Producción**
```php
display_errors = Off
log_errors = On
```

---

## 🧪 Testing

### Ejecutar Tests (Próximamente)
```bash
vendor/bin/phpunit
```

### Datos de Prueba
```bash
mysql -u root -p tienda < database/seeders.sql
```

---

## 🤝 Contribuir

Las contribuciones son bienvenidas. Por favor sigue estos pasos:

1. Fork el proyecto
2. Crea una rama para tu feature (`git checkout -b feature/NuevaCaracteristica`)
3. Commit tus cambios (`git commit -m 'Agregar nueva característica'`)
4. Push a la rama (`git push origin feature/NuevaCaracteristica`)
5. Abre un Pull Request

---

## 📝 Changelog

### v1.0.0 (2024-01-15)
- ✅ Lanzamiento inicial
- ✅ Sistema de autenticación
- ✅ Gestión de productos y categorías
- ✅ Carrito de compras
- ✅ Panel de administración
- ✅ Exportación PDF/Excel

---

## 📞 Soporte

Si encuentras algún problema o tienes preguntas:
- 📧 Email: contacto@tutienda.com
- 🐛 Issues: https://github.com/tu-usuario/tienda/issues

---

## 📄 Licencia

Este proyecto está bajo la Licencia MIT. Ver archivo `LICENSE` para más detalles.

---

## 👥 Autores

- **Tu Nombre** - *Desarrollo inicial* - [TuGitHub](https://github.com/tu-usuario)

---

## 🙏 Agradecimientos

- Bootstrap Team
- Font Awesome
- PHPMailer
- TCPDF
- PHPSpreadsheet

---

**Desarrollado con ❤️ por [Tu Nombre]**
