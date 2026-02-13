<?php

// Definir ruta base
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

// Cargar Composer autoloader si existe
if (file_exists(dirname(__DIR__) . '/vendor/autoload.php')) {
    require dirname(__DIR__) . '/vendor/autoload.php';
}
