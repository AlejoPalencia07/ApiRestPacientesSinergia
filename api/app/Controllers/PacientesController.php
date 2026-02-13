<?php

namespace App\Controllers;

use App\Models\Pacientes;
use App\Helpers\Response;
use App\Helpers\Validator;

class PacientesController
{
    private $model;
    private $validator;

    public function __construct()
    {
        $this->model = new Pacientes();
        $this->validator = new Validator();
    }

    /**
     * GET /pacientes - Obtener todos los pacientes
     */
    public function getAll()
    {
        try {
            $limit = $_GET['limit'] ?? 10;
            $page = $_GET['page'] ?? 1;
            $offset = ($page - 1) * $limit;

            $pacientes = $this->model->getAll($limit, $offset);
            $total = $this->model->count();

            Response::success([
                'pacientes' => $pacientes,
                'pagination' => [
                    'total' => $total,
                    'page' => intval($page),
                    'limit' => intval($limit),
                    'pages' => ceil($total / $limit)
                ]
            ], 'Pacientes obtenidos exitosamente');
        } catch (\Exception $e) {
            Response::error('Error al obtener pacientes: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /pacientes/{id} - Obtener paciente por ID
     */
    public function getById($id)
    {
        try {
            if (!is_numeric($id)) {
                Response::error('ID inválido', 400);
                return;
            }

            $paciente = $this->model->getById($id);

            if (!$paciente) {
                Response::notFound('Paciente no encontrado');
                return;
            }

            Response::success($paciente, 'Paciente obtenido exitosamente');
        } catch (\Exception $e) {
            Response::error('Error al obtener paciente: ' . $e->getMessage(), 500);
        }
    }

    /**
     * POST /pacientes - Crear nuevo paciente
     */
    public function create()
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
                'telefono' => 'required|phone',
                'fecha_nacimiento' => 'required|date',
                'genero' => 'required|string',
                'direccion' => 'string|max:255'
            ];

            if (!$this->validator->validate($data, $rules)) {
                Response::validationError($this->validator->getErrors());
                return;
            }

            // Verificar que el email sea único
            if ($this->model->emailExists($data['email'])) {
                Response::validationError(['email' => ['El email ya está registrado']], 'El email debe ser único');
                return;
            }

            // Validar que genero sea válido
            if (!in_array($data['genero'], ['M', 'F', 'O'])) {
                Response::validationError(['genero' => ['El género debe ser M, F u O']]);
                return;
            }

            // Crear paciente
            $result = $this->model->create($data);

            if ($result) {
                Response::success($result, 'Paciente creado exitosamente', 201);
            } else {
                Response::error('Error al crear paciente', 500);
            }
        } catch (\Exception $e) {
            Response::error('Error al crear paciente: ' . $e->getMessage(), 500);
        }
    }

    /**
     * PUT /pacientes/{id} - Actualizar paciente
     */
    public function update($id)
    {
        try {
            if (!is_numeric($id)) {
                Response::error('ID inválido', 400);
                return;
            }

            // Verificar que el paciente existe
            $paciente = $this->model->getById($id);
            if (!$paciente) {
                Response::notFound('Paciente no encontrado');
                return;
            }

            $data = json_decode(file_get_contents('php://input'), true);

            if (!$data) {
                Response::error('Datos inválidos', 400);
                return;
            }

            // Validar datos (solo los que se envíen)
            $rules = [];

            if (isset($data['nombre'])) {
                $rules['nombre'] = 'required|string|max:100';
            }
            if (isset($data['email'])) {
                $rules['email'] = 'required|email';
            }
            if (isset($data['telefono'])) {
                $rules['telefono'] = 'required|phone';
            }
            if (isset($data['fecha_nacimiento'])) {
                $rules['fecha_nacimiento'] = 'required|date';
            }
            if (isset($data['genero'])) {
                $rules['genero'] = 'required|string';
            }
            if (isset($data['direccion'])) {
                $rules['direccion'] = 'string|max:255';
            }

            if (!empty($rules) && !$this->validator->validate($data, $rules)) {
                Response::validationError($this->validator->getErrors());
                return;
            }

            // Verificar email único (si se actualiza)
            if (isset($data['email']) && $this->model->emailExists($data['email'], $id)) {
                Response::validationError(['email' => ['El email ya está registrado']], 'El email debe ser único');
                return;
            }

            // Validar genero si se envía
            if (isset($data['genero']) && !in_array($data['genero'], ['M', 'F', 'O'])) {
                Response::validationError(['genero' => ['El género debe ser M, F u O']]);
                return;
            }

            // Actualizar paciente
            if ($this->model->update($id, $data)) {
                $pacienteActualizado = $this->model->getById($id);
                Response::success($pacienteActualizado, 'Paciente actualizado exitosamente');
            } else {
                Response::error('Error al actualizar paciente', 500);
            }
        } catch (\Exception $e) {
            Response::error('Error al actualizar paciente: ' . $e->getMessage(), 500);
        }
    }

    /**
     * DELETE /pacientes/{id} - Eliminar paciente
     */
    public function delete($id)
    {
        try {
            if (!is_numeric($id)) {
                Response::error('ID inválido', 400);
                return;
            }

            // Verificar que el paciente existe
            $paciente = $this->model->getById($id);
            if (!$paciente) {
                Response::notFound('Paciente no encontrado');
                return;
            }

            if ($this->model->delete($id)) {
                Response::success(null, 'Paciente eliminado exitosamente');
            } else {
                Response::error('Error al eliminar paciente', 500);
            }
        } catch (\Exception $e) {
            Response::error('Error al eliminar paciente: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /pacientes/search?q={search} - Buscar pacientes
     */
    public function search()
    {
        try {
            $q = $_GET['q'] ?? '';

            if (empty(trim($q))) {
                Response::error('Parámetro de búsqueda requerido', 400);
                return;
            }

            $pacientes = $this->model->search(trim($q));

            Response::success([
                'pacientes' => $pacientes,
                'total' => count($pacientes)
            ], 'Búsqueda completada');
        } catch (\Exception $e) {
            Response::error('Error al buscar pacientes: ' . $e->getMessage(), 500);
        }
    }
}
