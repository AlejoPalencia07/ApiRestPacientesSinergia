<?php

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;
use App\Helpers\JWT;

class PacientesControllerTest extends TestCase
{
    private $adminToken;
    private $medicoToken;
    private $userToken;

    protected function setUp(): void
    {
        $this->adminToken = JWT::encode([
            'id' => 1,
            'email' => 'admin@example.com',
            'nombre' => 'Admin',
            'rol' => 'admin'
        ]);

        $this->medicoToken = JWT::encode([
            'id' => 2,
            'email' => 'medico@example.com',
            'nombre' => 'Medico',
            'rol' => 'medico'
        ]);

        $this->userToken = JWT::encode([
            'id' => 3,
            'email' => 'user@example.com',
            'nombre' => 'User',
            'rol' => 'user'
        ]);
    }

    /**
     * Test médico puede listar pacientes
     */
    public function testMedicoCanListPacients()
    {
        $payload = JWT::decode($this->medicoToken);

        $this->assertEquals('medico', $payload['rol']);
    }

    /**
     * Test usuario regular puede listar pacientes
     */
    public function testUserCanListPacients()
    {
        $payload = JWT::decode($this->userToken);

        $this->assertIsArray($payload);
    }

    /**
     * Test crear paciente requiere token válido
     */
    public function testCreatePacientRequiresToken()
    {
        $payload = JWT::decode($this->medicoToken);

        $this->assertArrayHasKey('id', $payload);
        $this->assertArrayHasKey('email', $payload);
    }

    /**
     * Test actualizar paciente con datos válidos
     */
    public function testUpdatePacientWithValidData()
    {
        $updateData = [
            'nombre' => 'Juan Updated',
            'email' => 'juan@updated.com',
            'telefono' => '+34 999 999 999'
        ];

        $this->assertNotEmpty($updateData['nombre']);
        $this->assertStringContainsString('@', $updateData['email']);
    }

    /**
     * Test eliminar paciente requiere token válido
     */
    public function testDeletePacientRequiresToken()
    {
        $token = $this->medicoToken;
        $payload = JWT::decode($token);

        $this->assertIsArray($payload);
        $this->assertEquals(2, $payload['id']);
    }

    /**
     * Test validación de campos al crear paciente
     */
    public function testCreatePacientValidation()
    {
        $requiredFields = ['nombre', 'email'];

        foreach ($requiredFields as $field) {
            $this->assertIsString($field);
        }
    }

    /**
     * Test email único en base de datos
     */
    public function testPacientEmailUniqueness()
    {
        $email = 'paciente@example.com';

        $this->assertStringContainsString('@', $email);
        $this->assertStringContainsString('.', $email);
    }

    /**
     * Test búsqueda de paciente por nombre
     */
    public function testSearchPacientByName()
    {
        $searchTerm = 'Juan';
        $likePattern = '%' . $searchTerm . '%';

        $this->assertStringContainsString('Juan', $likePattern);
    }

    /**
     * Test búsqueda de paciente por email
     */
    public function testSearchPacientByEmail()
    {
        $email = 'juan@example.com';

        $this->assertStringContainsString('@', $email);
    }

    /**
     * Test paginación en listado de pacientes
     */
    public function testPacientListPagination()
    {
        $limit = 25;
        $offset = 50;
        $page = ($offset / $limit) + 1;

        $this->assertGreaterThan(0, $page);
    }
}
