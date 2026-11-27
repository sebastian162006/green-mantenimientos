<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auditoria, Controller, Database, Validator};
use App\Models\{Catalogo, Empleado, Usuario};

final class EmpleadoController extends Controller
{
    public function index(): void
    {
        $q = $this->input('q');
        $tipo = $this->input('tipo');
        $this->view('empleados/index', ['titulo' => 'Empleados', 'q' => $q, 'tipo' => $tipo, 'empleados' => Empleado::buscar($q, $tipo), 'tipos' => Catalogo::tiposEmpleado()]);
    }

    public function create(): void
    {
        $this->view('empleados/form', ['titulo' => 'Nuevo empleado', 'emp' => null, 'accion' => '/empleados', 'tipos' => Catalogo::tiposEmpleado()]);
    }

    public function store(): void
    {
        $d = $this->post();
        $errores = $this->validar($d, null);
        if (!empty($d['crear_acceso'])) {
            $e2 = Validator::validate($d, ['clave_temporal' => 'required|password'], ['clave_temporal' => 'contraseña temporal']);
            $errores += $e2;
            if (Usuario::porCorreo($d['correo'] ?? '')) { $errores['correo'] = 'Ya existe una cuenta con ese correo.'; }
        }
        if ($errores) { $this->back('/empleados/nuevo', $errores, $d); }
        $id = Database::transaction(function () use ($d) {
            $id = Empleado::crear($d);
            if (!empty($d['crear_acceso'])) {
                $tipo = Database::val('SELECT nombre FROM tipo_empleado WHERE id_tipo_empleado = ?', [(int) $d['id_tipo_empleado']]);
                Usuario::crear($d['correo'], $d['clave_temporal'], $tipo === 'Técnico' ? 'tecnico' : 'administrador', null, $id);
            }
            Auditoria::log('crear', 'empleado', $id);
            return $id;
        });
        $this->redirect('/empleados', 'ok', 'Empleado registrado' . (!empty($d['crear_acceso']) ? ' con acceso al sistema.' : '.'));
    }

    public function edit(int $id): void
    {
        $e = Empleado::encontrar($id) ?? $this->abort(404);
        $this->view('empleados/form', ['titulo' => 'Editar empleado', 'emp' => $e, 'accion' => "/empleados/$id", 'tipos' => Catalogo::tiposEmpleado()]);
    }

    public function update(int $id): void
    {
        Empleado::encontrar($id) ?? $this->abort(404);
        $d = $this->post();
        $errores = $this->validar($d, $id);
        if ($errores) { $this->back("/empleados/$id/editar", $errores, $d); }
        Empleado::actualizar($id, $d);
        Auditoria::log('modificar', 'empleado', $id);
        $this->redirect('/empleados', 'ok', 'Empleado actualizado.');
    }

    public function toggle(int $id): void
    {
        $e = Empleado::encontrar($id) ?? $this->abort(404);
        $nuevo = !(bool) $e['activo'];
        Empleado::cambiarEstado($id, $nuevo);
        Auditoria::log($nuevo ? 'reactivar' : 'inactivar', 'empleado', $id);
        $this->redirect('/empleados', 'ok', $nuevo ? 'Empleado reactivado.' : 'Empleado inactivado; su acceso quedó deshabilitado.');
    }

    private function validar(array $d, ?int $excluir): array
    {
        $errores = Validator::validate($d, [
            'documento' => 'required|document', 'nombres' => 'required|max:80', 'apellidos' => 'required|max:80',
            'telefono' => 'required|phone', 'correo' => 'required|email|max:100', 'id_tipo_empleado' => 'required|int',
        ], ['id_tipo_empleado' => 'cargo']);
        if (!isset($errores['documento']) && Empleado::existe('documento', $d['documento'], $excluir)) { $errores['documento'] = 'Ya existe un empleado con ese documento.'; }
        if (!isset($errores['correo']) && Empleado::existe('correo', mb_strtolower($d['correo']), $excluir)) { $errores['correo'] = 'Ya existe un empleado con ese correo.'; }
        return $errores;
    }
}
