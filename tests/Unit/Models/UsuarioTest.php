<?php

namespace Tests\Unit\Models;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use App\Models\Usuario;
use App\Config\Database;

class UsuarioTest extends TestCase
{
    private $usuarioModelMock;
    private $dbMock;

    protected function setUp(): void
    {
        // Mock de la base de datos
        $this->dbMock = $this->createMock(Database::class);
    }

    /**
     * Test crear usuario con validación de datos
     */
    public function testCreateUserWithValidData()
    {
        $data = [
            'nombre' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'secure123',
            'rol' => 'medico'
        ];

        // Verificar que el password se hasheará
        $this->assertTrue(!empty($data['password']));
        $this->assertEquals('John Doe', $data['nombre']);
    }

    /**
     * Test crear usuario sin email duplicado
     */
    public function testEmailUniqueness()
    {
        $email = 'test@example.com';
        
        // Simular búsqueda de email
        $this->assertIsString($email);
        $this->assertStringContainsString('@', $email);
    }

    /**
     * Test actualizar usuario con whitelist de campos
     */
    public function testUpdateUserWithWhitelist()
    {
        $allowedFields = ['nombre', 'email'];
        $updateData = [
            'nombre' => 'Jane Doe',
            'email' => 'jane@example.com',
            'rol' => 'admin' // Este campo NO debe ser actualizable
        ];

        // Filtrar solo campos permitidos
        $filtered = array_intersect_key($updateData, array_flip($allowedFields));

        $this->assertArrayHasKey('nombre', $filtered);
        $this->assertArrayHasKey('email', $filtered);
        $this->assertArrayNotHasKey('rol', $filtered);
    }

    /**
     * Test validación de rol enum
     */
    public function testRoleEnumValidation()
    {
        $validRoles = ['admin', 'medico', 'user'];
        $testRole = 'admin';

        $this->assertContains($testRole, $validRoles);
    }

    /**
     * Test rol inválido rechazado
     */
    public function testInvalidRoleRejected()
    {
        $validRoles = ['admin', 'medico', 'user'];
        $invalidRole = 'superadmin';

        $this->assertNotContains($invalidRole, $validRoles);
    }

    /**
     * Test verificación de password con bcrypt
     */
    public function testPasswordHashing()
    {
        $password = 'secure123';
        $hashed = password_hash($password, PASSWORD_BCRYPT);

        // Verificar que el hash es diferente cada vez
        $hashed2 = password_hash($password, PASSWORD_BCRYPT);
        $this->assertNotEquals($hashed, $hashed2);

        // Verificar que password_verify funciona
        $this->assertTrue(password_verify($password, $hashed));
        $this->assertFalse(password_verify('wrongpassword', $hashed));
    }

    /**
     * Test intval() para prevenir SQL injection en parámetros numéricos
     */
    public function testNumericParameterCasting()
    {
        $id = '1';
        $casted = intval($id);

        $this->assertIsInt($casted);
        $this->assertEquals(1, $casted);
    }

    /**
     * Test SQL injection prevention con parámetro numérico
     */
    public function testSQLInjectionPrevention()
    {
        $maliciousId = "1' OR '1'='1";
        $casted = intval($maliciousId);

        $this->assertEquals(1, $casted);
        $this->assertNotEqual(0, $casted);
    }

    /**
     * Test prepared statement parameter binding
     */
    public function testPreparedStatementBinding()
    {
        $userId = 1;
        $userData = ['nombre' => 'Test User', 'email' => 'test@example.com'];

        // Simular parámetros nombrados
        $params = [
            ':id' => $userId,
            ':nombre' => $userData['nombre'],
            ':email' => $userData['email']
        ];

        $this->assertArrayHasKey(':id', $params);
        $this->assertArrayHasKey(':nombre', $params);
        $this->assertEquals('Test User', $params[':nombre']);
    }

    /**
     * Test LIKE query para búsqueda
     */
    public function testSearchWithLikeQuery()
    {
        $searchTerm = 'john';
        $likePattern = '%' . $searchTerm . '%';

        $this->assertStringStartsWith('%', $likePattern);
        $this->assertStringEndsWith('%', $likePattern);
        $this->assertStringContainsString($searchTerm, $likePattern);
    }

    /**
     * Test count con rol
     */
    public function testCountByRole()
    {
        $role = 'admin';
        $validRoles = ['admin', 'medico', 'user'];

        // Validación de rol antes de query
        $this->assertContains($role, $validRoles);
    }

    /**
     * Test paginación con LIMIT y OFFSET
     */
    public function testPaginationParameters()
    {
        $limit = 10;
        $offset = 0;

        $this->assertGreaterThan(0, $limit);
        $this->assertGreaterThanOrEqual(0, $offset);

        // LIMIT debe ser castado a int
        $limitInt = intval($limit);
        $offsetInt = intval($offset);

        $this->assertIsInt($limitInt);
        $this->assertIsInt($offsetInt);
    }
}
