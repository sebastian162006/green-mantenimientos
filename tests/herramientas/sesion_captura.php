<?php
declare(strict_types=1);

/**
 * SOLO PARA PRUEBAS: enrutador del servidor embebido que inicia sesión como
 * un usuario de demostración (?as=correo) para poder fotografiar pantallas
 * con Chrome sin automatizar el formulario. No forma parte de la aplicación
 * ni se despliega en producción.
 */
require __DIR__ . '/../../app/bootstrap.php';

use App\Core\Session;
use App\Models\Usuario;

if (isset($_GET['as'])) {
    Session::start();
    $u = Usuario::porCorreo((string) $_GET['as']);
    if ($u) { $_SESSION['uid'] = (int) $u['id_usuario']; }
}
$r = require __DIR__ . '/../../public/index.php';
return $r === false ? false : null;
