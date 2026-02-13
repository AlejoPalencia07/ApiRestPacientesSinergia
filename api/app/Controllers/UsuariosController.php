<?php

namespace App\Controllers;

use App\Models\Usuario;
use App\Helpers\Response;
use App\Helpers\Validator;
use App\Helpers\JWT;

class UsuariosController
{
    private $userModel;
    private $validator;

    public function __construct()
    {
        $this->userModel = new Usuario();
        $this->validator = new Validator();
    }

    /**
     * GET /usuarios - Obtener todos los usuarios
     * Solo admin puede acceder
     */
    public function getAll()
    {
        try {
            // Validar autenticación
            $payload = JWT::validate();
            if (!$payload) {
                Response::unauthorized('Token inválido o expirado');
                return;
            }

            // Validar rol (solo admin)
            if ($payload['rol'] !== 'admin') {
                Response::error('No tienes permiso para acceder a este recurso', 403);
                return;
            }

            $limit = intval($_GET['limit'] ?? 10);
            $page = intval($_GET['page'] ?? 1);
            $offset = ($page - 1) * $limit;

            $usuarios = $this->userModel->getAll($limit, $offset);
            $total = $this->userModel->count();

            Response::success([
                'usuarios' => $usuarios,
                'pagination' => [
                    'total' => $total,
                    'page' => $page,
                    'limit' => $limit,
                    'pages' => ceil($total / $limit)
                ]
            ], 'Usuarios obtenidos exitosamente');
        } catch (\Exception $e) {
            Response::error('Error al obtener usuarios: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /usuarios/{id} - Obtener usuario por ID
     */
    public function getById($id)
    {
        try {
            // Validar autenticación
            $payload = JWT::validate();
            if (!$payload) {
                Response::unauthorized('Token inválido o expirado');
                return;
            }

            // Usuario solo puede acceder a su propio perfil, admin a todos
            if ($payload['rol'] !== 'admin' && $payload['id'] != $id) {
                Response::error('No tienes permiso para acceder a este recurso', 403);
                return;
            }

            if (!is_numeric($id)) {
                Response::error('ID inválido', 400);
                return;
            }

            $usuario = $this->userModel->getById(intval($id));

            if (!$usuario) {
                Response::notFound('Usuario no encontrado');
                return;
            }

            Response::success($usuario, 'Usuario obtenido exitosamente');
        } catch (\Exception $e) {
            Response::error('Error al obtener usuario: ' . $e->getMessage(), 500);
        }
    }

    /**
     * PUT /usuarios/{id} - Actualizar usuario
     */
    public function update($id)
    {
        try {
            // Validar autenticación
            $payload = JWT::validate();
            if (!$payload) {
                Response::unauthorized('Token inválido o expirado');
                return;
            }

            if (!is_numeric($id)) {
                Response::error('ID inválido', 400);
                return;
            }

            $id = intval($id);

            // Usuario solo puede actualizar su propio perfil, admin a todos
            if ($payload['rol'] !== 'admin' && $payload['id'] != $id) {
                Response::error('No tienes permiso para actualizar este usuario', 403);
                return;
            }

            // Verificar que el usuario existe
            $usuario = $this->userModel->getById($id);
            if (!$usuario) {
                Response::notFound('Usuario no encontrado');
                return;
            }

            $data = json_decode(file_get_contents('php://input'), true);

            if (!$data) {
                Response::error('Datos inválidos', 400);
                return;
            }

            // Validar datos (solo los que se envíen)
            $rules = [];
            
            if (isset($data['nombre'])) {
                $rules['nombre'] = 'required|string|max:100';
            }
            if (isset($data['email'])) {
                $rules['email'] = 'required|email';
            }
            if (isset($data['password'])) {
                $rules['password'] = 'required|min:6';
            }

            if (!empty($rules) && !$this->validator->validate($data, $rules)) {
                Response::validationError($this->validator->getErrors());
                return;
            }

            // Verificar email único (si se actualiza)
            if (isset($data['email']) && $this->userModel->emailExists($data['email'], $id)) {
                Response::validationError(['email' => ['El email ya está registrado']], 'Email duplicado');
                return;
            }

            // Actualizar usuario
            if ($this->userModel->update($id, $data)) {
                $usuarioActualizado = $this->userModel->getById($id);
                Response::success($usuarioActualizado, 'Usuario actualizado exitosamente');
            } else {
                Response::error('Error al actualizar usuario', 500);
            }
        } catch (\Exception $e) {
            Response::error('Error al actualizar usuario: ' . $e->getMessage(), 500);
        }
    }

    /**
     * DELETE /usuarios/{id} - Eliminar usuario
     * Solo admin puede eliminar otros usuarios
     */
    public function delete($id)
    {
        try {
            // Validar autenticación
            $payload = JWT::validate();
            if (!$payload) {
                Response::unauthorized('Token inválido o expirado');
                return;
            }

            // Solo admin puede eliminar
            if ($payload['rol'] !== 'admin') {
                Response::error('No tienes permiso para eliminar usuarios', 403);
                return;
            }

            if (!is_numeric($id)) {
                Response::error('ID inválido', 400);
                return;
            }

            $id = intval($id);

            // Verificar que el usuario existe
            $usuario = $this->userModel->getById($id);
            if (!$usuario) {
                Response::notFound('Usuario no encontrado');
                return;
            }

            // No permitir eliminar al único admin
            if ($usuario['rol'] === 'admin') {
                $adminCount = $this->userModel->countByRole('admin');
                if ($adminCount <= 1) {
                    Response::error('No se puede eliminar el único administrador', 400);
                    return;
                }
            }

            if ($this->userModel->delete($id)) {
                Response::success(null, 'Usuario eliminado exitosamente');
            } else {
                Response::error('Error al eliminar usuario', 500);
            }
        } catch (\Exception $e) {
            Response::error('Error al eliminar usuario: ' . $e->getMessage(), 500);
        }
    }

    /**
     * PUT /usuarios/{id}/rol - Cambiar rol de usuario (solo admin)
     */
    public function changeRole($id)
    {
        try {
            // Validar autenticación
            $payload = JWT::validate();
            if (!$payload) {
                Response::unauthorized('Token inválido o expirado');
                return;
            }

            // Solo admin puede cambiar roles
            if ($payload['rol'] !== 'admin') {
                Response::error('No tienes permiso para cambiar roles', 403);
                return;
            }

            if (!is_numeric($id)) {
                Response::error('ID inválido', 400);
                return;
            }

            $data = json_decode(file_get_contents('php://input'), true);

            if (!$data || !isset($data['rol'])) {
                Response::error('Rol requerido', 400);
                return;
            }

            $id = intval($id);

            // Validar rol
            $rolesValidos = ['admin', 'medico', 'user'];
            if (!in_array($data['rol'], $rolesValidos)) {
                Response::validationError(['rol' => ['Rol inválido. Valores: admin, medico, user']]);
                return;
            }

            // Verificar que el usuario existe
            $usuario = $this->userModel->getById($id);
            if (!$usuario) {
                Response::notFound('Usuario no encontrado');
                return;
            }

            // Actualizar rol
            if ($this->userModel->updateRole($id, $data['rol'])) {
                $usuarioActualizado = $this->userModel->getById($id);
                Response::success($usuarioActualizado, 'Rol actualizado exitosamente');
            } else {
                Response::error('Error al actualizar rol', 500);
            }
        } catch (\Exception $e) {
            Response::error('Error: ' . $e->getMessage(), 500);
        }
    }

    /**
     * POST /usuarios/{id}/password - Cambiar contraseña
     */
    public function changePassword($id)
    {
        try {
            // Validar autenticación
            $payload = JWT::validate();
            if (!$payload) {
                Response::unauthorized('Token inválido o expirado');
                return;
            }

            if (!is_numeric($id)) {
                Response::error('ID inválido', 400);
                return;
            }

            $id = intval($id);

            // Usuario solo puede cambiar su propia contraseña
            if ($payload['rol'] !== 'admin' && $payload['id'] != $id) {
                Response::error('No tienes permiso para cambiar esta contraseña', 403);
                return;
            }

            $data = json_decode(file_get_contents('php://input'), true);

            if (!$data) {
                Response::error('Datos inválidos', 400);
                return;
            }

            // Validar datos
            $rules = [
                'password_actual' => 'required',
                'password_nueva' => 'required|min:6',
            ];

            if (!$this->validator->validate($data, $rules)) {
                Response::validationError($this->validator->getErrors());
                return;
            }

            // Obtener usuario
            $usuario = $this->userModel->getById($id);
            if (!$usuario) {
                Response::notFound('Usuario no encontrado');
                return;
            }

            // Verificar contraseña actual (si no es admin)
            if ($payload['rol'] !== 'admin') {
                if (!$this->userModel->verifyPassword($data['password_actual'], $usuario['password'])) {
                    Response::error('Contraseña actual incorrecta', 401);
                    return;
                }
            }

            // Actualizar contraseña
            if ($this->userModel->updatePassword($id, $data['password_nueva'])) {
                Response::success(null, 'Contraseña actualizada exitosamente');
            } else {
                Response::error('Error al actualizar contraseña', 500);
            }
        } catch (\Exception $e) {
            Response::error('Error: ' . $e->getMessage(), 500);
        }
    }
}
