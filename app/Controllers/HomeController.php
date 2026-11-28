<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Controller};
use App\Models\{Cliente, Solicitud};

final class HomeController extends Controller
{
    public function index(): void
    {
        $u = Auth::user();
        $conteo = Solicitud::conteoPorEstado($u);
        $recientes = Solicitud::buscar([], $u, 1)['filas'];
        $recientes = array_slice($recientes, 0, 6);
        $this->view('home/index', [
            'titulo' => 'Inicio',
            'conteo' => $conteo,
            'recientes' => $recientes,
            'proximos' => Solicitud::proximos($u, 5),
            'totalClientes' => $u['rol'] === 'administrador' ? Cliente::total() : null,
        ]);
    }

    public function salud(): void
    {
        $this->json(['estado' => 'ok', 'hora' => date('c')]);
    }
}
