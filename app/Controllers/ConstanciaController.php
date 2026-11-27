<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Auditoria, Controller};
use App\Domain\{ConstanciaPdf, EstadoSolicitud, Politica};
use App\Models\{Reporte, Solicitud};

/** Constancia del servicio en PDF (informe EO-04). */
final class ConstanciaController extends Controller
{
    public function pdf(int $id): void
    {
        $u = Auth::user();
        $s = Solicitud::encontrar($id) ?? $this->abort(404);
        if (!Politica::puedeVerSolicitud($u, $s)) { $this->abort(403); }
        $r = Reporte::deSolicitud($id);
        if ($s['estado'] !== EstadoSolicitud::FINALIZADA || !$r) {
            $this->abort(404, 'La constancia solo existe para servicios finalizados.');
        }
        $bytes = ConstanciaPdf::construir($s, $r, Solicitud::historial($id));
        Auditoria::log('descargar_constancia', 'solicitud', $id);
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="constancia-' . $s['numero'] . '.pdf"');
        header('Content-Length: ' . strlen($bytes));
        header('Cache-Control: private, no-store');
        echo $bytes;
        exit;
    }
}
