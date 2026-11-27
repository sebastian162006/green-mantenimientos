<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auditoria, Controller, Validator};
use App\Models\{Cliente, Solicitud, Ubicacion};

final class ClienteController extends Controller
{
    private const REGLAS = [
        'tipo_cliente' => 'required|in:residencial,comercial',
        'tipo_documento' => 'required|in:CC,NIT,CE',
        'documento' => 'required|document',
        'nombres' => 'required|max:80',
        'apellidos' => 'max:80',
        'telefono' => 'required|phone',
        'correo' => 'required|email|max:100',
    ];
    private const ETIQUETAS = ['nombres' => 'nombre o razón social', 'tipo_documento' => 'tipo de documento'];

    public function index(): void
    {
        $q = $this->input('q');
        $estado = $this->input('estado', 'activos');
        $pagina = max(1, (int) $this->input('pagina', '1'));
        $r = Cliente::buscar($q, $estado, $pagina);
        $this->view('clientes/index', ['titulo' => 'Clientes', 'q' => $q, 'estadoFiltro' => $estado, 'pagina' => $pagina] + $r);
    }

    public function create(): void
    {
        $this->view('clientes/form', ['titulo' => 'Nuevo cliente', 'cliente' => null, 'accion' => '/clientes']);
    }

    public function store(): void
    {
        $d = $this->post();
        $errores = $this->validar($d, null, true);
        if ($errores) { $this->back('/clientes/nuevo', $errores, $d); }
        $id = Cliente::crear($d);
        Auditoria::log('crear', 'cliente', $id);
        $this->redirect("/clientes/$id", 'ok', 'Cliente registrado. Agregue ahora su primera sede y los sistemas que se atienden.');
    }

    public function show(int $id): void
    {
        $c = Cliente::encontrar($id) ?? $this->abort(404);
        $this->view('clientes/show', [
            'titulo' => nombre_completo($c),
            'cliente' => $c,
            'ubicaciones' => Ubicacion::deCliente($id),
            'ultimo' => Solicitud::ultimoServicioFinalizado($id),
            'solicitudes' => array_slice(Solicitud::historialDeCliente($id), 0, 5),
        ]);
    }

    public function edit(int $id): void
    {
        $c = Cliente::encontrar($id) ?? $this->abort(404);
        $this->view('clientes/form', ['titulo' => 'Editar cliente', 'cliente' => $c, 'accion' => "/clientes/$id"]);
    }

    public function update(int $id): void
    {
        $c = Cliente::encontrar($id) ?? $this->abort(404);
        $d = $this->post();
        $errores = $this->validar($d, $id, false);
        if ($errores) { $this->back("/clientes/$id/editar", $errores, $d); }
        Cliente::actualizar($id, $d);
        Auditoria::log('modificar', 'cliente', $id);
        $this->redirect("/clientes/$id", 'ok', 'Datos del cliente actualizados.');
    }

    public function toggle(int $id): void
    {
        $c = Cliente::encontrar($id) ?? $this->abort(404);
        $nuevo = !(bool) $c['activo'];
        Cliente::cambiarEstado($id, $nuevo);
        Auditoria::log($nuevo ? 'reactivar' : 'inactivar', 'cliente', $id);
        $this->redirect("/clientes/$id", 'ok', $nuevo ? 'Cliente reactivado.' : 'Cliente inactivado. Su historial se conserva.');
    }

    public function historial(int $id): void
    {
        $c = Cliente::encontrar($id) ?? $this->abort(404);
        $this->view('clientes/historial', ['titulo' => 'Historial de ' . nombre_completo($c), 'cliente' => $c, 'solicitudes' => Solicitud::historialDeCliente($id)]);
    }

    private function validar(array $d, ?int $excluir, bool $exigirAutorizacion): array
    {
        $reglas = self::REGLAS;
        $errores = Validator::validate($d, $reglas, self::ETIQUETAS);
        if (!isset($errores['documento']) && Cliente::documentoExiste($d['documento'] ?? '', $excluir)) {
            $errores['documento'] = 'Ya existe un cliente con ese documento.';
        }
        if (($d['tipo_documento'] ?? '') !== 'NIT' && ($d['apellidos'] ?? '') === '') {
            $errores['apellidos'] = 'Los apellidos son obligatorios para personas naturales.';
        }
        if ($exigirAutorizacion && empty($d['autoriza_datos'])) {
            $errores['autoriza_datos'] = 'Debe registrar que el cliente autorizó el tratamiento de sus datos personales (Ley 1581 de 2012).';
        }
        return $errores;
    }
}
