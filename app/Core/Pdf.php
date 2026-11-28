<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Generador mínimo de PDF (fuentes estándar Helvetica, codificación
 * WinAnsi). No usa bibliotecas externas: escribe directamente los objetos
 * del formato PDF 1.4. Las coordenadas se miden en puntos desde la esquina
 * superior izquierda de la página A4.
 */
final class Pdf
{
    public const W = 595.28;
    public const H = 841.89;

    private array $pages = [];
    private string $cur = '';
    /** @var array<string, array{ancho:int, alto:int, datos:string}> imágenes RGB de 8 bits comprimidas con zlib, por nombre */
    private array $imagenes = [];
    /** @var callable|null */
    private $pie = null;

    private const REG = [32=>278,33=>278,34=>355,35=>556,36=>556,37=>889,38=>667,39=>191,40=>333,41=>333,42=>389,43=>584,44=>278,45=>333,46=>278,47=>278,
        48=>556,49=>556,50=>556,51=>556,52=>556,53=>556,54=>556,55=>556,56=>556,57=>556,58=>278,59=>278,60=>584,61=>584,62=>584,63=>556,64=>1015,
        65=>667,66=>667,67=>722,68=>722,69=>667,70=>611,71=>778,72=>722,73=>278,74=>500,75=>667,76=>556,77=>833,78=>722,79=>778,80=>667,81=>778,
        82=>722,83=>667,84=>611,85=>722,86=>667,87=>944,88=>667,89=>667,90=>611,91=>278,92=>278,93=>278,94=>469,95=>556,96=>333,
        97=>556,98=>556,99=>500,100=>556,101=>556,102=>278,103=>556,104=>556,105=>222,106=>222,107=>500,108=>222,109=>833,110=>556,111=>556,112=>556,
        113=>556,114=>333,115=>500,116=>278,117=>556,118=>500,119=>722,120=>500,121=>500,122=>500,123=>334,124=>260,125=>334,126=>584];
    private const BOLD = [32=>278,33=>333,34=>474,35=>556,36=>556,37=>889,38=>722,39=>238,40=>333,41=>333,42=>389,43=>584,44=>278,45=>333,46=>278,47=>278,
        48=>556,49=>556,50=>556,51=>556,52=>556,53=>556,54=>556,55=>556,56=>556,57=>556,58=>333,59=>333,60=>584,61=>584,62=>584,63=>611,64=>975,
        65=>722,66=>722,67=>722,68=>722,69=>667,70=>611,71=>778,72=>722,73=>278,74=>556,75=>722,76=>611,77=>833,78=>722,79=>778,80=>667,81=>778,
        82=>722,83=>667,84=>611,85=>722,86=>667,87=>944,88=>667,89=>667,90=>611,91=>333,92=>278,93=>333,94=>584,95=>556,96=>333,
        97=>556,98=>611,99=>556,100=>611,101=>556,102=>333,103=>611,104=>611,105=>278,106=>278,107=>556,108=>278,109=>889,110=>611,111=>611,112=>611,
        113=>611,114=>389,115=>556,116=>333,117=>611,118=>556,119=>778,120=>556,121=>556,122=>500,123=>389,124=>280,125=>389,126=>584];

    public function __construct()
    {
    }

    public function conPie(callable $fn): void
    {
        $this->pie = $fn;
    }

    public function nuevaPagina(): void
    {
        $this->pages[] = $this->cur;
        $this->cur = '';
    }

    public function paginaActual(): int
    {
        return count($this->pages) + 1;
    }

    private static function latin1(string $s): string
    {
        $s = str_replace(["\u{2013}", "\u{2014}", "\u{2192}", "\u{00A0}"], ['-', '-', '->', ' '], $s);
        return mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
    }

    private static function esc(string $s): string
    {
        return str_replace(['\\', '(', ')', "\r"], ['\\\\', '\\(', '\\)', ''], $s);
    }

    private static function color(array $c): string
    {
        return sprintf('%.3F %.3F %.3F', $c[0] / 255, $c[1] / 255, $c[2] / 255);
    }

    public function ancho(string $s, float $size, bool $bold = false): float
    {
        $t = self::latin1($s);
        $tabla = $bold ? self::BOLD : self::REG;
        $w = 0;
        for ($i = 0, $n = strlen($t); $i < $n; $i++) {
            $c = ord($t[$i]);
            if (isset($tabla[$c])) { $w += $tabla[$c]; continue; }
            $w += match (true) {
                in_array($c, [0xE0,0xE1,0xE2,0xE3,0xE4], true) => $tabla[97],
                in_array($c, [0xE8,0xE9,0xEA,0xEB], true) => $tabla[101],
                in_array($c, [0xEC,0xED,0xEE,0xEF], true) => $tabla[105],
                in_array($c, [0xF2,0xF3,0xF4,0xF5,0xF6], true) => $tabla[111],
                in_array($c, [0xF9,0xFA,0xFB,0xFC], true) => $tabla[117],
                $c === 0xF1 => $tabla[110],
                in_array($c, [0xC0,0xC1,0xC2,0xC3,0xC4], true) => $tabla[65],
                in_array($c, [0xC8,0xC9,0xCA,0xCB], true) => $tabla[69],
                in_array($c, [0xCC,0xCD,0xCE,0xCF], true) => $tabla[73],
                in_array($c, [0xD2,0xD3,0xD4,0xD5,0xD6], true) => $tabla[79],
                in_array($c, [0xD9,0xDA,0xDB,0xDC], true) => $tabla[85],
                $c === 0xD1 => $tabla[78],
                $c === 0xB3, $c === 0xB2 => 333,
                $c === 0xBF, $c === 0xA1 => 556,
                default => 556,
            };
        }
        return $w * $size / 1000;
    }

