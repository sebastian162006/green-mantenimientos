<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Auditoria, Controller, Validator};
use App\Models\{Catalogo, Cliente, Ubicacion};

/** Sedes y sistemas del cliente. El administrador las gestiona para cualquier cliente; el cliente, para las suyas. */
final class UbicacionController extends Controller
{
    public function createAdmin(int $idCliente): void
    {
        $c = Cliente::encontrar($idCliente) ?? $this->abort(404);
        $this->form($c, "/clientes/$idCliente/ubicaciones");
    }

    public function storeAdmin(int $idCliente): void
    {
        $c = Cliente::encontrar($idCliente) ?? $this->abort(404);
        $this->guardar($c, "/clientes/$idCliente/ubicaciones/nueva", "/clientes/$idCliente");
    }

    public function createMine(): void
    {
        $c = Cliente::encontrar((int) Auth::user()['id_cliente']) ?? $this->abort(404);
        $this->form($c, '/mis-direcciones');
    }

    public function storeMine(): void
    {
        $c = Cliente::encontrar((int) Auth::user()['id_cliente']) ?? $this->abort(404);
        $this->guardar($c, '/mis-direcciones/nueva', '/solicitudes/nueva');
    }

    public function mine(): void
    {
        $c = Cliente::encontrar((int) Auth::user()['id_cliente']) ?? $this->abort(404);
        $this->view('clientes/mis_direcciones', ['titulo' => 'Mis direcciones', 'cliente' => $c, 'ubicaciones' => Ubicacion::deCliente((int) $c['id_cliente'])]);
    }

    private function form(array $cliente, string $accion): void
    {
        $this->view('clientes/ubicacion_form', [
            'titulo' => 'Nueva sede', 'cliente' => $cliente, 'accion' => $accion,
            'municipios' => Catalogo::municipios(), 'tiposSistema' => Catalogo::tiposSistema(),
        ]);
    }

    private function guardar(array $cliente, string $volver, string $exito): void
    {
        $d = $this->post();
        $errores = Validator::validate($d, [
            'alias' => 'required|max:60',
            'direccion' => 'required|min:8|max:160',
            'id_municipio' => 'required|int',
            'referencia' => 'max:160',
            'contacto_nombre' => 'required|max:80',
            'contacto_telefono' => 'required|phone',
        ], ['alias' => 'nombre de la sede', 'id_municipio' => 'municipio', 'contacto_nombre' => 'nombre de contacto', 'contacto_telefono' => 'teléfono de contacto']);
        $sistemas = [];
        foreach (($d['sis_tipo'] ?? []) as $i => $tipo) {
            if ($tipo === '') { continue; }
            $cant = $d['sis_cant'][$i] ?? '1';
            $cap = $d['sis_cap'][$i] ?? '';
            if (!ctype_digit((string) $cant) || (int) $cant < 1) { $errores["sis_cant_$i"] = 'La cantidad de sistemas debe ser un entero mayor que cero.'; }
            if ($cap !== '' && !preg_match('/^\d+([.,]\d{1,2})?$/', (string) $cap)) { $errores["sis_cap_$i"] = 'La capacidad debe ser un número en m³.'; }
            $sistemas[] = ['id_tipo_sistema' => (int) $tipo, 'cantidad' => $cant, 'capacidad_m3' => $cap, 'descripcion' => $d['sis_desc'][$i] ?? ''];
        }
        if (!$sistemas) { $errores['sis_tipo_0'] = 'Registre al menos un sistema que se atiende en esta sede.'; }
        if ($errores) { $this->back($volver, $errores, $d); }
        $id = Ubicacion::crear((int) $cliente['id_cliente'], $d, $sistemas);
        Auditoria::log('crear', 'ubicacion', $id);
        $this->redirect($exito, 'ok', 'Sede registrada con sus sistemas.');
    }
}
