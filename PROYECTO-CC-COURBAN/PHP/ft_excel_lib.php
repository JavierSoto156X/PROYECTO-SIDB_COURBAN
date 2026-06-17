<?php
// Funciones auxiliares para importar fichas técnicas desde Excel.
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

function ft_autoload(): void {
    $paths = [
        __DIR__ . '/../vendor/autoload.php',
        __DIR__ . '/../../vendor/autoload.php',
        dirname(__DIR__) . '/vendor/autoload.php',
        dirname(__DIR__, 2) . '/vendor/autoload.php',
    ];
    foreach ($paths as $p) {
        if (file_exists($p)) { require_once $p; return; }
    }
    throw new Exception('No se encontró vendor/autoload.php. Instala PhpSpreadsheet con Composer en la raíz del proyecto.');
}

function ft_norm($s): string {
    $s = trim((string)$s);
    $s = str_replace(["\r", "\n", "\t"], ' ', $s);
    $s = preg_replace('/\s+/u', ' ', $s);
    $s2 = mb_strtolower($s, 'UTF-8');
    $map = ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n'];
    $s2 = strtr($s2, $map);
    $s2 = preg_replace('/[^a-z0-9]+/u', ' ', $s2);
    return trim(preg_replace('/\s+/u', ' ', $s2));
}

function ft_cell_text($cell): string {
    if ($cell === null) return '';
    $v = $cell->getValue();
    if ($v instanceof \DateTimeInterface) return $v->format('Y-m-d');
    if (is_float($v) || is_int($v)) {
        if (\PhpOffice\PhpSpreadsheet\Shared\Date::isDateTime($cell)) {
            try { return ExcelDate::excelToDateTimeObject($v)->format('Y-m-d'); } catch(Exception $e) {}
        }
    }
    return trim((string)$cell->getFormattedValue());
}

function ft_date_sql_from_cell($cell): ?string {
    if ($cell === null) return null;
    $v = $cell->getValue();
    if ($v instanceof \DateTimeInterface) return $v->format('Y-m-d');
    if ((is_float($v) || is_int($v)) && ExcelDate::isDateTime($cell)) {
        try { return ExcelDate::excelToDateTimeObject($v)->format('Y-m-d'); } catch(Exception $e) {}
    }
    $txt = trim((string)$cell->getFormattedValue());
    if ($txt === '') return null;
    $txt = str_replace('/', '-', $txt);
    $ts = strtotime($txt);
    return $ts ? date('Y-m-d', $ts) : null;
}

function ft_date_time_sql_from_text(?string $txt): ?string {
    $txt = trim((string)$txt);
    if ($txt === '' || ft_norm($txt) === 'n d' || ft_norm($txt) === 'n a') return null;
    $txt = str_replace('/', '-', $txt);
    $ts = strtotime($txt);
    return $ts ? date('Y-m-d 00:00:00', $ts) : null;
}

function ft_get_cell($sheet, int $col, int $row) {
    $coord = Coordinate::stringFromColumnIndex($col) . $row;
    return $sheet->getCell($coord);
}

function ft_row_values($sheet, int $row, int $maxCol): array {
    $out = [];
    for ($c=1; $c <= $maxCol; $c++) $out[$c] = ft_cell_text(ft_get_cell($sheet, $c, $row));
    return $out;
}

function ft_row_text(array $row): string {
    return trim(implode(' | ', array_values(array_filter($row, fn($v) => trim((string)$v) !== ''))));
}

function ft_is_ficha_title(array $row): bool {
    $text = mb_strtoupper(ft_row_text($row), 'UTF-8');
    return (strpos($text, 'FICHA') !== false && strpos($text, 'TECN') !== false);
}

function ft_extract_title(array $row): string {
    foreach ($row as $v) {
        $u = mb_strtoupper(trim((string)$v), 'UTF-8');
        if (strpos($u, 'FICHA') !== false && strpos($u, 'TECN') !== false) return trim((string)$v);
    }
    return substr(ft_row_text($row), 0, 220);
}


function ft_extract_nombre_dispositivo(string $titulo, string $sheetName = ''): string {
    $nombre = trim($titulo);
    // Quita las frases generales para dejar visible el identificador real: NVR Interior F1-F3, DVR Parqueo, etc.
    $nombre = preg_replace('/ficha\s+t[eé]cnica/iu', '', $nombre);
    $nombre = preg_replace('/\b(cctv|audio|wifi[-\s]?free|wi[-\s]?fi|v[-\s]?count\'?s?|parqueo)\b/iu', '', $nombre);
    $nombre = trim(preg_replace('/\s+/u', ' ', $nombre));
    $nombre = trim($nombre, " -_/\\|:.\t\n\r\x0B");

    if ($nombre === '') {
        $nombre = trim($titulo);
    }

    // Si el título quedó demasiado genérico, usa el título completo como respaldo.
    if (ft_norm($nombre) === 'ficha tecnica' || ft_norm($nombre) === ft_norm($sheetName)) {
        $nombre = trim($titulo);
    }

    return mb_substr($nombre, 0, 180, 'UTF-8');
}

