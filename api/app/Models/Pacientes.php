<?php

namespace App\Models;

use App\Config\Database;
use PDO;

class Pacientes
{
    private $table = 'pacientes';
    private $db;
    private $conn;

    public function __construct()
    {
        $this->db = new Database();
        $this->conn = $this->db->connect();
    }

    // Obtener todos los pacientes
    public function getAll($limit = null, $offset = 0)
    {
        $query = "SELECT id, nombre, email, telefono, fecha_nacimiento, genero, direccion, created_at, updated_at FROM " . $this->table . " ORDER BY created_at DESC";
        
        if ($limit) {
            $query .= " LIMIT " . intval($limit) . " OFFSET " . intval($offset);
        }

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Obtener paciente por ID
    public function getById($id)
    {
        $query = "SELECT id, nombre, email, telefono, fecha_nacimiento, genero, direccion, created_at, updated_at FROM " . $this->table . " WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Crear nuevo paciente
    public function create($data)
    {
        $query = "INSERT INTO " . $this->table . " (nombre, email, telefono, fecha_nacimiento, genero, direccion, created_at, updated_at) 
                  VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())";
        
        $stmt = $this->conn->prepare($query);
        
        $values = [
            $data['nombre'],
            $data['email'],
            $data['telefono'],
            $data['fecha_nacimiento'],
            $data['genero'],
            $data['direccion'] ?? null
        ];

        if ($stmt->execute($values)) {
            return [
                'id' => $this->conn->lastInsertId(),
                'message' => 'Paciente creado exitosamente'
            ];
        }

        return false;
    }

    // Actualizar paciente
    public function update($id, $data)
    {
        $fields = [];
        $values = [];

        foreach ($data as $key => $value) {
            if (in_array($key, ['nombre', 'email', 'telefono', 'fecha_nacimiento', 'genero', 'direccion'])) {
                $fields[] = $key . " = ?";
                $values[] = $value;
            }
        }

        if (empty($fields)) {
            return false;
        }

        $fields[] = "updated_at = NOW()";
        $values[] = $id;

        $query = "UPDATE " . $this->table . " SET " . implode(", ", $fields) . " WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);

        return $stmt->execute($values);
    }

    // Eliminar paciente
    public function delete($id)
    {
        $query = "DELETE FROM " . $this->table . " WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);

        return $stmt->execute([$id]);
    }

    // Verificar si existe un paciente por email
    public function emailExists($email, $excludeId = null)
    {
        $query = "SELECT COUNT(*) as count FROM " . $this->table . " WHERE email = ?";
        $params = [$email];

        if ($excludeId) {
            $query .= " AND id != ?";
            $params[] = $excludeId;
        }

        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result['count'] > 0;
    }

    // Buscar pacientes por nombre o apellido
    public function search($parameter)
    {
        $parameter = '%' . $parameter . '%';
        $query = "SELECT id, nombre, apellido, email, telefono, fecha_nacimiento, sexo, direccion, created_at, updated_at FROM " . $this->table . " 
                  WHERE nombre LIKE ? OR apellido LIKE ? OR email LIKE ? ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$parameter, $parameter, $parameter]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Obtener total de pacientes
    public function count()
    {
        $query = "SELECT COUNT(*) as total FROM " . $this->table;
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result['total'];
    }
}
