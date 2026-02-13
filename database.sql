-- SQL para crear la base de datos y tablas

CREATE DATABASE IF NOT EXISTS sinergia;
USE sinergia;

-- Tabla de usuarios (para autenticación JWT)
CREATE TABLE IF NOT EXISTS usuarios (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rol ENUM('admin', 'medico', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de pacientes
CREATE TABLE IF NOT EXISTS pacientes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    telefono VARCHAR(20) NOT NULL,
    fecha_nacimiento DATE NOT NULL,
    sexo ENUM('M', 'F', 'Otro') NOT NULL,
    direccion VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_nombre (nombre),
    INDEX idx_apellido (apellido)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertar usuario de prueba (email: test@test.com, contraseña: password123)
INSERT INTO usuarios (nombre, email, password, rol) VALUES
('Admin', 'test@test.com', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWdeS86E36P4/eWK', 'admin');

-- Insertar pacientes de ejemplo
INSERT INTO pacientes (nombre, apellido, email, telefono, fecha_nacimiento, sexo, direccion) VALUES
('Juan', 'Pérez', 'juan.perez@example.com', '+34 123 456 789', '1990-05-15', 'M', 'Calle Principal 123'),
('María', 'García', 'maria.garcia@example.com', '+34 987 654 321', '1985-03-22', 'F', 'Avenida Central 456'),
('Carlos', 'López', 'carlos.lopez@example.com', '+34 456 789 012', '1992-11-08', 'M', 'Carrera 789');
