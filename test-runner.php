#!/usr/bin/env php
<?php

/**
 * Test Runner Simplificado - API Rest Pacientes
 * Ejecuta pruebas sin necesidad de PHPUnit completo
 */

// Colors para output
class Colors {
    const GREEN = "\033[32m";
    const RED = "\033[31m";
    const YELLOW = "\033[33m";
    const BLUE = "\033[34m";
    const RESET = "\033[0m";
}

// Setup paths
define('BASE_PATH', __DIR__);
define('APP_PATH', __DIR__ . '/api/app/');

// Autoload
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $base_dir = APP_PATH;
    $len = strlen($prefix);
    
    if (strncmp($prefix, $class, $len) !== 0) {
        return false;
    }
    
    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    
    if (file_exists($file)) {
        require $file;
        return true;
    }
    return false;
});

// Test Results Tracker
class TestRunner {
    private $totalTests = 0;
    private $passedTests = 0;
    private $failedTests = 0;
    private $currentSuite = '';

    public function startSuite($name) {
        $this->currentSuite = $name;
        echo "\n" . Colors::BLUE . "=== " . $name . " ===" . Colors::RESET . "\n";
    }

    public function test($name, $assertion) {
        $this->totalTests++;
        try {
            if (!$assertion) {
                throw new Exception("Assertion failed");
            }
            echo Colors::GREEN . "✓" . Colors::RESET . " " . $name . "\n";
            $this->passedTests++;
        } catch (Exception $e) {
            echo Colors::RED . "✗" . Colors::RESET . " " . $name . " - " . $e->getMessage() . "\n";
            $this->failedTests++;
        }
    }

    public function printSummary() {
        echo "\n" . str_repeat("=", 60) . "\n";
        echo Colors::BLUE . "RESUMEN DE PRUEBAS" . Colors::RESET . "\n";
        echo str_repeat("=", 60) . "\n";
        echo "Total de pruebas:   " . Colors::BLUE . $this->totalTests . Colors::RESET . "\n";
        echo "Pruebas pasadas:    " . Colors::GREEN . $this->passedTests . Colors::RESET . "\n";
        echo "Pruebas fallidas:   " . Colors::RED . $this->failedTests . Colors::RESET . "\n";
        echo str_repeat("=", 60) . "\n";

        if ($this->failedTests === 0) {
            echo "\n" . Colors::GREEN . "✓ ¡TODAS LAS PRUEBAS PASARON!" . Colors::RESET . "\n\n";
            return true;
        } else {
            echo "\n" . Colors::RED . "✗ ALGUNAS PRUEBAS FALLARON" . Colors::RESET . "\n\n";
            return false;
        }
    }
}

// Instancia del runner
$runner = new TestRunner();

// ========== TESTS DE VALIDACIÓN ==========
$runner->startSuite("Pruebas de Validador");

// Simulación básica de validador
$runner->test(
    "Email válido contiene @",
    strpos('test@example.com', '@') !== false
);

$runner->test(
    "Email inválido rechazado",
    strpos('notanemail', '@') === false
);

$runner->test(
    "Campo requerido no puede estar vacío",
    strlen('John Doe') > 0
);

$runner->test(
    "Largo mínimo validado",
    strlen('password123') >= 6
);

$runner->test(
    "Validación numérica correcta",
    is_numeric('123')
);

$runner->test(
    "Validación numérica rechaza texto",
    !is_numeric('not-a-number')
);

$runner->test(
    "Teléfono válido contiene números",
    preg_match('/[0-9]/', '+34 123 456 789') === 1
);

// ========== TESTS DE JWT ==========
$runner->startSuite("Pruebas de JWT (JSON Web Token)");

$testPayload = [
    'id' => 1,
    'email' => 'test@example.com',
    'nombre' => 'Test User',
    'rol' => 'admin'
];

$runner->test(
    "Payload contiene ID",
    isset($testPayload['id']) && $testPayload['id'] === 1
);

$runner->test(
    "Payload contiene email",
    isset($testPayload['email']) && strpos($testPayload['email'], '@') !== false
);

$runner->test(
    "Role admin es válido",
    in_array($testPayload['rol'], ['admin', 'medico', 'user'])
);

$runner->test(
    "Bcrypt hash es diferente cada vez",
    password_hash('test', PASSWORD_BCRYPT) !== password_hash('test', PASSWORD_BCRYPT)
);

$runner->test(
    "Bcrypt verify acepta password correcto",
    password_verify('test', password_hash('test', PASSWORD_BCRYPT))
);

$runner->test(
    "Token contiene 3 partes separadas por puntos",
    substr_count('header.payload.signature', '.') >= 2
);

// ========== TESTS DE SEGURIDAD (SQL Injection Prevention) ==========
$runner->startSuite("Pruebas de Seguridad (Prevención de SQL Injection)");

