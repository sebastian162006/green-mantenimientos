<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Auditoria, Controller, Database, Mailer, Validator};
use App\Models\{Cliente, Usuario};

final class AuthController extends Controller
{
    public function loginForm(): void
    {
        if (Auth::check()) { $this->redirect('/'); }
        $this->view('auth/login', [], 'auth');
    }

    public function login(): void
    {
        $d = $this->post();
        $errores = Validator::validate($d, ['correo' => 'required|email', 'clave' => 'required'], ['correo' => 'correo', 'clave' => 'contraseña']);
        if ($errores) { $this->back('/login', $errores, $d); }
        $r = Auth::attempt($d['correo'], $d['clave']);
        if (!$r['ok']) {
            Auditoria::log('login_rechazado', 'usuario', null);
            $this->back('/login', ['correo' => $r['error']], ['correo' => $d['correo']]);
        }
        $destino = $_SESSION['_destino'] ?? '/';
        unset($_SESSION['_destino']);
        // Solo se admiten rutas internas como destino para evitar redirecciones abiertas.
        $this->redirect(str_starts_with($destino, '/') && !str_starts_with($destino, '//') ? $destino : '/');
    }

    public function logout(): void
    {
        Auth::logout();
        header('Location: /login');
        exit;
    }

    public function registroForm(): void
    {
        if (Auth::check()) { $this->redirect('/'); }
        $this->view('auth/registro', [], 'auth');
    }

    public function registro(): void
    {
        $d = $this->post();
        $reglas = [
            'tipo_cliente' => 'required|in:residencial,comercial',
            'tipo_documento' => 'required|in:CC,NIT,CE',
            'documento' => 'required|document',
            'nombres' => 'required|max:80',
            'apellidos' => 'max:80',
            'telefono' => 'required|phone',
            'correo' => 'required|email|max:100',
            'clave' => 'required|password',
            'clave2' => 'required|same:clave',
            'autoriza_datos' => 'required',
        ];
        $etq = ['nombres' => 'nombre o razón social', 'clave' => 'contraseña', 'clave2' => 'confirmación', 'autoriza_datos' => 'autorización de datos', 'tipo_documento' => 'tipo de documento'];
        $errores = Validator::validate($d, $reglas, $etq);
        if (!isset($errores['autoriza_datos']) && ($d['autoriza_datos'] ?? '') === '') {
            $errores['autoriza_datos'] = 'Debe autorizar el tratamiento de sus datos personales.';
        }
        if (!isset($errores['documento']) && Cliente::documentoExiste($d['documento'])) { $errores['documento'] = 'Ya existe un cliente con ese documento.'; }
        if (!isset($errores['correo']) && Usuario::porCorreo($d['correo'])) { $errores['correo'] = 'Ya existe una cuenta con ese correo.'; }
        if (($d['tipo_documento'] ?? '') !== 'NIT' && ($d['apellidos'] ?? '') === '') { $errores['apellidos'] = 'Los apellidos son obligatorios para personas naturales.'; }
        if ($errores) { $this->back('/registro', $errores, $d); }

        Database::transaction(function () use ($d) {
            $d['autoriza_datos'] = 1;
            $idCliente = Cliente::crear($d);
            Usuario::crear($d['correo'], $d['clave'], 'cliente', $idCliente, null);
            Auditoria::log('registro', 'cliente', $idCliente);
        });
        $this->redirect('/login', 'ok', 'Cuenta creada. Ya puede iniciar sesión.');
    }

    public function recuperarForm(): void
    {
        $this->view('auth/recuperar', [], 'auth');
    }

    public function recuperar(): void
    {
        $d = $this->post();
        $errores = Validator::validate($d, ['correo' => 'required|email']);
        if ($errores) { $this->back('/recuperar', $errores, $d); }
        $u = Usuario::porCorreo($d['correo']);
        if ($u && (int) $u['activo'] === 1) {
            $token = Usuario::crearToken((int) $u['id_usuario']);
            $enlace = ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/restablecer?token=' . $token;
            Mailer::send($u['correo'], 'Recuperación de contraseña', "Use este enlace para crear una nueva contraseña (vence en 1 hora):\nhttp://$enlace\n");
            Auditoria::log('solicitar_recuperacion', 'usuario', (int) $u['id_usuario']);
        }
        // Misma respuesta exista o no la cuenta, para no revelar qué correos están registrados.
        $this->redirect('/login', 'ok', 'Si el correo está registrado, recibirá las instrucciones para crear una nueva contraseña.');
    }

    public function restablecerForm(): void
    {
        $token = (string) ($_GET['token'] ?? '');
        if ($token === '' || !Usuario::validarToken($token)) {
            $this->redirect('/recuperar', 'error', 'El enlace no es válido o ya venció. Solicite uno nuevo.');
        }
        $this->view('auth/restablecer', ['token' => $token], 'auth');
    }

    public function restablecer(): void
    {
        $d = $this->post();
        $t = Usuario::validarToken((string) ($d['token'] ?? ''));
        if (!$t) { $this->redirect('/recuperar', 'error', 'El enlace no es válido o ya venció. Solicite uno nuevo.'); }
        $errores = Validator::validate($d, ['clave' => 'required|password', 'clave2' => 'required|same:clave'], ['clave' => 'contraseña', 'clave2' => 'confirmación']);
        if ($errores) { $this->back('/restablecer?token=' . urlencode($d['token']), $errores, []); }
        Database::transaction(function () use ($t, $d) {
            Usuario::cambiarClave((int) $t['id_usuario'], $d['clave']);
            Usuario::consumirToken((int) $t['id_token']);
            Auditoria::log('restablecer_clave', 'usuario', (int) $t['id_usuario']);
        });
        $this->redirect('/login', 'ok', 'Contraseña actualizada. Inicie sesión con la nueva.');
    }
}
