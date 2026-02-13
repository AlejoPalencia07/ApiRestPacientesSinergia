<?php

namespace App\Helpers;

use App\Config\AppSettings;

class JWT
{
    /**
     * Generar un token JWT
     * 
     * @param array $payload Datos a incluir en el token
     * @param int $expiresIn Segundos hasta que expire (default: 3600 = 1 hora)
     * @return string Token JWT
     */
    public static function encode($payload, $expiresIn = null)
    {
        $expiresIn = $expiresIn ?? AppSettings::JWT_EXPIRE;

        // Header
        $header = [
            'alg' => AppSettings::JWT_ALGORITHM,
            'typ' => 'JWT'
        ];

        // Payload con fecha de expiración
        $payload['iat'] = time();
        $payload['exp'] = time() + $expiresIn;

        // Codificar header y payload en base64
        $headerEncoded = self::base64url_encode(json_encode($header));
        $payloadEncoded = self::base64url_encode(json_encode($payload));

        // Crear firma
        $signature = self::base64url_encode(
            hash_hmac(
                'sha256',
                $headerEncoded . '.' . $payloadEncoded,
                AppSettings::JWT_SECRET,
                true
            )
        );

        return $headerEncoded . '.' . $payloadEncoded . '.' . $signature;
    }

    /**
     * Validar y decodificar un token JWT
     * 
     * @param string $token Token JWT a validar
     * @return array|false Payload si es válido, false si no
     */
    public static function decode($token)
    {
        try {
            // Separar en partes
            $parts = explode('.', $token);

            if (count($parts) !== 3) {
                return false;
            }

            [$headerEncoded, $payloadEncoded, $signatureEncoded] = $parts;

            // Decodificar header y payload
            $header = json_decode(self::base64url_decode($headerEncoded), true);
            $payload = json_decode(self::base64url_decode($payloadEncoded), true);

            if (!$header || !$payload) {
                return false;
            }

            // Verificar algoritmo
            if ($header['alg'] !== AppSettings::JWT_ALGORITHM) {
                return false;
            }

            // Verificar firma
            $expectedSignature = self::base64url_encode(
                hash_hmac(
                    'sha256',
                    $headerEncoded . '.' . $payloadEncoded,
                    AppSettings::JWT_SECRET,
                    true
                )
            );

            if ($signatureEncoded !== $expectedSignature) {
                return false;
            }

            // Verificar expiración
            if (isset($payload['exp']) && time() > $payload['exp']) {
                return false;
            }

            return $payload;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Extraer token del header Authorization
     * 
     * @return string|null Token o null si no existe
     */
    public static function getTokenFromHeader()
    {
        $headers = getallheaders();

        if (isset($headers['Authorization'])) {
            $authHeader = $headers['Authorization'];
            
            if (preg_match('/^Bearer\s+(.*)$/', $authHeader, $matches)) {
                return $matches[1];
            }
        }

        return null;
    }

    /**
     * Codificar en base64 seguro para URL
     */
    private static function base64url_encode($data)
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Decodificar base64 seguro para URL
     */
    private static function base64url_decode($data)
    {
        return base64_decode(strtr($data, '-_', '+/') . str_repeat('=', 4 - strlen($data) % 4), true);
    }

    /**
     * Validar un token y retornar el payload
     * 
     * @return array|false
     */
    public static function validate()
    {
        $token = self::getTokenFromHeader();

        if (!$token) {
            return false;
        }

        return self::decode($token);
    }
}
