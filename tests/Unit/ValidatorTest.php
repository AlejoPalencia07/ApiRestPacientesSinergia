<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Helpers\Validator;

class ValidatorTest extends TestCase
{
    private $validator;

    protected function setUp(): void
    {
        $this->validator = new Validator();
    }

    /**
     * Test validación de campo requerido
     */
    public function testRequiredValidation()
    {
        $data = ['nombre' => ''];
        $rules = ['nombre' => 'required'];

        $result = $this->validator->validate($data, $rules);
        
        $this->assertFalse($result);
        $this->assertTrue($this->validator->hasError('nombre'));
    }

    /**
     * Test validación de email válido
     */
    public function testValidEmail()
    {
        $data = ['email' => 'test@example.com'];
        $rules = ['email' => 'email'];

        $result = $this->validator->validate($data, $rules);
        
        $this->assertTrue($result);
    }

    /**
     * Test validación de email inválido
     */
    public function testInvalidEmail()
    {
        $data = ['email' => 'invalid-email'];
        $rules = ['email' => 'email'];

        $result = $this->validator->validate($data, $rules);
        
        $this->assertFalse($result);
        $this->assertTrue($this->validator->hasError('email'));
    }

    /**
     * Test validación de largo mínimo
     */
    public function testMinLengthValidation()
    {
        $data = ['password' => 'pass'];
        $rules = ['password' => 'min:6'];

        $result = $this->validator->validate($data, $rules);
        
        $this->assertFalse($result);
    }

    /**
     * Test validación de largo máximo
     */
    public function testMaxLengthValidation()
    {
        $data = ['nombre' => str_repeat('a', 101)];
        $rules = ['nombre' => 'max:100'];

        $result = $this->validator->validate($data, $rules);
        
        $this->assertFalse($result);
    }

    /**
     * Test validación de numérico
     */
    public function testNumericValidation()
    {
        $data = ['age' => 'not-a-number'];
        $rules = ['age' => 'numeric'];

        $result = $this->validator->validate($data, $rules);
        
        $this->assertFalse($result);
    }

    /**
     * Test múltiples validaciones en un campo
     */
    public function testMultipleValidations()
    {
        $data = ['password' => 'secure123'];
        $rules = ['password' => 'required|min:6|max:20'];

        $result = $this->validator->validate($data, $rules);
        
        $this->assertTrue($result);
    }

    /**
     * Test validación de fecha
     */
    public function testValidDate()
    {
        $data = ['birthdate' => '1990-05-15'];
        $rules = ['birthdate' => 'date'];

        $result = $this->validator->validate($data, $rules);
        
        $this->assertTrue($result);
    }

    /**
     * Test validación de fecha inválida
     */
    public function testInvalidDate()
    {
        $data = ['birthdate' => '1990-13-45'];
        $rules = ['birthdate' => 'date'];

        $result = $this->validator->validate($data, $rules);
        
        $this->assertFalse($result);
    }

    /**
     * Test validación de teléfono válido
     */
    public function testValidPhone()
    {
        $data = ['phone' => '+34 123 456 789'];
        $rules = ['phone' => 'phone'];

        $result = $this->validator->validate($data, $rules);
        
        $this->assertTrue($result);
    }

    /**
     * Test campos opcionales
     */
    public function testOptionalFields()
    {
        $data = ['email' => ''];
        $rules = ['email' => 'email'];

        $result = $this->validator->validate($data, $rules);
        
        // Email vacío pero no requerido
        $this->assertTrue($result);
    }

    /**
     * Test múltiples errores
     */
    public function testMultipleErrors()
    {
        $data = [
            'nombre' => '',
            'email' => 'invalid',
            'password' => 'short'
        ];
        $rules = [
            'nombre' => 'required',
            'email' => 'email',
            'password' => 'min:6'
        ];

        $result = $this->validator->validate($data, $rules);
        
        $this->assertFalse($result);
        $errors = $this->validator->getErrors();
        $this->assertCount(3, $errors);
    }
}
