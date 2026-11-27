<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Controller, Database, Validator};
use App\Domain\{EstadoSolicitud, Politica};
use App\Models\{Catalogo, Cliente, Empleado, Reporte, Solicitud, Ubicacion};

final class SolicitudController extends Controller
{
    public function index(): void
    {
        $u = Auth::user();
        $f = ['estado' => $this->input('estado'), 'desde' => $this->input('desde'), 'hasta' => $this->input('hasta'),
              'tecnico' => $this->input('tecnico'), 'q' => $this->input('q')];
        $pagina = max(1, (int) $this->input('pagina', '1'));
        $r = Solicitud::buscar($f, $u, $pagina);
        $this->view('solicitudes/index', [
            'titulo' => $u['rol'] === 'cliente' ? 'Mis solicitudes' : ($u['rol'] === 'tecnico' ? 'Mis servicios' : 'Solicitudes'),
            'f' => $f, 'pagina' => $pagina, 'estados' => Catalogo::estados(),
            'tecnicos' => $u['rol'] === 'administrador' ? Empleado::tecnicosActivos() : [],
        ] + $r);
    }

    /** Paso 1 (administrador): elegir el cliente. Paso 2: formulario de la solicitud. */
    public function create(): void
    {
        $u = Auth::user();
        $idCliente = $u['rol'] === 'cliente' ? (int) $u['id_cliente'] : (int) $this->input('cliente', '0');
        if ($idCliente === 0) {
            $this->view('solicitudes/elegir_cliente', ['titulo' => 'Nueva solicitud', 'clientes' => Cliente::listaActivos()]);
            return;
        }
        $c = Cliente::encontrar($idCliente);
        if (!$c || !(int) $c['activo']) { $this->redirect('/solicitudes/nueva', 'error', 'El cliente no existe o está inactivo.'); }
        $ubicaciones = Ubicacion::deCliente($idCliente);
        if (!$ubicaciones) {
            $destino = $u['rol'] === 'cliente' ? '/mis-direcciones/nueva' : "/clientes/$idCliente/ubicaciones/nueva";
            $this->redirect($destino, 'aviso', 'Antes de solicitar un servicio hay que registrar la sede y el sistema que se atenderá.');
        }
        $this->view('solicitudes/form', [
            'titulo' => 'Nueva solicitud', 'cliente' => $c, 'ubicaciones' => $ubicaciones, 'servicios' => Catalogo::tiposServicio(),
        ]);
    }

    public function store(): void
    {
        $u = Auth::user();
        $d = $this->post();
        $idCliente = $u['rol'] === 'cliente' ? (int) $u['id_cliente'] : (int) ($d['id_cliente'] ?? 0);
        $volver = '/solicitudes/nueva?cliente=' . $idCliente;
        $c = Cliente::encontrar($idCliente);
        if (!$c || !(int) $c['activo']) { $this->redirect('/solicitudes/nueva', 'error', 'El cliente no existe o está inactivo.'); }

        $errores = Validator::validate($d, [
            'id_ubicacion' => 'required|int',
            'fecha_preferida' => 'required|date|today_or_after',
            'franja' => 'required|in:manana,tarde,cualquiera',
            'contacto_nombre' => 'required|max:80',
            'contacto_telefono' => 'required|phone',
            'descripcion' => 'max:500',
        ], ['id_ubicacion' => 'sede', 'fecha_preferida' => 'fecha preferida', 'contacto_nombre' => 'nombre de contacto', 'contacto_telefono' => 'teléfono de contacto']);
        $canal = $u['rol'] === 'cliente' ? 'web' : ($d['canal'] ?? 'telefono');
        if (!in_array($canal, ['web', 'telefono', 'whatsapp', 'presencial'], true)) { $errores['canal'] = 'El canal no es válido.'; }

        $servicios = array_values(array_unique(array_map('intval', (array) ($d['servicios'] ?? []))));
        if (!$servicios) { $errores['servicios'] = 'Seleccione al menos un servicio.'; }

        $ubic = null;
        if (!isset($errores['id_ubicacion'])) {
            if (!Ubicacion::pertenece((int) $d['id_ubicacion'], $idCliente)) {
                $errores['id_ubicacion'] = 'La sede no corresponde a este cliente.';
            } else {
                $ubic = Ubicacion::encontrar((int) $d['id_ubicacion']);
            }
        }
        // Cada servicio se vincula al sistema de la sede que le corresponde (pozo, trampa, tanque).
        $items = [];
        if ($ubic && $servicios) {
            $sistemas = Ubicacion::sistemas((int) $ubic['id_ubicacion']);
            $catalogo = [];
            foreach (Catalogo::tiposServicio() as $t) { $catalogo[(int) $t['id_tipo_servicio']] = $t; }
            foreach ($servicios as $idServ) {
                $t = $catalogo[$idServ] ?? null;
                if (!$t) { $errores['servicios'] = 'Hay un servicio que no existe en el catálogo.'; break; }
                $idSis = null;
                if ($t['id_tipo_sistema']) {
                    foreach ($sistemas as $s) {
                        if ((int) $s['id_tipo_sistema'] === (int) $t['id_tipo_sistema']) { $idSis = (int) $s['id_sistema']; break; }
                    }
                    if ($idSis === null) {
                        $errores['servicios'] = "La sede «{$ubic['alias']}» no tiene registrado un sistema para «{$t['nombre']}». Regístrelo antes de solicitar el servicio.";
                        break;
                    }
                }
                $items[] = ['id_tipo_servicio' => $idServ, 'id_sistema' => $idSis, 'nota' => ''];
            }
        }
        if ($errores) { $this->back($volver, $errores, $d); }

        $id = Solicitud::crear(['id_cliente' => $idCliente, 'canal' => $canal] + $d, $items, (int) $u['id_usuario']);
        $numero = Database::val('SELECT numero FROM solicitud WHERE id_solicitud = ?', [$id]);
        $this->redirect("/solicitudes/$id", 'ok', "Solicitud $numero registrada. Puede consultar su estado en esta pantalla.");
    }

