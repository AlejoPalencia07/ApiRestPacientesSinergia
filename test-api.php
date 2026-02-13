<?php

header('Content-Type: application/json; charset=utf-8');

define('BASE_PATH', __DIR__ . DIRECTORY_SEPARATOR);
define('APP_PATH', BASE_PATH . 'api' . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR);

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

use App\Models\Pacientes;

try {
    $model = new Pacientes();
    
    // Obtener pacientes
    $pacientes = $model->getAll(100, 0);
    $total = $model->count();
    
    echo json_encode([
        'success' => true,
        'data' => [
            'pacientes' => $pacientes,
            'pagination' => [
                'total' => $total,
                'page' => 1,
                'limit' => 100,
                'pages' => ceil($total / 100)
            ]
        ]
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
