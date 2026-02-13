#!/usr/bin/env php
<?php

/**
 * Simple Test Runner para pruebas unitarias
 * Ejecuta tests sin depender de PHPUnit completo
 */

// Path setup
define('BASE_PATH', __DIR__ . DIRECTORY_SEPARATOR);
define('APP_PATH', __DIR__ . DIRECTORY_SEPARATOR . 'api' . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR);

// Autoload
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

// Colors para output
class Colors {
    const GREEN = "\033[32m";
    const RED = "\033[31m";
    const YELLOW = "\033[33m";
    const BLUE = "\033[34m";
    const RESET = "\033[0m";
}

// Simple test base class
abstract class TestCase {
    protected $testsPassed = 0;
    protected $testsFailed = 0;
    protected $testsRun = 0;

    public function runTests() {
        $reflection = new ReflectionClass($this);
        $methods = $reflection->getMethods(ReflectionMethod::IS_PUBLIC);
        
        echo "\n" . Colors::BLUE . "Running tests for: " . $reflection->getShortName() . Colors::RESET . "\n";
        
        foreach ($methods as $method) {
            if (strpos($method->getName(), 'test') === 0) {
                $this->runTest($method->getName());
            }
        }
    }

    private function runTest($methodName) {
        $this->testsRun++;
        try {
            if (method_exists($this, 'setUp')) {
                $this->setUp();
            }
            
            $this->{$methodName}();
            
            if (method_exists($this, 'tearDown')) {
                $this->tearDown();
            }
            
            echo Colors::GREEN . "✓" . Colors::RESET . " " . $methodName . "\n";
            $this->testsPassed++;
        } catch (Exception $e) {
            echo Colors::RED . "✗" . Colors::RESET . " " . $methodName . " - " . $e->getMessage() . "\n";
            $this->testsFailed++;
        }
    }

    protected function assertTrue($condition, $message = '') {
        if (!$condition) {
            throw new Exception("Assertion failed: " . $message);
        }
    }

    protected function assertFalse($condition, $message = '') {
        if ($condition) {
            throw new Exception("Assertion failed: " . $message);
        }
    }

    protected function assertEquals($expected, $actual, $message = '') {
        if ($expected !== $actual) {
            throw new Exception("Expected '$expected', got '$actual'. " . $message);
        }
    }

    protected function assertNotEquals($expected, $actual, $message = '') {
        if ($expected === $actual) {
            throw new Exception("Values should not be equal. " . $message);
        }
    }

    protected function assertArrayHasKey($key, $array, $message = '') {
        if (!isset($array[$key])) {
            throw new Exception("Array does not have key '$key'. " . $message);
        }
    }

    protected function assertArrayNotHasKey($key, $array, $message = '') {
        if (isset($array[$key])) {
            throw new Exception("Array should not have key '$key'. " . $message);
        }
    }

    protected function assertStringContainsString($needle, $haystack, $message = '') {
        if (strpos($haystack, $needle) === false) {
            throw new Exception("'$haystack' does not contain '$needle'. " . $message);
        }
    }

    protected function assertContains($needle, $array, $message = '') {
        if (!in_array($needle, $array)) {
            throw new Exception("Array does not contain '$needle'. " . $message);
        }
    }

    protected function assertNotContains($needle, $array, $message = '') {
        if (in_array($needle, $array)) {
            throw new Exception("Array should not contain '$needle'. " . $message);
        }
    }

    protected function assertCount($expected, $array, $message = '') {
        $count = is_array($array) ? count($array) : 0;
        if ($count !== $expected) {
            throw new Exception("Expected count $expected, got $count. " . $message);
        }
    }

    protected function assertIsString($value) {
        if (!is_string($value)) {
            throw new Exception("Value is not a string");
        }
    }

    protected function assertIsInt($value) {
        if (!is_int($value)) {
            throw new Exception("Value is not an integer");
        }
    }

    protected function assertIsArray($value) {
        if (!is_array($value)) {
            throw new Exception("Value is not an array");
        }
    }

    public function getResults() {
        return [
            'total' => $this->testsRun,
            'passed' => $this->testsPassed,
            'failed' => $this->testsFailed
        ];
    }
}

// Import test classes
require_once BASE_PATH . 'tests/Unit/ValidatorTest.php';
require_once BASE_PATH . 'tests/Unit/JWTTest.php';
require_once BASE_PATH . 'tests/Unit/ResponseTest.php';
require_once BASE_PATH . 'tests/Unit/Models/UsuarioTest.php';
require_once BASE_PATH . 'tests/Unit/Models/PacientesTest.php';
require_once BASE_PATH . 'tests/Feature/UsuariosControllerTest.php';
require_once BASE_PATH . 'tests/Feature/PacientesControllerTest.php';

// Run all tests
$totalTests = 0;
$totalPassed = 0;
$totalFailed = 0;

$testClasses = [
    'Tests\Unit\ValidatorTest',
    'Tests\Unit\JWTTest',
    'Tests\Unit\ResponseTest',
    'Tests\Unit\Models\UsuarioTest',
    'Tests\Unit\Models\PacientesTest',
    'Tests\Feature\UsuariosControllerTest',
    'Tests\Feature\PacientesControllerTest',
];

foreach ($testClasses as $className) {
    if (class_exists($className)) {
        $test = new $className();
        $test->runTests();
        $results = $test->getResults();
        
        $totalTests += $results['total'];
        $totalPassed += $results['passed'];
        $totalFailed += $results['failed'];
    }
}

// Summary
echo "\n" . str_repeat("=", 50) . "\n";
echo Colors::BLUE . "TEST SUMMARY" . Colors::RESET . "\n";
echo str_repeat("=", 50) . "\n";
echo "Total tests: " . Colors::BLUE . $totalTests . Colors::RESET . "\n";
echo Colors::GREEN . "Passed: " . $totalPassed . Colors::RESET . "\n";
echo Colors::RED . "Failed: " . $totalFailed . Colors::RESET . "\n";
echo str_repeat("=", 50) . "\n";

if ($totalFailed === 0) {
    echo Colors::GREEN . "\n✓ All tests passed!" . Colors::RESET . "\n\n";
    exit(0);
} else {
    echo Colors::RED . "\n✗ Some tests failed!" . Colors::RESET . "\n\n";
    exit(1);
}
