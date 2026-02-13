<?php

namespace App\Middleware;

use App\Helpers\JWT;
use App\Helpers\Response;

class AuthMiddleware
{
    /**
     * Validar que el usuario esté autenticado
     * 
     * @return array|false Payload del JWT si es válido, false si no
     */
    public static function authenticate()
    {
        $payload = JWT::validate();

        if (!$payload) {
            Response::unauthorized('Token inválido, expirado o no proporcionado');
            return false;
        }

        return $payload;
    }

    /**
     * Validar rol del usuario
     * 
     * @param array $payload Payload del JWT
     * @param string|array $requiredRoles Rol(es) requerido(s)
     * @return bool
     */
    public static function authorize($payload, $requiredRoles)
    {
        if (!$payload) {
            return false;
        }

        $userRole = $payload['rol'] ?? null;
        $rolesArray = is_array($requiredRoles) ? $requiredRoles : [$requiredRoles];

        if (!in_array($userRole, $rolesArray)) {
            Response::error('No tienes permiso para acceder a este recurso', 403);
            return false;
        }

        return true;
    }
}
