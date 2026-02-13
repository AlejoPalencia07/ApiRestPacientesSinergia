<?php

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

use App\Config\Database;

try {
    $db = new Database();
    $conn = $db->connect();
    
    echo "✓ Conexión a BD exitosa\n\n";
    
    // Verificar tabla
    $query = "SHOW TABLES LIKE 'pacientes'";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch();
    
    if ($result) {
        echo "✓ Tabla pacientes existe\n\n";
        
        // Ver estructura
        $query = "DESC pacientes";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $columns = $stmt->fetchAll();
        
        echo "Estructura de la tabla:\n";
        foreach ($columns as $col) {
            echo "  - " . $col['Field'] . " (" . $col['Type'] . ")\n";
        }
        
        // Contar registros
        $query = "SELECT COUNT(*) as total FROM pacientes";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $count = $stmt->fetch();
        
        echo "\nTotal de pacientes: " . $count['total'] . "\n";
        
    } else {
        echo "✗ La tabla pacientes NO existe\n";
        echo "\nCreando tabla...\n";
        
        $createTable = "CREATE TABLE pacientes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nombre VARCHAR(100) NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            telefono VARCHAR(20) NOT NULL,
            genero ENUM('M', 'F', 'O') NOT NULL,
            fecha_nacimiento DATE NOT NULL,
            direccion VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";
        
        $stmt = $conn->prepare($createTable);
        if ($stmt->execute()) {
            echo "✓ Tabla pacientes creada exitosamente\n";
        } else {
            echo "✗ Error al crear tabla\n";
        }
    }
    
} catch (Exception $e) {
    echo "✗ Error de conexión: " . $e->getMessage() . "\n";
}