    /** Divide el texto en líneas que caben en $w puntos. */
    public function lineas(string $s, float $w, float $size, bool $bold = false): array
    {
        $out = [];
        foreach (preg_split('/\R/', $s) as $parrafo) {
            $linea = '';
            foreach (preg_split('/\s+/', $parrafo, -1, PREG_SPLIT_NO_EMPTY) as $pal) {
                $prueba = $linea === '' ? $pal : $linea . ' ' . $pal;
                if ($this->ancho($prueba, $size, $bold) <= $w) { $linea = $prueba; continue; }
                if ($linea !== '') { $out[] = $linea; }
                // palabra más larga que la línea: se parte por caracteres
                while ($this->ancho($pal, $size, $bold) > $w && mb_strlen($pal) > 1) {
                    $k = mb_strlen($pal);
                    while ($k > 1 && $this->ancho(mb_substr($pal, 0, $k), $size, $bold) > $w) { $k--; }
                    $out[] = mb_substr($pal, 0, $k);
                    $pal = mb_substr($pal, $k);
                }
                $linea = $pal;
            }
            $out[] = $linea;
        }
        return $out ?: [''];
    }

    public function texto(float $x, float $y, string $s, float $size = 10, bool $bold = false, array $rgb = [30, 30, 30]): void
    {
        $this->cur .= sprintf(
            "BT /%s %.2F Tf %s rg %.2F %.2F Td (%s) Tj ET\n",
            $bold ? 'F2' : 'F1', $size, self::color($rgb), $x, self::H - $y, self::esc(self::latin1($s))
        );
    }

    /** Escribe un párrafo con ajuste de línea y devuelve la nueva posición vertical. */
    public function parrafo(float $x, float $y, float $w, string $s, float $size = 10, bool $bold = false, array $rgb = [30, 30, 30], float $interlineado = 1.3): float
    {
        foreach ($this->lineas($s, $w, $size, $bold) as $l) {
            $this->texto($x, $y + $size, $l, $size, $bold, $rgb);
            $y += $size * $interlineado;
        }
        return $y;
    }

    public function rect(float $x, float $y, float $w, float $h, ?array $relleno = null, ?array $borde = null, float $grosor = 0.5): void
    {
        $op = '';
        if ($relleno) { $op .= self::color($relleno) . ' rg '; }
        if ($borde) { $op .= self::color($borde) . " RG $grosor w "; }
        $paint = $relleno && $borde ? 'B' : ($relleno ? 'f' : 'S');
        $this->cur .= sprintf("%s%.2F %.2F %.2F %.2F re %s\n", $op, $x, self::H - $y - $h, $w, $h, $paint);
    }

    public function linea(float $x1, float $y1, float $x2, float $y2, array $rgb = [200, 200, 200], float $grosor = 0.5): void
    {
        $this->cur .= sprintf("%s RG %.2F w %.2F %.2F m %.2F %.2F l S\n", self::color($rgb), $grosor, $x1, self::H - $y1, $x2, self::H - $y2);
    }

    /**
     * Dibuja una imagen RGB (8 bits por canal, datos comprimidos con zlib) en el
     * rectángulo indicado. Se incrusta una sola vez aunque se dibuje varias veces.
     *
     * @param array{ancho:int, alto:int, datos:string} $img
     */
    public function imagen(string $nombre, array $img, float $x, float $y, float $w, float $h): void
    {
        $this->imagenes[$nombre] ??= $img;
        $this->cur .= sprintf("q %.2F 0 0 %.2F %.2F %.2F cm /%s Do Q\n", $w, $h, $x, self::H - $y - $h, $nombre);
    }

    public function salida(): string
    {
        $paginas = [...$this->pages, $this->cur];
        $total = count($paginas);
        $objs = [];
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        // El pie puede dibujar imágenes, así que se compone antes de numerar los objetos.
        foreach ($paginas as $i => $c) {
            if ($this->pie) {
                $guardado = $this->cur;
                $this->cur = '';
                ($this->pie)($this, $i + 1, $total);
                $paginas[$i] = $c . $this->cur;
                $this->cur = $guardado;
            }
        }
        $n = 5;
        $xobj = '';
        foreach ($this->imagenes as $nombre => $img) {
            $id = $n++;
            $xobj .= "/$nombre $id 0 R ";
            $objs[$id] = ['stream' => $img['datos'], 'dict' => sprintf('/Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /FlateDecode', $img['ancho'], $img['alto'])];
        }
        $recursos = '/Font << /F1 3 0 R /F2 4 0 R >>' . ($xobj !== '' ? ' /XObject << ' . $xobj . '>>' : '');
        foreach ($paginas as $c) {
            $idPag = $n++;
            $idCont = $n++;
            $kids[] = "$idPag 0 R";
            $objs[$idPag] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << %s >> /Contents %d 0 R >>', self::W, self::H, $recursos, $idCont);
            $objs[$idCont] = ['stream' => $c];
        }
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $total . ' >>';
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        ksort($objs);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offs = [];
        foreach ($objs as $id => $o) {
            $offs[$id] = strlen($pdf);
            if (is_array($o)) {
                $pdf .= "$id 0 obj\n<< " . ($o['dict'] ?? '') . ' /Length ' . strlen($o['stream']) . " >>\nstream\n" . $o['stream'] . "\nendstream\nendobj\n";
            } else {
                $pdf .= "$id 0 obj\n$o\nendobj\n";
            }
        }
        $xref = strlen($pdf);
        $max = max(array_keys($objs));
        $pdf .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offs[$i] ?? 0);
        }
        $pdf .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
        return $pdf;
    }
}
