<?php

namespace App\Config;

class AppSettings
{
    const APP_NAME = 'API Rest Pacientes';
    const APP_VERSION = '1.0.0';
    const BASE_URL = 'http://localhost/ApiRestPacientes';
    
    // Configuración de BD
    const DB_HOST = 'localhost';
    const DB_NAME = 'sinergia';
    const DB_USER = 'root';
    const DB_PASS = '';
    
    // Configuración de JWT
    const JWT_SECRET = '';//la_secret_key_aqui_cambiar_en_produccion
    const JWT_ALGORITHM = 'HS256';
    const JWT_EXPIRE = 3600; // 1 hora
    
    // Configuración de CORS
    const ALLOWED_ORIGINS = [
        'http://localhost:3000',
        'http://localhost:8080',
        'http://localhost:5173'
    ];
}
