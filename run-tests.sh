#!/bin/bash

# Script para ejecutar tests en Linux/Mac
# API Rest Pacientes - Test Runner

cd "$(dirname "$0")"

echo "=========================================="
echo "  API REST PACIENTES - TEST RUNNER"
echo "=========================================="
echo ""

# Verificar si PHP está disponible
if ! command -v php &> /dev/null; then
    echo "Error: PHP no está instalado"
    exit 1
fi

echo "Ejecutando pruebas..."
echo ""

php test-runner.php

TEST_RESULT=$?

echo ""
if [ $TEST_RESULT -eq 0 ]; then
    echo "✓ Tests completados exitosamente"
    exit 0
else
    echo "✗ Algunos tests fallaron"
    exit 1
fi
