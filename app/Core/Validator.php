<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Validación en el servidor. Las reglas se declaran por campo, por ejemplo:
 *   ['telefono' => 'required|phone', 'fecha' => 'required|date|today_or_after']
 * Devuelve un arreglo campo => mensaje con los errores encontrados.
 */
final class Validator
{
    public static function validate(array $data, array $rules, array $labels = []): array
    {
        $errors = [];
        foreach ($rules as $field => $ruleString) {
            $label = $labels[$field] ?? $field;
            $value = isset($data[$field]) ? trim((string) $data[$field]) : '';
            foreach (explode('|', $ruleString) as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $msg = self::check($name, $arg, $value, $data);
                if ($name !== 'required' && $value === '' && $name !== 'required_if') {
                    continue;
                }
                if ($msg !== null) {
                    $errors[$field] = str_replace(':campo', $label, $msg);
                    break;
                }
            }
        }
        return $errors;
    }

    private static function check(string $rule, ?string $arg, string $v, array $data): ?string
    {
        switch ($rule) {
            case 'required':
                return $v === '' ? 'El campo :campo es obligatorio.' : null;
            case 'email':
                return filter_var($v, FILTER_VALIDATE_EMAIL) ? null : 'El campo :campo debe ser un correo válido.';
            case 'min':
                return mb_strlen($v) >= (int) $arg ? null : "El campo :campo debe tener al menos $arg caracteres.";
            case 'max':
                return mb_strlen($v) <= (int) $arg ? null : "El campo :campo no puede superar $arg caracteres.";
            case 'phone':
                // Celular colombiano (10 dígitos que inician en 3) o fijo (7 a 10 dígitos).
                $d = preg_replace('/[\s\-().+]/', '', $v);
                if (str_starts_with($d, '57') && strlen($d) === 12) {
                    $d = substr($d, 2);
                }
                return preg_match('/^(3\d{9}|\d{7,10})$/', $d) ? null : 'El campo :campo debe ser un teléfono válido (celular de 10 dígitos o fijo).';
            case 'document':
                return preg_match('/^[0-9A-Za-z\-]{5,20}$/', $v) ? null : 'El campo :campo debe tener entre 5 y 20 caracteres alfanuméricos.';
            case 'int':
                return preg_match('/^\d+$/', $v) ? null : 'El campo :campo debe ser un número entero.';
            case 'decimal':
                return preg_match('/^\d+([.,]\d{1,2})?$/', $v) && (float) str_replace(',', '.', $v) > 0
                    ? null : 'El campo :campo debe ser un número mayor que cero.';
            case 'date':
                $d = \DateTime::createFromFormat('Y-m-d', $v);
                return ($d && $d->format('Y-m-d') === $v) ? null : 'El campo :campo debe ser una fecha válida (AAAA-MM-DD).';
            case 'today_or_after':
                return $v >= date('Y-m-d') ? null : 'El campo :campo no puede ser anterior a hoy.';
            case 'time':
                return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v) ? null : 'El campo :campo debe tener formato HH:MM.';
            case 'in':
                return in_array($v, explode(',', (string) $arg), true) ? null : 'El valor de :campo no es válido.';
            case 'same':
                return $v === (string) ($data[$arg] ?? '') ? null : 'El campo :campo no coincide.';
            case 'password':
                return self::passwordErrors($v) === [] ? null : 'La contraseña debe tener mínimo ' . Config::get('seguridad.clave_min', 8)
                    . ' caracteres, una mayúscula, una minúscula y un número.';
        }
        return null;
    }

    public static function passwordErrors(string $p): array
    {
        $e = [];
        if (mb_strlen($p) < (int) Config::get('seguridad.clave_min', 8)) { $e[] = 'longitud'; }
        if (!preg_match('/[A-Z]/', $p)) { $e[] = 'mayúscula'; }
        if (!preg_match('/[a-z]/', $p)) { $e[] = 'minúscula'; }
        if (!preg_match('/\d/', $p)) { $e[] = 'número'; }
        return $e;
    }
}
