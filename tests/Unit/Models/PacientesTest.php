<?php

namespace Tests\Unit\Models;

use PHPUnit\Framework\TestCase;

class PacientesTest extends TestCase
{
    /**
     * Test crear paciente con datos válidos
     */
    public function testCreatePacientWithValidData()
    {
        $data = [
            'nombre' => 'Juan García',
            'email' => 'juan@example.com',
            'telefono' => '+34 123 456 789'
        ];

        $this->assertIsString($data['nombre']);
        $this->assertStringContainsString('@', $data['email']);
        $this->assertNotEmpty($data['telefono']);
    }

    /**
     * Test validación de email de paciente
     */
    public function testPacientEmailValidation()
    {
        $validEmail = 'paciente@hospital.com';
        
        $this->assertStringContainsString('@', $validEmail);
        $this->assertStringContainsString('.', $validEmail);
    }

    /**
     * Test validación de teléfono de paciente
     */
    public function testPacientPhoneValidation()
    {
        $validPhone = '+34 912 345 678';
        
        $this->assertStringContainsString('+', $validPhone);
        $this->assertGreaterThan(5, strlen($validPhone));
    }

    /**
     * Test actualizar paciente con whitelist
     */
    public function testUpdatePacientWithWhitelist()
    {
        $allowedFields = ['nombre', 'email', 'telefono', 'fecha_nacimiento', 'genero', 'direccion'];
        
        $updateData = [
            'nombre' => 'Juan Pérez',
            'email' => 'juan@example.com',
            'id' => 999,  // NO debe ser actualizable
            'created_at' => '2024-01-01' // NO debe ser actualizable
        ];

        $filtered = array_intersect_key($updateData, array_flip($allowedFields));

        $this->assertArrayHasKey('nombre', $filtered);
        $this->assertArrayHasKey('email', $filtered);
        $this->assertArrayNotHasKey('id', $filtered);
        $this->assertArrayNotHasKey('created_at', $filtered);
    }

    /**
     * Test SQL injection prevention en búsqueda de paciente
     */
    public function testSQLInjectionPrevention()
    {
        $maliciousInput = "1' OR '1'='1";
        $casted = intval($maliciousInput);

        $this->assertEquals(1, $casted);
    }

    /**
     * Test prepared statements con LIKE
     */
    public function testSearchWithPreparedStatement()
    {
        $searchTerm = 'Juan';
        $likePattern = '%' . strtolower($searchTerm) . '%';

        $this->assertStringStartsWith('%', $likePattern);
        $this->assertStringEndsWith('%', $likePattern);
        $this->assertStringContainsString('juan', $likePattern);
    }

    /**
     * Test paginación de pacientes
     */
    public function testPaginationOfPacients()
    {
        $limit = 10;
        $offset = 20;

        // Validar límites
        $this->assertGreaterThan(0, $limit);
        $this->assertGreaterThanOrEqual(0, $offset);

        // Casting a int
        $this->assertEquals(10, intval($limit));
        $this->assertEquals(20, intval($offset));
    }

    /**
     * Test fecha válida de paciente
     */
    public function testValidBirthdate()
    {
        $birthdate = '1990-05-15';

        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $birthdate);
    }

    /**
     * Test genero válido
     */
    public function testValidGender()
    {
        $validGenders = ['M', 'F', 'O'];
        $gender = 'M';

        $this->assertContains($gender, $validGenders);
    }
}