function ft_category_name_from_sheet(string $sheet): string {
    $n = ft_norm($sheet);
    if (strpos($n, 'v count') !== false || strpos($n, 'vcount') !== false) return 'V-COUNT';
    if (strpos($n, 'cctv') !== false) return 'CCTV';
    if (strpos($n, 'audio') !== false) return 'Audio/Video';
    if (strpos($n, 'wifi') !== false || strpos($n, 'wi fi') !== false) return 'Wifi-Free';
    if (strpos($n, 'parqueo') !== false) return 'Otros';
    return 'Otros';
}

function ft_should_skip_sheet(string $sheet): bool {
    $n = ft_norm($sheet);
    return strpos($n, 'general') !== false || strpos($n, 'cuadro') !== false || strpos($n, 'resumen') !== false;
}

function ft_header_canonical(string $header): ?string {
    $n = ft_norm($header);
    if ($n === '') return null;
    if (in_array($n, ['canal','can cam','cam','no','n','cantidad'], true)) return 'correlativo';
    if (strpos($n, 'tipo') !== false && (strpos($n, 'camara') !== false || strpos($n, 'equipo') !== false)) return 'tipo_equipo';
    if ($n === 'descripcion' || $n === 'descripcin' || strpos($n, 'descripcion') !== false) return 'tipo_equipo';
    if ($n === 'marca') return 'marca';
    if ($n === 'modelo') return 'modelo';
    if (strpos($n, 'marca modelo') !== false) return 'marca_modelo';
    if (strpos($n, 'ip') !== false) return 'ip';
    if (strpos($n, 'especificacion') !== false || $n === 'modelo especificaciones') return 'especificaciones';
    if (strpos($n, 'serie') !== false || strpos($n, 'serial') !== false || strpos($n, 'n serial') !== false) return 'numero_serie';
    if (strpos($n, 'ubicacion') !== false) return 'ubicacion';
    if (strpos($n, 'estado') !== false) return 'estado';
    if (strpos($n, 'bitacora') !== false) return 'bitacora';
    if (strpos($n, 'fecha bitacora') !== false) return 'fecha_bitacora';
    if (strpos($n, 'pass') !== false || strpos($n, 'clave') !== false || strpos($n, 'contrasena') !== false) return 'pass';
    return 'extra_' . substr(preg_replace('/[^a-z0-9_]/', '_', str_replace(' ', '_', $n)), 0, 50);
}

function ft_is_header_row(array $row): bool {
    $canon = [];
    foreach ($row as $v) {
        $c = ft_header_canonical((string)$v);
        if ($c !== null) $canon[$c] = true;
    }
    $score = 0;
    foreach (['tipo_equipo','marca','ip','numero_serie','ubicacion','estado','bitacora','correlativo'] as $k) if (isset($canon[$k])) $score++;
    return $score >= 3 || (isset($canon['tipo_equipo']) && isset($canon['marca_modelo']));
}

function ft_build_header_map(array $row): array {
    $map = [];
    foreach ($row as $col => $name) {
        $name = trim((string)$name);
        if ($name === '') continue;
        $canon = ft_header_canonical($name);
        if ($canon !== null && !isset($map[$canon])) $map[$canon] = ['col'=>$col, 'label'=>$name];
    }
    return $map;
}

function ft_is_empty_data_row(array $row): bool {
    $non = array_filter($row, fn($v) => trim((string)$v) !== '');
    return count($non) === 0;
}

function ft_is_total_or_noise(array $row): bool {
    $txt = ft_norm(ft_row_text($row));
    if ($txt === '') return true;
    if (strpos($txt, 'total') !== false && count(array_filter($row, fn($v)=>trim((string)$v)!=='')) <= 4) return true;
    if (strpos($txt, 'porcentaje equivalente') !== false) return true;
    return false;
}

function ft_metadata_around($sheet, int $startRow, int $endRow, int $maxCol): array {
    $meta = ['fecha'=>null,'encargado'=>null,'ip'=>null,'marca_modelo'=>null];
    for ($r=$startRow; $r <= min($endRow, $sheet->getHighestRow()); $r++) {
        for ($c=1; $c <= $maxCol; $c++) {
            $cell = ft_get_cell($sheet, $c, $r);
            $val = trim(ft_cell_text($cell));
            $n = ft_norm($val);
            if ($n === '') continue;
            $next = ($c < $maxCol) ? trim(ft_cell_text(ft_get_cell($sheet, $c+1, $r))) : '';
            if ($meta['fecha'] === null && $n === 'fecha') $meta['fecha'] = ft_date_sql_from_cell(ft_get_cell($sheet, $c+1, $r));
            if ($meta['encargado'] === null && strpos($n, 'encargado') !== false) $meta['encargado'] = $next;
            if ($meta['ip'] === null && $n === 'ip') $meta['ip'] = $next;
            if ($meta['marca_modelo'] === null && (strpos($n, 'marca modelo') !== false || strpos($n, 'marca / modelo') !== false)) $meta['marca_modelo'] = $next;
        }
    }
    return $meta;
}