    public function show(int $id): void
    {
        $u = Auth::user();
        $s = Solicitud::encontrar($id) ?? $this->abort(404);
        if (!Politica::puedeVerSolicitud($u, $s)) { $this->abort(403); }
        $this->view('solicitudes/show', [
            'titulo' => 'Solicitud ' . $s['numero'],
            's' => $s,
            'historial' => Solicitud::historial($id),
            'reporte' => $s['estado'] === EstadoSolicitud::FINALIZADA ? Reporte::deSolicitud($id) : null,
            'destinos' => EstadoSolicitud::destinos($s['estado'], $u['rol']),
            'tecnicos' => $u['rol'] === 'administrador' ? Empleado::tecnicosActivos() : [],
        ]);
    }

    public function asignar(int $id): void
    {
        $u = Auth::user();
        $s = Solicitud::encontrar($id) ?? $this->abort(404);
        $d = $this->post();
        $errores = Validator::validate($d, ['id_tecnico' => 'required|int', 'fecha_programada' => 'required|date|today_or_after', 'observacion' => 'max:200'],
            ['id_tecnico' => 'técnico', 'fecha_programada' => 'fecha programada', 'observacion' => 'observación']);
        if ($errores) { $this->back("/solicitudes/$id", $errores, $d); }
        try {
            Solicitud::asignar($id, (int) $d['id_tecnico'], $d['fecha_programada'], $u, $d['observacion'] ?? null);
        } catch (\DomainException $e) {
            $this->redirect("/solicitudes/$id", 'error', $e->getMessage());
        }
        $this->redirect("/solicitudes/$id", 'ok', 'Técnico asignado. El técnico verá la solicitud con todos los datos del sitio.');
    }

    public function cancelar(int $id): void
    {
        $u = Auth::user();
        $s = Solicitud::encontrar($id) ?? $this->abort(404);
        if (!Politica::puedeVerSolicitud($u, $s)) { $this->abort(403); }
        $d = $this->post();
        $errores = Validator::validate($d, ['observacion' => 'required|min:5|max:200'], ['observacion' => 'motivo de la cancelación']);
        if ($errores) { $this->back("/solicitudes/$id", $errores, $d); }
        try {
            Solicitud::cambiarEstado($id, EstadoSolicitud::CANCELADA, $u, 'Cancelada: ' . $d['observacion']);
        } catch (\DomainException $e) {
            $this->redirect("/solicitudes/$id", 'error', $e->getMessage());
        }
        $this->redirect("/solicitudes/$id", 'ok', 'Solicitud cancelada. Queda en el historial.');
    }
}
