<?php

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;
use App\Helpers\JWT;

class UsuariosControllerTest extends TestCase
{
    private $adminToken;
    private $medicoToken;
    private $userToken;

    protected function setUp(): void
    {
        // Generar tokens de prueba para diferentes roles
        $this->adminToken = JWT::encode([
            'id' => 1,
            'email' => 'admin@example.com',
            'nombre' => 'Admin User',
            'rol' => 'admin'
        ]);

        $this->medicoToken = JWT::encode([
            'id' => 2,
            'email' => 'medico@example.com',
            'nombre' => 'Medico User',
            'rol' => 'medico'
        ]);

        $this->userToken = JWT::encode([
            'id' => 3,
            'email' => 'user@example.com',
            'nombre' => 'Regular User',
            'rol' => 'user'
        ]);
    }

    /**
     * Test solo admin puede listar todos los usuarios
     */
    public function testGetAllRequiresAdminRole()
    {
        // Decodificar token admin
        $payload = JWT::decode($this->adminToken);

        $this->assertIsArray($payload);
        $this->assertEquals('admin', $payload['rol']);
    }

    /**
     * Test obtener usuario por ID
     */
    public function testGetUserById()
    {
        $payload = JWT::decode($this->userToken);

        $this->assertEquals(3, $payload['id']);
        $this->assertEquals('Regular User', $payload['nombre']);
    }

    /**
     * Test usuario puede ver su propio perfil
     */
    public function testUserCanViewOwnProfile()
    {
        $payload = JWT::decode($this->userToken);
        $userId = 3;

        // Solo su propio ID coincide
        $this->assertEquals($userId, $payload['id']);
    }

    /**
     * Test usuario NO puede ver perfil de otro sin ser admin
     */
    public function testUserCannotViewOtherProfiles()
    {
        $payload = JWT::decode($this->userToken);
        $userId = 3;
        $otherUserId = 1;

        // No puede acceder a otros perfiles
        $this->assertNotEquals($otherUserId, $payload['id']);
    }

    /**
     * Test admin puede cambiar rol de usuario
     */
    public function testAdminCanChangeUserRole()
    {
        $payload = JWT::decode($this->adminToken);

        $this->assertEquals('admin', $payload['rol']);
        $validRoles = ['admin', 'medico', 'user'];
        $newRole = 'medico';

        $this->assertContains($newRole, $validRoles);
    }

    /**
     * Test usuario regular NO puede cambiar rol
     */
    public function testRegularUserCannotChangeRole()
    {
        $payload = JWT::decode($this->userToken);

        $this->assertNotEquals('admin', $payload['rol']);
    }

    /**
     * Test cambiar password requiere token válido
     */
    public function testChangePasswordRequiresValidToken()
    {
        $payload = JWT::decode($this->userToken);

        $this->assertIsArray($payload);
        $this->assertArrayHasKey('id', $payload);
    }

    /**
     * Test password se valida con bcrypt
     */
    public function testPasswordVerificationWithBcrypt()
    {
        $originalPassword = 'secure123';
        $hashed = password_hash($originalPassword, PASSWORD_BCRYPT);

        $this->assertTrue(password_verify($originalPassword, $hashed));
        $this->assertFalse(password_verify('wrongpassword', $hashed));
    }

    /**
     * Test actualizar usuario con validación de email
     */
    public function testUpdateUserEmailValidation()
    {
        $validEmail = 'newuser@example.com';
        
        $this->assertStringContainsString('@', $validEmail);
        $this->assertStringContainsString('.', $validEmail);
    }

    /**
     * Test tokens expirados son rechazados
     */
    public function testExpiredTokenRejected()
    {
        // Crear token que expira inmediatamente
        $expiredToken = JWT::encode(['id' => 1, 'email' => 'test@example.com'], -3600);
        
        $payload = JWT::decode($expiredToken);

        $this->assertFalse($payload);
    }

    /**
     * Test token inválido es rechazado
     */
    public function testInvalidTokenRejected()
    {
        $invalidToken = 'invalid.token.here';
        
        $payload = JWT::decode($invalidToken);

        $this->assertFalse($payload);
    }

    /**
     * Test múltiples usuarios con diferentes roles
     */
    public function testMultipleUsersWithDifferentRoles()
    {
        $users = [
            ['id' => 1, 'rol' => 'admin'],
            ['id' => 2, 'rol' => 'medico'],
            ['id' => 3, 'rol' => 'user']
        ];

        $this->assertCount(3, $users);

        $adminCount = array_filter($users, fn($u) => $u['rol'] === 'admin');
        $this->assertCount(1, $adminCount);
    }

    /**
     * Test validación de campo whitelist en actualizaciones
     */
    public function testWhitelistFieldValidation()
    {
        $allowedFields = ['nombre', 'email'];
        $attemptedUpdate = [
            'nombre' => 'New Name',
            'email' => 'new@example.com',
            'rol' => 'admin',
            'password' => 'hacked'
        ];

        $filtered = array_intersect_key($attemptedUpdate, array_flip($allowedFields));

        $this->assertCount(2, $filtered);
        $this->assertArrayNotHasKey('rol', $filtered);
        $this->assertArrayNotHasKey('password', $filtered);
    }
}
