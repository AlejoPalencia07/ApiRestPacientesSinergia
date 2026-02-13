<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Helpers\JWT;
use App\Config\AppSettings;

class JWTTest extends TestCase
{
    /**
     * Test generar token JWT válido
     */
    public function testGenerateToken()
    {
        $payload = [
            'id' => 1,
            'email' => 'test@example.com',
            'nombre' => 'John Doe'
        ];

        $token = JWT::encode($payload);

        $this->assertIsString($token);
        $this->assertStringContainsString('.', $token);
        $this->assertEquals(3, substr_count($token, '.') + 1); // 3 partes separadas por 2 puntos
    }

    /**
     * Test decodificar token válido
     */
    public function testDecodeValidToken()
    {
        $payload = [
            'id' => 1,
            'email' => 'test@example.com',
            'nombre' => 'John Doe'
        ];

        $token = JWT::encode($payload);
        $decoded = JWT::decode($token);

        $this->assertIsArray($decoded);
        $this->assertEquals('test@example.com', $decoded['email']);
        $this->assertEquals('John Doe', $decoded['nombre']);
    }

    /**
     * Test no decodificar token con firma inválida
     */
    public function testInvalidSignature()
    {
        $payload = [
            'id' => 1,
            'email' => 'test@example.com'
        ];

        $token = JWT::encode($payload);
        
        // Modificar la firma
        $parts = explode('.', $token);
        $parts[2] = 'invalidsignature';
        $invalidToken = implode('.', $parts);

        $decoded = JWT::decode($invalidToken);

        $this->assertFalse($decoded);
    }

    /**
     * Test token expirado
     */
    public function testExpiredToken()
    {
        $payload = [
            'id' => 1,
            'email' => 'test@example.com'
        ];

        $token = JWT::encode($payload, -3600); // Expirar hace 1 hora

        $decoded = JWT::decode($token);

        $this->assertFalse($decoded);
    }

    /**
     * Test token con datos personalizados
     */
    public function testCustomPayload()
    {
        $payload = [
            'id' => 1,
            'email' => 'admin@example.com',
            'nombre' => 'Admin User',
            'rol' => 'admin'
        ];

        $token = JWT::encode($payload);
        $decoded = JWT::decode($token);

        $this->assertEquals('admin', $decoded['rol']);
    }

    /**
     * Test token contiene claims requeridos
     */
    public function testTokenHasRequiredClaims()
    {
        $payload = ['id' => 1, 'email' => 'test@example.com'];
        
        $token = JWT::encode($payload);
        $decoded = JWT::decode($token);

        $this->assertArrayHasKey('iat', $decoded); // Issued at
        $this->assertArrayHasKey('exp', $decoded); // Expiration
        $this->assertArrayHasKey('id', $decoded);
        $this->assertArrayHasKey('email', $decoded);
    }
}
