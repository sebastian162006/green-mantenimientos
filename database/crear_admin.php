<?php
declare(strict_types=1);

/**
 * Crea la primera cuenta de administración (la instalación no trae usuarios).
 * Uso:  php database/crear_admin.php correo@empresa.co "Nombres" "Apellidos" documento telefono
 * La contraseña se pide por la entrada estándar para que no quede en el historial del terminal.
 */
require __DIR__ . '/../app/bootstrap.php';

use App\Core\{Database, Validator};
use App\Models\{Catalogo, Empleado, Usuario};

if ($argc !== 6) { fwrite(STDERR, "Uso: php database/crear_admin.php correo \"Nombres\" \"Apellidos\" documento telefono\n"); exit(1); }
[, $correo, $nombres, $apellidos, $documento, $telefono] = $argv;
fwrite(STDERR, 'Contraseña (mínimo 8 caracteres, con mayúscula, minúscula y número): ');
$clave = trim((string) fgets(STDIN));
$errores = Validator::validate(compact('correo', 'nombres', 'apellidos', 'documento', 'telefono', 'clave'),
    ['correo' => 'required|email', 'nombres' => 'required|max:80', 'apellidos' => 'required|max:80', 'documento' => 'required|document', 'telefono' => 'required|phone', 'clave' => 'required|password']);
if ($errores) { foreach ($errores as $c => $m) { fwrite(STDERR, " - $m\n"); } exit(1); }
if (Usuario::porCorreo($correo)) { fwrite(STDERR, "Ya existe una cuenta con ese correo.\n"); exit(1); }
$tipo = (int) Database::val("SELECT id_tipo_empleado FROM tipo_empleado WHERE nombre = 'Administrador'");
Database::transaction(function () use ($correo, $nombres, $apellidos, $documento, $telefono, $clave, $tipo) {
    $id = Empleado::crear(['documento' => $documento, 'nombres' => $nombres, 'apellidos' => $apellidos, 'telefono' => $telefono, 'correo' => $correo, 'id_tipo_empleado' => $tipo]);
    Usuario::crear($correo, $clave, 'administrador', null, $id);
});
echo "Administrador creado: $correo\n";
