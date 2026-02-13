<?php

namespace App\Models;

use App\Config\Database;
use PDO;

class Usuario
{
    private $table = 'usuarios';
    private $db;
    private $conn;

    public function __construct()
    {
        $this->db = new Database();
        $this->conn = $this->db->connect();
    }

    /**
     * Obtener todos los usuarios
     * PDO previene inyecciones SQL automáticamente con prepared statements
     */
    public function getAll($limit = 10, $offset = 0)
    {
        $query = "SELECT id, nombre, email, rol, created_at, updated_at FROM " . $this->table . " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':limit', intval($limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', intval($offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtener usuario por email
     */
    public function getByEmail($email)
    {
        $query = "SELECT * FROM " . $this->table . " WHERE email = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$email]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Obtener usuario por ID
     * Usa prepared statements para prevenir inyecciones SQL
     */
    public function getById($id)
    {
        $query = "SELECT id, nombre, email, rol, created_at, updated_at FROM " . $this->table . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([intval($id)]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Crear nuevo usuario
     * Contraseña hasheada con bcrypt (criptográficamente seguro)
     */
    public function create($data)
    {
        $query = "INSERT INTO " . $this->table . " (nombre, email, password, rol, created_at, updated_at) 
                  VALUES (?, ?, ?, ?, NOW(), NOW())";

        $stmt = $this->conn->prepare($query);

        $password_hash = password_hash($data['password'], PASSWORD_BCRYPT);

        $values = [
            $data['nombre'],
            $data['email'],
            $password_hash,
            $data['rol'] ?? 'user'
        ];

        if ($stmt->execute($values)) {
            return [
                'id' => $this->conn->lastInsertId(),
                'message' => 'Usuario creado exitosamente'
            ];
        }

        return false;
    }

    /**
     * Actualizar usuario
     * Whitelist de campos permitidos para prevenir inyecciones
     */
    public function update($id, $data)
    {
        $fields = [];
        $values = [];

        // Whitelist de campos permitidos
        $allowedFields = ['nombre', 'email'];

        foreach ($data as $key => $value) {
            if (in_array($key, $allowedFields)) {
                $fields[] = $key . " = ?";
                $values[] = $value;
            }
        }

        if (empty($fields)) {
            return false;
        }

        $fields[] = "updated_at = NOW()";
        $values[] = intval($id);

        $query = "UPDATE " . $this->table . " SET " . implode(", ", $fields) . " WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);

        return $stmt->execute($values);
    }

    /**
     * Actualizar rol del usuario
     * Valida rol antes de actualizar
     */
    public function updateRole($id, $rol)
    {
        // Validar rol para evitar inyecciones
        $rolesValidos = ['admin', 'medico', 'user'];
        if (!in_array($rol, $rolesValidos)) {
            return false;
        }

        $query = "UPDATE " . $this->table . " SET rol = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $this->conn->prepare($query);

        return $stmt->execute([$rol, intval($id)]);
    }

    /**
     * Actualizar contraseña
     * Siempre hasheada con bcrypt
     */
    public function updatePassword($id, $newPassword)
    {
        $password_hash = password_hash($newPassword, PASSWORD_BCRYPT);
        
        $query = "UPDATE " . $this->table . " SET password = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $this->conn->prepare($query);

        return $stmt->execute([$password_hash, intval($id)]);
    }

    /**
     * Eliminar usuario
     */
    public function delete($id)
    {
        $query = "DELETE FROM " . $this->table . " WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);

        return $stmt->execute([intval($id)]);
    }

    /**
     * Verificar email único
     */
    public function emailExists($email, $excludeId = null)
    {
        $query = "SELECT COUNT(*) as count FROM " . $this->table . " WHERE email = ?";
        $params = [$email];

        if ($excludeId) {
            $query .= " AND id != ?";
            $params[] = intval($excludeId);
        }

        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result['count'] > 0;
    }

    /**
     * Verificar contraseña
     * Usa password_verify() que es time-safe (resiste timing attacks)
     */
    public function verifyPassword($plainPassword, $hashedPassword)
    {
        return password_verify($plainPassword, $hashedPassword);
    }

    /**
     * Obtener cantidad total de usuarios
     */
    public function count()
    {
        $query = "SELECT COUNT(*) as total FROM " . $this->table;
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result['total'];
    }

    /**
     * Contar usuarios por rol
     * Valida rol antes de consultar
     */
    public function countByRole($rol)
    {
        $rolesValidos = ['admin', 'medico', 'user'];
        if (!in_array($rol, $rolesValidos)) {
            return 0;
        }

        $query = "SELECT COUNT(*) as total FROM " . $this->table . " WHERE rol = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$rol]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result['total'];
    }

    /**
     * Buscar usuarios
     */
    public function search($parameter)
    {
        $parameter = '%' . $parameter . '%';
        $query = "SELECT id, nombre, email, rol, created_at FROM " . $this->table . " 
                  WHERE nombre LIKE ? OR email LIKE ? ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$parameter, $parameter]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
