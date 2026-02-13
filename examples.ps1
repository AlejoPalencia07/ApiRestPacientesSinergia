# EJEMPLOS DE PRUEBAS CON PowerShell
# ====================================
# Este archivo contiene ejemplos de cómo hacer solicitudes HTTP a la API

$BASE_URL = "http://localhost/ApiRestPacientes/public"

Write-Host "================================" -ForegroundColor Cyan
Write-Host "API REST PACIENTES - EJEMPLOS" -ForegroundColor Cyan
Write-Host "================================" -ForegroundColor Cyan

# 1. OBTENER TODOS LOS PACIENTES
Write-Host "`n1. Obtener todos los pacientes" -ForegroundColor Green
Write-Host "GET $BASE_URL/pacientes" -ForegroundColor Yellow
Invoke-RestMethod -Uri "$BASE_URL/pacientes" -Method Get | ConvertTo-Json

# 2. OBTENER UN PACIENTE POR ID
Write-Host "`n`n2. Obtener paciente por ID (ID: 1)" -ForegroundColor Green
Write-Host "GET $BASE_URL/pacientes/1" -ForegroundColor Yellow
Invoke-RestMethod -Uri "$BASE_URL/pacientes/1" -Method Get | ConvertTo-Json

# 3. CREAR UN PACIENTE
Write-Host "`n`n3. Crear un nuevo paciente" -ForegroundColor Green
Write-Host "POST $BASE_URL/pacientes" -ForegroundColor Yellow
$pacienteData = @{
    nombre = "Luis"
    apellido = "González"
    email = "luis.gonzalez@example.com"
    telefono = "+34 111 222 333"
    fecha_nacimiento = "1995-01-10"
    sexo = "M"
    direccion = "Avenida Norte 321"
} | ConvertTo-Json

Invoke-RestMethod -Uri "$BASE_URL/pacientes" -Method Post -Body $pacienteData -ContentType "application/json" | ConvertTo-Json

# 4. ACTUALIZAR UN PACIENTE
Write-Host "`n`n4. Actualizar un paciente (ID: 1)" -ForegroundColor Green
Write-Host "PUT $BASE_URL/pacientes/1" -ForegroundColor Yellow
$updateData = @{
    nombre = "Juan Luis"
    telefono = "+34 999 888 777"
} | ConvertTo-Json

Invoke-RestMethod -Uri "$BASE_URL/pacientes/1" -Method Put -Body $updateData -ContentType "application/json" | ConvertTo-Json

# 5. BUSCAR PACIENTES
Write-Host "`n`n5. Buscar pacientes por nombre" -ForegroundColor Green
Write-Host "GET $BASE_URL/pacientes/search?q=Juan" -ForegroundColor Yellow
Invoke-RestMethod -Uri "$BASE_URL/pacientes/search?q=Juan" -Method Get | ConvertTo-Json

# 6. ELIMINAR UN PACIENTE
Write-Host "`n`n6. Eliminar un paciente (ID: 1)" -ForegroundColor Green
Write-Host "DELETE $BASE_URL/pacientes/1" -ForegroundColor Yellow
Invoke-RestMethod -Uri "$BASE_URL/pacientes/1" -Method Delete | ConvertTo-Json

Write-Host "`n`n================================" -ForegroundColor Cyan
Write-Host "FIN DE LOS EJEMPLOS" -ForegroundColor Cyan
Write-Host "================================" -ForegroundColor Cyan
