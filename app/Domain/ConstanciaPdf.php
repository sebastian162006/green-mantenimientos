<?php
declare(strict_types=1);

namespace App\Domain;

use App\Core\{Config, Pdf};

/** Compone la constancia de servicio: datos del cliente, cantidades, disposición final e historial. */
final class ConstanciaPdf
{
    private const VERDE = [26, 127, 69];
    private const VERDE_CLARO = [232, 245, 238];
    private const GRIS = [95, 105, 100];
    private const NEGRO = [11, 18, 15];
    private const MX = 42.0;

    /** Logo de la empresa (recortado de la orden de servicio) listo para incrustar en el PDF. */
    private static function logo(): array
    {
        $l = require __DIR__ . '/logo_pdf.php';
        $l['datos'] = base64_decode($l['datos'], true) ?: '';
        return $l;
    }

    public static function construir(array $s, array $r, array $historial): string
    {
        $pdf = new Pdf();
        $ancho = Pdf::W - 2 * self::MX;
        $codigo = $r['codigo_verificacion'];
        $emitida = date('d/m/Y H:i');

        $pdf->conPie(function (Pdf $p, int $n, int $total) use ($codigo, $emitida, $s) {
            $p->linea(self::MX, 800, Pdf::W - self::MX, 800, [190, 200, 195], 0.6);
            $p->texto(self::MX, 812, "Código de verificación: $codigo  ·  Solicitud {$s['numero']}", 8, true, self::GRIS);
            $p->texto(self::MX, 822, "Documento generado electrónicamente por el sistema de " . Config::get('empresa') . " el $emitida. Mensaje de datos (Ley 527 de 1999).", 7, false, self::GRIS);
            $txt = "Página $n de $total";
            $p->texto(Pdf::W - self::MX - $p->ancho($txt, 8), 812, $txt, 8, false, self::GRIS);
        });

        // Encabezado: franja negra con el logo (versión blanca) y los datos de la empresa
        $logo = self::logo();
        $lw = 150.0;
        $pdf->rect(0, 0, Pdf::W, 96, self::NEGRO);
        $pdf->rect(0, 96, Pdf::W, 4, self::VERDE);
        $pdf->imagen('Im1', $logo, self::MX, 24, $lw, $lw * $logo['alto'] / $logo['ancho']);
        $datos = [
            [Config::get('empresa'), true],
            ['NIT ' . Config::get('nit'), false],
            [Config::get('direccion') ? Config::get('direccion') . ' (' . Config::get('ciudad') . ')' : Config::get('ciudad'), false],
            ['Cel. ' . Config::get('celular') . '  ·  PBX ' . Config::get('pbx'), false],
        ];
        foreach ($datos as $i => [$t, $neg]) {
            $pdf->texto(Pdf::W - self::MX - $pdf->ancho($t, $neg ? 9 : 8.5, $neg), 32 + $i * 12, $t, $neg ? 9 : 8.5, $neg, $neg ? [255, 255, 255] : [185, 203, 193]);
        }
        $pdf->texto(self::MX, 124, 'CONSTANCIA DE SERVICIO', 12, true, self::NEGRO);
        $num = 'N.º ' . $s['numero'];
        $pdf->texto(Pdf::W - self::MX - $pdf->ancho($num, 15, true), 125, $num, 15, true, self::VERDE);
        $pdf->linea(self::MX, 134, Pdf::W - self::MX, 134, [200, 212, 205], 0.8);

        $y = 152.0;
        $y = self::seccion($pdf, $y, 'Cliente y sede');
        $y = self::pares($pdf, $y, $ancho, [
            ['Cliente', trim($s['cli_nombres'] . ' ' . $s['cli_apellidos'])], ['Documento', $s['cli_documento']],
            ['Sede', $s['sede']], ['Municipio', $s['municipio']],
            ['Dirección', $s['direccion'] . ($s['referencia'] ? ' (' . $s['referencia'] . ')' : '')], ['Contacto en sitio', $s['contacto_nombre'] . ' · ' . $s['contacto_telefono']],
        ]);

        $y = self::seccion($pdf, $y + 6, 'Servicio');
        $sistemas = [];
        foreach ($s['items'] as $it) {
            $sistemas[] = $it['servicio'] . ($it['sistema_tipo'] ? ' — ' . $it['sistema_tipo'] . ' (' . $it['sistema_cantidad'] . ' unid.' . ($it['capacidad_m3'] ? ', ' . capacidad_texto($it['capacidad_m3'], $it['capacidad_unidad'] ?? 'm3') : '') . ')' : '');
        }
        $y = self::pares($pdf, $y, $ancho, [
            ['Servicios', implode("\n", $sistemas)], ['Técnico', trim($r['tec_nombres'] . ' ' . $r['tec_apellidos'])],
            ['Fecha de ejecución', date('d/m/Y', strtotime($r['fecha_ejecucion']))], ['Horario', $r['hora_inicio'] . ' a ' . $r['hora_fin']],
            ['Fecha preferida', date('d/m/Y', strtotime($s['fecha_preferida']))], ['Fecha programada', $s['fecha_programada'] ? date('d/m/Y', strtotime($s['fecha_programada'])) : '—'],
        ] + ($r['conductor'] || $r['placa'] ? [6 => ['Conductor y vehículo', trim(($r['conductor'] ?: '—') . ' · ' . ($r['placa'] ?: '—'))], 7 => ['Canal de solicitud', canal_texto($s['canal'])]] : [6 => ['Canal de solicitud', canal_texto($s['canal'])]]));

        $y = self::seccion($pdf, $y + 6, 'Cantidades atendidas');
        $filas = [];
        foreach ($r['cantidades'] as $q) {
            $filas[] = [$q['servicio'], num_es($q['cantidad']) . ' ' . unidad_texto($q['unidad']), (string) ($q['detalle'] ?? '')];
        }
        $y = self::tabla($pdf, $y, $ancho, ['Servicio', 'Cantidad', 'Detalle'], [0.45, 0.2, 0.35], $filas);

        $y = self::seccion($pdf, $y + 6, 'Disposición final de residuos');
        if ($r['disposiciones']) {
            $filas = [];
            foreach ($r['disposiciones'] as $x) {
                $filas[] = [$x['sitio'], $x['numero_control'], date('d/m/Y H:i', strtotime($x['fecha_hora'])), $x['tipo_residuo'],
                            num_es($x['cantidad']) . ' ' . unidad_texto($x['unidad']), (string) ($x['tiquete_bascula'] ?? '—')];
            }
            $y = self::tabla($pdf, $y, $ancho, ['Planta o sitio', 'N.º control', 'Fecha y hora', 'Residuo', 'Cantidad', 'Tiquete'], [0.27, 0.13, 0.17, 0.19, 0.12, 0.12], $filas);
        } else {
            $y = $pdf->parrafo(self::MX, $y + 2, $ancho, 'Este servicio no generó residuos que requirieran disposición final.', 9.5, false, self::GRIS) + 4;
        }

        $y = self::seccion($pdf, $y + 6, 'Recibido a satisfacción');
        $y = self::pares($pdf, $y, $ancho, [['Recibido por', $r['recibido_por']], ['Documento', $r['documento_recibe']]]);
        if ($r['observaciones']) {
            $y = self::pares($pdf, $y, $ancho, [['Observaciones', $r['observaciones']]], 1);
        }

        $y = self::seccion($pdf, $y + 6, 'Trazabilidad de la solicitud');
        $filas = [];
        foreach ($historial as $h) {
            $filas[] = [date('d/m/Y H:i', strtotime($h['fecha'])), $h['estado_nuevo'], (string) ($h['observacion'] ?? '')];
        }
        self::tabla($pdf, $y, $ancho, ['Fecha', 'Estado', 'Observación'], [0.17, 0.15, 0.68], $filas);

        return $pdf->salida();
    }

