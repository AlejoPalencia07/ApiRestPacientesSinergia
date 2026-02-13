<?php

use App\Helpers\Response;
use App\Helpers\JWT;
use App\Middleware\AuthMiddleware;

// Habilitar manejo de errores
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Definir la ruta base
define('BASE_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
define('APP_PATH', BASE_PATH . 'api' . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR);

// Autoloading
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $base_dir = APP_PATH;

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', DIRECTORY_SEPARATOR, $relative_class) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

// Headers CORS y Content-Type
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

// Manejar preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Obtener método y ruta
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Remover la ruta base del proyecto
$basePath = '/ApiRestPacientes/public';
if (strpos($path, $basePath) === 0) {
    $path = substr($path, strlen($basePath));
}

// Remover la barra inicial y final
$path = trim($path, '/');

// Parser de rutas
$routes = [
    'GET' => [
        // Rutas de autenticación (públicas)
        'api/auth/me' => 'AuthController@me',
        
        // Rutas de pacientes (públicas para consumo de API)
        'api/pacientes' => 'PacientesController@getAll',
        'api/pacientes/search' => 'PacientesController@search',
        'api/pacientes/(\d+)' => 'PacientesController@getById',
    ],
    'POST' => [
        // Rutas de autenticación (públicas)
        'api/auth/register' => 'AuthController@register',
        'api/auth/login' => 'AuthController@login',
        'api/auth/refresh' => 'AuthController@refresh',
        
        // Rutas de pacientes (públicas para consumo de API)
        'api/pacientes' => 'PacientesController@create',
    ],
    'PUT' => [
        // Rutas de pacientes (públicas)
        'api/pacientes/(\d+)' => 'PacientesController@update',
    ],
    'DELETE' => [
        // Rutas de pacientes (públicas)
        'api/pacientes/(\d+)' => 'PacientesController@delete',
    ]
];

// Definir rutas públicas (no requieren JWT)
$publicRoutes = [
    'api/auth/register',
    'api/auth/login',
    'api/auth/refresh',
    'api/pacientes',
    'api/pacientes/search'
];

// Función para procesar rutas
function processRoute($method, $path, $routes, $publicRoutes)
{
    if (!isset($routes[$method])) {
        Response::error('Método no permitido', 405);
        return;
    }

    foreach ($routes[$method] as $route => $action) {
        $pattern = preg_replace('/\([^)]*\)/', '([^/]+)', $route);
        $pattern = '#^' . $pattern . '$#';

        if (preg_match($pattern, $path, $matches)) {
            array_shift($matches); // Remover el match completo

            // Verificar si la ruta requiere autenticación
            $isPublicRoute = in_array($route, $publicRoutes);
            
            if (!$isPublicRoute) {
                // Validar token JWT
                $payload = JWT::validate();
                if (!$payload) {
                    Response::unauthorized('Token inválido, expirado o no proporcionado');
                    return;
                }
                
                // Pasar el payload al contexto de la solicitud
                $_JWT_PAYLOAD = $payload;
            }

            [$controllerName, $methodName] = explode('@', $action);
            $controllerClass = 'App\\Controllers\\' . $controllerName;

            try {
                $controller = new $controllerClass();
                
                if (!method_exists($controller, $methodName)) {
                    Response::error('Método no encontrado', 404);
                    return;
                }

                // Llamar el método con los parámetros extraídos
                if (count($matches) > 0) {
                    call_user_func_array([$controller, $methodName], $matches);
                } else {
                    call_user_func([$controller, $methodName]);
                }
                return;
            } catch (\Exception $e) {
                Response::error($e->getMessage(), 500);
                return;
            }
        }
    }

    // Ruta no encontrada
    Response::error('Ruta no encontrada', 404);
}

// Procesar la ruta
processRoute($method, $path, $routes, $publicRoutes);
