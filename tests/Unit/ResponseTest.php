<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Helpers\Response;

class ResponseTest extends TestCase
{
    /**
     * Test respuesta exitosa
     */
    public function testSuccessResponse()
    {
        ob_start();
        Response::success(['id' => 1, 'name' => 'John'], 'Usuario creado');
        $output = ob_get_clean();

        $response = json_decode($output, true);

        $this->assertTrue($response['success']);
        $this->assertEquals(200, $response['statusCode']);
        $this->assertArrayHasKey('data', $response);
    }

    /**
     * Test respuesta de error
     */
    public function testErrorResponse()
    {
        ob_start();
        Response::error('Recurso no encontrado', 404);
        $output = ob_get_clean();

        $response = json_decode($output, true);

        $this->assertFalse($response['success']);
        $this->assertEquals(404, $response['statusCode']);
    }

    /**
     * Test respuesta de validación
     */
    public function testValidationErrorResponse()
    {
        ob_start();
        Response::validationError(['email' => ['Email inválido']]);
        $output = ob_get_clean();

        $response = json_decode($output, true);

        $this->assertFalse($response['success']);
        $this->assertEquals(422, $response['statusCode']);
        $this->assertArrayHasKey('errors', $response);
    }
}
