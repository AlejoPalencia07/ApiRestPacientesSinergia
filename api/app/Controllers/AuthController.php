<?php

namespace App\Controllers;

use App\Models\Usuario;
use App\Helpers\Response;
use App\Helpers\Validator;
use App\Helpers\JWT;

class AuthController
{
    private $userModel;
    private $validator;

    public function __construct()
    {
        $this->userModel = new Usuario();
        $this->validator = new Validator();
    }

    /**
     * POST /auth/register - Registrar nuevo usuario
     */
    public function register()
    {
        try {
            $data = json_decode(file_get_contents('php://input'), true);

            if (!$data) {
                Response::error('Datos inválidos', 400);
                return;
            }

            // Validar datos
            $rules = [
                'nombre' => 'required|string|max:100',
                'email' => 'required|email',
                'password' => 'required|min:6',
            ];

            if (!$this->validator->validate($data, $rules)) {
                Response::validationError($this->validator->getErrors());
                return;
            }

            // Verificar que el email sea único
            if ($this->userModel->emailExists($data['email'])) {
                Response::validationError(['email' => ['El email ya está registrado']], 'Email duplicado');
                return;
            }

            // Crear usuario
            $result = $this->userModel->create($data);

            if ($result) {
                Response::success($result, 'Usuario registrado exitosamente', 201);
            } else {
                Response::error('Error al registrar usuario', 500);
            }
        } catch (\Exception $e) {
            Response::error('Error: ' . $e->getMessage(), 500);
        }
    }

    /**
     * POST /auth/login - Obtener token JWT
     */
    public function login()
    {
        try {
            $data = json_decode(file_get_contents('php://input'), true);

            if (!$data) {
                Response::error('Datos inválidos', 400);
                return;
            }

            // Validar datos
            $rules = [
                'email' => 'required|email',
                'password' => 'required',
            ];

            if (!$this->validator->validate($data, $rules)) {
                Response::validationError($this->validator->getErrors());
                return;
            }

            // Buscar usuario
            $usuario = $this->userModel->getByEmail($data['email']);

            if (!$usuario) {
                Response::error('Email o contraseña incorrecta', 401);
                return;
            }

            // Verificar contraseña
            if (!$this->userModel->verifyPassword($data['password'], $usuario['password'])) {
                Response::error('Email o contraseña incorrecta', 401);
                return;
            }

            // Generar token JWT
            $token = JWT::encode([
                'id' => $usuario['id'],
                'email' => $usuario['email'],
                'nombre' => $usuario['nombre'],
                'rol' => $usuario['rol']
            ]);

            Response::success([
                'token' => $token,
                'usuario' => [
                    'id' => $usuario['id'],
                    'nombre' => $usuario['nombre'],
                    'email' => $usuario['email'],
                    'rol' => $usuario['rol']
                ]
            ], 'Login exitoso');
        } catch (\Exception $e) {
            Response::error('Error: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /auth/me - Obtener datos del usuario autenticado
     */
    public function me()
    {
        try {
            // Validar token
            $payload = JWT::validate();

            if (!$payload) {
                Response::unauthorized('Token inválido o expirado');
                return;
            }

            // Obtener usuario
            $usuario = $this->userModel->getById($payload['id']);

            if (!$usuario) {
                Response::notFound('Usuario no encontrado');
                return;
            }

            Response::success($usuario, 'Usuario obtenido');
        } catch (\Exception $e) {
            Response::error('Error: ' . $e->getMessage(), 500);
        }
    }

    /**
     * POST /auth/refresh - Renovat token JWT
     */
    public function refresh()
    {
        try {
            // Validar token actual
            $payload = JWT::validate();

            if (!$payload) {
                Response::unauthorized('Token inválido o expirado');
                return;
            }

            // Generar nuevo token
            $token = JWT::encode([
                'id' => $payload['id'],
                'email' => $payload['email'],
                'nombre' => $payload['nombre'],
                'rol' => $payload['rol']
            ]);

            Response::success(['token' => $token], 'Token renovado');
        } catch (\Exception $e) {
            Response::error('Error: ' . $e->getMessage(), 500);
        }
    }
}
