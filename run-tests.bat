@echo off
REM Script para ejecutar tests en Windows
REM API Rest Pacientes - Test Runner

setlocal enabledelayedexpansion

cls
echo.
echo ==========================================
echo   API REST PACIENTES - TEST RUNNER
echo ==========================================
echo.

REM Verificar si PHP está en XAMPP
if not exist "C:\xampp\php\php.exe" (
    echo Error: PHP no encontrado en C:\xampp\php\php.exe
    echo Por favor, instale XAMPP o ajuste la ruta en este script
    pause
    exit /b 1
)

echo Ejecutando pruebas...
echo.

C:\xampp\php\php.exe test-runner.php

if %errorlevel% equ 0 (
    echo.
    echo Tests completados exitosamente
    pause
    exit /b 0
) else (
    echo.
    echo Algunos tests fallaron
    pause
    exit /b 1
)