    private static function espacio(Pdf $pdf, float $y, float $necesario): float
    {
        if ($y + $necesario > 790) {
            $pdf->nuevaPagina();
            return 40.0;
        }
        return $y;
    }

    private static function seccion(Pdf $pdf, float $y, string $titulo): float
    {
        $y = self::espacio($pdf, $y, 60);
        $pdf->rect(self::MX, $y, Pdf::W - 2 * self::MX, 18, self::VERDE_CLARO);
        $pdf->rect(self::MX, $y, 3, 18, self::VERDE);
        $pdf->texto(self::MX + 10, $y + 12.5, mb_strtoupper($titulo), 9, true, self::NEGRO);
        return $y + 26;
    }

    /** Dos pares etiqueta/valor por fila (o uno si $columnas = 1). */
    private static function pares(Pdf $pdf, float $y, float $ancho, array $pares, int $columnas = 2): float
    {
        $pares = array_values($pares);
        $colW = $ancho / $columnas;
        for ($i = 0; $i < count($pares); $i += $columnas) {
            $alto = 0;
            for ($c = 0; $c < $columnas && isset($pares[$i + $c]); $c++) {
                $n = count($pdf->lineas((string) $pares[$i + $c][1], $colW - 8, 9.5));
                $alto = max($alto, $n * 9.5 * 1.3 + 12);
            }
            $y = self::espacio($pdf, $y, $alto + 4);
            for ($c = 0; $c < $columnas && isset($pares[$i + $c]); $c++) {
                $x = self::MX + $c * $colW;
                $pdf->texto($x, $y + 7, $pares[$i + $c][0], 7.5, true, self::GRIS);
                $pdf->parrafo($x, $y + 8, $colW - 8, (string) $pares[$i + $c][1], 9.5);
            }
            $y += $alto;
        }
        return $y;
    }

    private static function tabla(Pdf $pdf, float $y, float $ancho, array $cab, array $prop, array $filas): float
    {
        $y = self::espacio($pdf, $y, 40);
        $anchos = array_map(fn ($p) => $p * $ancho, $prop);
        $dibujarCab = function (float $y) use ($pdf, $cab, $anchos, $ancho): float {
            $pdf->rect(self::MX, $y, $ancho, 16, self::NEGRO);
            $x = self::MX;
            foreach ($cab as $i => $t) {
                $pdf->texto($x + 5, $y + 11, $t, 8, true, [255, 255, 255]);
                $x += $anchos[$i];
            }
            return $y + 16;
        };
        $y = $dibujarCab($y);
        foreach ($filas as $k => $fila) {
            $alto = 0;
            foreach ($fila as $i => $celda) {
                $alto = max($alto, count($pdf->lineas($celda, $anchos[$i] - 10, 8.5)) * 8.5 * 1.3 + 7);
            }
            if ($y + $alto > 790) {
                $pdf->nuevaPagina();
                $y = $dibujarCab(40.0);
            }
            if ($k % 2 === 1) { $pdf->rect(self::MX, $y, $ancho, $alto, [247, 250, 248]); }
            $x = self::MX;
            foreach ($fila as $i => $celda) {
                $pdf->parrafo($x + 5, $y + 2.5, $anchos[$i] - 10, $celda, 8.5, false);
                $x += $anchos[$i];
            }
            $pdf->linea(self::MX, $y + $alto, self::MX + $ancho, $y + $alto, [220, 228, 223], 0.4);
            $y += $alto;
        }
        return $y + 2;
    }
}