function ft_clean_serial(?string $s): ?string {
    $s = trim((string)$s);
    if ($s === '') return null;
    $n = ft_norm($s);
    if (in_array($n, ['n a','n d','na','nd','s n','sin serie','sin serial','n a n a'], true)) return null;
    return mb_substr($s, 0, 100, 'UTF-8');
}

function ft_limit(?string $s, int $len): ?string {
    $s = trim((string)$s);
    if ($s === '') return null;
    return mb_substr($s, 0, $len, 'UTF-8');
}

function ft_value_by(array $row, array $map, string $key): string {
    if (!isset($map[$key])) return '';
    $col = $map[$key]['col'];
    return trim((string)($row[$col] ?? ''));
}

function ft_parse_excel_fichas(string $filePath): array {
    ft_autoload();
    $spreadsheet = IOFactory::load($filePath);
    $result = ['fichas'=>[], 'warnings'=>[]];

    foreach ($spreadsheet->getWorksheetIterator() as $sheet) {
        $sheetName = $sheet->getTitle();
        if (ft_should_skip_sheet($sheetName)) continue;
        $maxRow = $sheet->getHighestRow();
        $maxCol = Coordinate::columnIndexFromString($sheet->getHighestColumn());
        $categoryName = ft_category_name_from_sheet($sheetName);

        $currentTitle = null;
        $currentMeta = ['fecha'=>null,'encargado'=>null,'ip'=>null,'marca_modelo'=>null];
        $r = 1;
        while ($r <= $maxRow) {
            $row = ft_row_values($sheet, $r, $maxCol);
            if (ft_is_ficha_title($row)) {
                $currentTitle = ft_extract_title($row);
                $currentMeta = ft_metadata_around($sheet, $r, min($r+8, $maxRow), $maxCol);
                $r++;
                continue;
            }
            if (ft_is_header_row($row)) {
                $headerRow = $r;
                $headerMap = ft_build_header_map($row);
                if ($currentTitle === null) {
                    $currentTitle = 'FICHA TÉCNICA ' . mb_strtoupper($sheetName, 'UTF-8');
                    $currentMeta = ft_metadata_around($sheet, max(1, $r-8), $r, $maxCol);
                }
                $ficha = [
                    'sheet' => $sheetName,
                    'category' => $categoryName,
                    'title' => $currentTitle,
                    'device_name' => ft_extract_nombre_dispositivo($currentTitle, $sheetName),
                    'meta' => $currentMeta,
                    'header_row' => $headerRow,
                    'headers' => [],
                    'rows' => []
                ];
                foreach ($headerMap as $canon => $info) $ficha['headers'][$canon] = $info['label'];

                $r++;
                while ($r <= $maxRow) {
                    $dataRow = ft_row_values($sheet, $r, $maxCol);
                    if (ft_is_ficha_title($dataRow)) break;
                    if (ft_is_header_row($dataRow)) break;
                    if (!ft_is_empty_data_row($dataRow) && !ft_is_total_or_noise($dataRow)) {
                        $tipo = ft_value_by($dataRow, $headerMap, 'tipo_equipo');
                        $marca = ft_value_by($dataRow, $headerMap, 'marca');
                        $mm = ft_value_by($dataRow, $headerMap, 'marca_modelo');
                        $ubi = ft_value_by($dataRow, $headerMap, 'ubicacion');
                        $ip = ft_value_by($dataRow, $headerMap, 'ip');
                        $serial = ft_value_by($dataRow, $headerMap, 'numero_serie');
                        if ($tipo !== '' || $marca !== '' || $mm !== '' || $ubi !== '' || $ip !== '' || $serial !== '') {
                            $raw = [];
                            foreach ($headerMap as $canon => $info) {
                                $raw[$info['label']] = $dataRow[$info['col']] ?? '';
                            }
                            $ficha['rows'][] = ['excel_row'=>$r, 'raw'=>$raw, 'data_row'=>$dataRow, 'map'=>$headerMap];
                        }
                    }
                    $r++;
                }
                if (count($ficha['rows']) > 0) $result['fichas'][] = $ficha;
                if ($r <= $maxRow) continue;
            }
            $r++;
        }
    }
    return $result;
}

function ft_detect_sensitive(string $field): int {
    $n = ft_norm($field);
    return (strpos($n, 'pass') !== false || strpos($n, 'clave') !== false || strpos($n, 'contrasena') !== false || strpos($n, 'password') !== false) ? 1 : 0;
}
