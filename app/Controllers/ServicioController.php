<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Controller, Validator};
use App\Domain\{EstadoSolicitud, Politica};
use App\Models\{Reporte, Solicitud};

/** Flujo del técnico: iniciar el servicio y reportar lo ejecutado. */
final class ServicioController extends Controller
{
    private function cargar(int $id): array
    {
        $u = Auth::user();
        $s = Solicitud::encontrar($id) ?? $this->abort(404);
        if (!Politica::puedeVerSolicitud($u, $s)) { $this->abort(403); }
        return [$u, $s];
    }

    public function iniciar(int $id): void
    {
        [$u, $s] = $this->cargar($id);
        try {
            Solicitud::cambiarEstado($id, EstadoSolicitud::EN_EJECUCION, $u, 'El técnico inició el servicio en el sitio.');
        } catch (\DomainException $e) {
            $this->redirect("/solicitudes/$id", 'error', $e->getMessage());
        }
        $this->redirect("/solicitudes/$id/reporte", 'ok', 'Servicio iniciado. Cuando termine, diligencie el reporte para finalizarlo.');
    }

    public function form(int $id): void
    {
        [$u, $s] = $this->cargar($id);
        if ($s['estado'] !== EstadoSolicitud::EN_EJECUCION) {
            $this->redirect("/solicitudes/$id", 'aviso', 'El reporte solo se diligencia cuando el servicio está en ejecución.');
        }
        $this->view('servicio/reporte', ['titulo' => 'Reporte del servicio ' . $s['numero'], 's' => $s]);
    }

    public function store(int $id): void
    {
        [$u, $s] = $this->cargar($id);
        if ($s['estado'] !== EstadoSolicitud::EN_EJECUCION) {
            $this->redirect("/solicitudes/$id", 'error', 'La solicitud no está en ejecución; no se puede reportar.');
        }
        $d = $this->post();
        $errores = Validator::validate($d, [
            'fecha_ejecucion' => 'required|date',
            'hora_inicio' => 'required|time',
            'hora_fin' => 'required|time',
            'recibido_por' => 'required|max:80',
            'documento_recibe' => 'required|document',
            'conductor' => 'max:80',
            'placa' => 'max:10',
            'observaciones' => 'max:500',
        ], ['fecha_ejecucion' => 'fecha de ejecución', 'hora_inicio' => 'hora de inicio', 'hora_fin' => 'hora de fin', 'recibido_por' => 'recibido por', 'documento_recibe' => 'documento de quien recibe']);
        if (!isset($errores['hora_inicio'], $errores['hora_fin']) && ($d['hora_fin'] ?? '') <= ($d['hora_inicio'] ?? '')) {
            $errores['hora_fin'] = 'La hora de fin debe ser posterior a la de inicio.';
        }
        if (!isset($errores['fecha_ejecucion']) && $d['fecha_ejecucion'] > date('Y-m-d')) {
            $errores['fecha_ejecucion'] = 'La fecha de ejecución no puede ser futura.';
        }

        // Una línea de cantidad por cada servicio de la solicitud.
        $cantidades = [];
        $hayResiduos = false;
        foreach ($s['items'] as $i => $it) {
            $cant = $d['cant'][$i] ?? '';
            $uni = $d['uni'][$i] ?? $it['unidad_sugerida'];
            if (!preg_match('/^\d+([.,]\d{1,2})?$/', (string) $cant) || (float) str_replace(',', '.', (string) $cant) <= 0) {
                $errores["cant_$i"] = 'Registre la cantidad atendida (mayor que cero).';
            }
            if (!in_array($uni, ['m3', 'L', 'kg', 'und'], true)) { $errores["uni_$i"] = 'Unidad no válida.'; }
            $cantidades[] = ['id_tipo_servicio' => (int) $it['id_tipo_servicio'], 'cantidad' => $cant, 'unidad' => $uni, 'detalle' => $d['detalle'][$i] ?? ''];
            if (in_array($uni, ['m3', 'L', 'kg'], true)) { $hayResiduos = true; }
        }

        // Disposición final: obligatoria cuando se extrajeron residuos.
        $disposiciones = [];
        foreach (($d['disp_sitio'] ?? []) as $j => $sitio) {
            $fila = ['sitio' => trim($sitio), 'numero_control' => trim($d['disp_control'][$j] ?? ''), 'fecha_hora' => trim($d['disp_fecha'][$j] ?? ''),
                     'tipo_residuo' => trim($d['disp_tipo'][$j] ?? ''), 'cantidad' => trim($d['disp_cant'][$j] ?? ''), 'unidad' => $d['disp_uni'][$j] ?? 'm3',
                     'tiquete_bascula' => trim($d['disp_tiquete'][$j] ?? '')];
            if ($fila['sitio'] === '' && $fila['numero_control'] === '' && $fila['cantidad'] === '') { continue; }
            if ($fila['sitio'] === '') { $errores["disp_sitio_$j"] = 'Indique la planta o sitio de disposición.'; }
            if ($fila['numero_control'] === '') { $errores["disp_control_$j"] = 'Indique el número del control de descarga.'; }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}$/', $fila['fecha_hora'])) { $errores["disp_fecha_$j"] = 'Indique la fecha y hora de la descarga.'; }
            if ($fila['tipo_residuo'] === '') { $errores["disp_tipo_$j"] = 'Indique el tipo de residuo.'; }
            if (!preg_match('/^\d+([.,]\d{1,2})?$/', $fila['cantidad']) || (float) str_replace(',', '.', $fila['cantidad']) <= 0) { $errores["disp_cant_$j"] = 'Cantidad dispuesta inválida.'; }
            if (!in_array($fila['unidad'], ['m3', 'L', 'kg', 'und'], true)) { $errores["disp_uni_$j"] = 'Unidad no válida.'; }
            $disposiciones[] = $fila;
        }
        if ($hayResiduos && !$disposiciones && !array_filter($errores, fn ($k) => str_starts_with($k, 'disp_'), ARRAY_FILTER_USE_KEY)) {
            $errores['disp_sitio_0'] = 'Si se extrajeron residuos debe registrar la disposición final (control de descarga).';
        }
        if ($errores) { $this->back("/solicitudes/$id/reporte", $errores, $d); }

        Reporte::registrar($s, $u, $d, $cantidades, $disposiciones);
        $this->redirect("/solicitudes/$id", 'ok', 'Servicio finalizado. La constancia en PDF ya está disponible.');
    }
}
