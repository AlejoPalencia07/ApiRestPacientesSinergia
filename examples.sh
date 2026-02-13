#!/bin/bash

# EJEMPLOS DE PRUEBAS CON cURL
# =============================
# Este archivo contiene ejemplos de cómo hacer solicitudes HTTP a la API

BASE_URL="http://localhost/ApiRestPacientes/public"

echo "================================"
echo "API REST PACIENTES - EJEMPLOS"
echo "================================"

# 1. OBTENER TODOS LOS PACIENTES
echo ""
echo "1. Obtener todos los pacientes"
echo "GET $BASE_URL/pacientes"
curl -X GET "$BASE_URL/pacientes" \
  -H "Content-Type: application/json"

# 2. OBTENER UN PACIENTE POR ID
echo ""
echo ""
echo "2. Obtener paciente por ID (ID: 1)"
echo "GET $BASE_URL/pacientes/1"
curl -X GET "$BASE_URL/pacientes/1" \
  -H "Content-Type: application/json"

# 3. CREAR UN PACIENTE
echo ""
echo ""
echo "3. Crear un nuevo paciente"
echo "POST $BASE_URL/pacientes"
curl -X POST "$BASE_URL/pacientes" \
  -H "Content-Type: application/json" \
  -d '{
    "nombre": "Luis",
    "apellido": "González",
    "email": "luis.gonzalez@example.com",
    "telefono": "+34 111 222 333",
    "fecha_nacimiento": "1995-01-10",
    "sexo": "M",
    "direccion": "Avenida Norte 321"
  }'

# 4. ACTUALIZAR UN PACIENTE
echo ""
echo ""
echo "4. Actualizar un paciente (ID: 1)"
echo "PUT $BASE_URL/pacientes/1"
curl -X PUT "$BASE_URL/pacientes/1" \
  -H "Content-Type: application/json" \
  -d '{
    "nombre": "Juan Luis",
    "telefono": "+34 999 888 777"
  }'

# 5. BUSCAR PACIENTES
echo ""
echo ""
echo "5. Buscar pacientes por nombre"
echo "GET $BASE_URL/pacientes/search?q=Juan"
curl -X GET "$BASE_URL/pacientes/search?q=Juan" \
  -H "Content-Type: application/json"

# 6. ELIMINAR UN PACIENTE
echo ""
echo ""
echo "6. Eliminar un paciente (ID: 1)"
echo "DELETE $BASE_URL/pacientes/1"
curl -X DELETE "$BASE_URL/pacientes/1" \
  -H "Content-Type: application/json"

echo ""
echo ""
echo "================================"
echo "FIN DE LOS EJEMPLOS"
echo "================================"