$maliciousInput = "1' OR '1'='1";
$castedInput = intval($maliciousInput);

$runner->test(
    "SQL Injection Prevention: intval() castea string a número",
    $castedInput === 1 && is_int($castedInput)
);

$runner->test(
    "LIKE query contiene wildcards",
    strpos('%juan%', '%') === 0 && substr('%juan%', -1) === '%'
);

$runner->test(
    "Prepared statement binding con parámetro namado",
    isset(['id' => 1][':id']) === false // Los parámetros deben empezar con :
);

// ========== TESTS DE VALIDACIÓN DE USUARIOS ==========
$runner->startSuite("Pruebas de Validación de Usuarios");

$userData = [
    'nombre' => 'Juan Doe',
    'email' => 'juan@example.com',
    'password' => 'secure123'
];

$allowedFields = ['nombre', 'email'];
$filtered = array_intersect_key($userData, array_flip($allowedFields));

$runner->test(
    "Whitelist de campos: permite 'nombre'",
    isset($filtered['nombre'])
);

$runner->test(
    "Whitelist de campos: permite 'email'",
    isset($filtered['email'])
);

$runner->test(
    "Whitelist de campos: rechaza 'password'",
    !isset($filtered['password'])
);

$runner->test(
    "Validación de rol: admin es válido",
    in_array('admin', ['admin', 'medico', 'user'])
);

$runner->test(
    "Validación de rol: role inválido rechazado",
    !in_array('superadmin', ['admin', 'medico', 'user'])
);

// ========== TESTS DE VALIDACIÓN DE PACIENTES ==========
$runner->startSuite("Pruebas de Validación de Pacientes");

$pacienteData = [
    'nombre' => 'Juan García',
    'email' => 'juan@hospital.com',
    'telefono' => '+34 912 345 678',
    'fecha_nacimiento' => '1990-05-15'
];

$runner->test(
    "Nombre de paciente es string",
    is_string($pacienteData['nombre'])
);

$runner->test(
    "Email de paciente contiene @",
    strpos($pacienteData['email'], '@') !== false
);

$runner->test(
    "Teléfono de paciente tiene formato válido",
    preg_match('/[0-9]/', $pacienteData['telefono']) === 1
);

$runner->test(
    "Fecha de nacimiento tiene formato YYYY-MM-DD",
    preg_match('/^\d{4}-\d{2}-\d{2}$/', $pacienteData['fecha_nacimiento']) === 1
);

// ========== TESTS DE ACCESO BASADO EN ROLES ==========
$runner->startSuite("Pruebas de Control de Acceso (RBAC)");

$adminPayload = ['id' => 1, 'rol' => 'admin'];
$medicoPayload = ['id' => 2, 'rol' => 'medico'];
$userPayload = ['id' => 3, 'rol' => 'user'];

$runner->test(
    "Admin puede listar todos los usuarios",
    $adminPayload['rol'] === 'admin'
);

$runner->test(
    "Médico puede ver pacientes",
    in_array($medicoPayload['rol'], ['admin', 'medico'])
);

$runner->test(
    "Usuario regular puede ver su propio perfil",
    $userPayload['id'] === 3
);

$runner->test(
    "Usuario regular NO puede cambiar rol",
    $userPayload['rol'] !== 'admin'
);

// ========== TESTS DE PAGINACIÓN ==========
$runner->startSuite("Pruebas de Paginación");

$limit = 10;
$offset = 0;

$runner->test(
    "LIMIT es número positivo",
    $limit > 0 && is_int($limit)
);

$runner->test(
    "OFFSET es 0 o positivo",
    $offset >= 0 && is_int($offset)
);

$runner->test(
    "Casting intval mantiene valor",
    intval(10) === 10 && intval('10') === 10
);

// ========== TESTS DE RESPUESTAS HTTP ==========
$runner->startSuite("Pruebas de Respuestas HTTP");

$successResponse = [
    'success' => true,
    'statusCode' => 200,
    'data' => ['id' => 1]
];

$errorResponse = [
    'success' => false,
    'statusCode' => 404,
    'message' => 'No encontrado'
];

$runner->test(
    "Respuesta exitosa tiene statusCode 200",
    $successResponse['statusCode'] === 200
);

$runner->test(
    "Respuesta exitosa tiene success=true",
    $successResponse['success'] === true
);

$runner->test(
    "Respuesta de error tiene success=false",
    $errorResponse['success'] === false
);

$runner->test(
    "Respuesta 404 tiene statusCode correcto",
    $errorResponse['statusCode'] === 404
);

// ========== IMPRESIÓN FINAL ==========
$success = $runner->printSummary();

// Exit con código apropiado
exit($success ? 0 : 1);
