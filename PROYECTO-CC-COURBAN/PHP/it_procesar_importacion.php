<?php
require_once 'auth.php';
require_role(['Administrador','Técnico']);
require_once 'db_connection.php';
require_once 'it_config.php';

function it_find_autoload(): ?string {
    $paths = [
        __DIR__ . '/../vendor/autoload.php',
        __DIR__ . '/vendor/autoload.php',
        __DIR__ . '/../libs/PhpSpreadsheet/vendor/autoload.php',
        __DIR__ . '/../libs/phpspreadsheet/vendor/autoload.php',
        __DIR__ . '/../composer/vendor/autoload.php'
    ];
    foreach ($paths as $p) {
        if (file_exists($p)) return $p;
    }
    return null;
}

$autoload = it_find_autoload();
if (!$autoload) {
    $msg = 'No se encontró PhpSpreadsheet. Instala la librería con Composer en la raíz del proyecto: composer require phpoffice/phpspreadsheet';
    header('Location: it_importar_excel.php?err=' . urlencode($msg));
    exit;
}
require_once $autoload;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

function it_norm_text($v): string {
    $v = trim((string)$v);
    $v = preg_replace('/\s+/u', ' ', $v);
    return $v;
}

function it_header_key(string $v): string {
    $v = mb_strtolower(it_norm_text($v), 'UTF-8');
    $v = str_replace(['á','é','í','ó','ú','ü','ñ'], ['a','e','i','o','u','u','n'], $v);
    $v = preg_replace('/[^a-z0-9]+/u', '', $v);
    return $v;
}

function it_is_sensitive_name(string $campo): bool {
    $k = it_header_key($campo);
    $sensibles = ['clave','pass','password','contrasena','contraseñared','contrasenared','token','secret','usuario'];
    foreach ($sensibles as $s) {
        $sk = it_header_key($s);
        if ($sk !== '' && str_contains($k, $sk)) return true;
    }
    return false;
}

function it_tipo_dato_para_campo(string $campo): string {
    $k = it_header_key($campo);
    if (it_is_sensitive_name($campo)) return 'password';
    if (str_contains($k, 'fecha')) return 'fecha';
    if (in_array($k, ['no','num','numero','cantidad'], true)) return 'numero';
    return 'texto';
}


function it_get_cell($sheet, int $col, int $row) {
    // Compatibilidad con versiones nuevas de PhpSpreadsheet donde
    // getCellByColumnAndRow() ya no está disponible.
    $coordinate = Coordinate::stringFromColumnIndex($col) . $row;
    return $sheet->getCell($coordinate);
}

function it_cell_to_text($cell): string {
    if ($cell === null) return '';
    try {
        $value = $cell->getCalculatedValue();
    } catch (Throwable $e) {
        $value = $cell->getValue();
    }

    if ($value === null) return '';

    if (is_numeric($value) && ExcelDate::isDateTime($cell)) {
        try {
            return ExcelDate::excelToDateTimeObject($value)->format('Y-m-d');
        } catch (Throwable $e) {
            return (string)$value;
        }
    }

    if (is_bool($value)) return $value ? 'Sí' : 'No';
    return it_norm_text((string)$value);
}

function it_detect_header_row($sheet): int {
    $highestRow = min(30, $sheet->getHighestDataRow());
    $highestColIndex = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
    $bestRow = 1;
    $bestScore = -1;

    $known = ['no','descripcion','descripción','usuario','clave','direccion ip','dirección ip','dispositivo','ip','fabricante','dirección mac','ubicación física','ubicacion fisica','pass','persona encargada','marca','modelo','no. user','no. sim','no. serial','estado'];

    for ($r = 1; $r <= $highestRow; $r++) {
        $nonEmpty = 0;
        $hits = 0;
        for ($c = 1; $c <= $highestColIndex; $c++) {
            $txt = it_cell_to_text(it_get_cell($sheet, $c, $r));
            if ($txt === '') continue;
            $nonEmpty++;
            $key = it_header_key($txt);
            foreach ($known as $k) {
                if ($key === it_header_key($k)) { $hits++; break; }
            }
        }
        $score = ($hits * 10) + $nonEmpty;
        if ($nonEmpty >= 2 && $score > $bestScore) {
            $bestScore = $score;
            $bestRow = $r;
        }
    }
    return $bestRow;
}

function it_read_sheet_data($sheet): array {
    $headerRow = it_detect_header_row($sheet);
    $highestRow = $sheet->getHighestDataRow();
    $highestColIndex = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

    $headers = [];
    $seen = [];
    for ($c = 1; $c <= $highestColIndex; $c++) {
        $name = it_cell_to_text(it_get_cell($sheet, $c, $headerRow));
        if ($name === '') $name = 'Columna_' . $c;
        $base = $name;
        $n = 2;
        while (isset($seen[it_header_key($name)])) {
            $name = $base . '_' . $n;
            $n++;
        }
        $seen[it_header_key($name)] = true;
        $headers[$c] = $name;
    }

    // Detectar columnas con algún dato real debajo del encabezado.
    $colsWithData = [];
    for ($c = 1; $c <= $highestColIndex; $c++) $colsWithData[$c] = false;

    $rows = [];
    for ($r = $headerRow + 1; $r <= $highestRow; $r++) {
        $row = [];
        $nonEmpty = 0;
        for ($c = 1; $c <= $highestColIndex; $c++) {
            $value = it_cell_to_text(it_get_cell($sheet, $c, $r));
            $row[$headers[$c]] = $value;
            if ($value !== '') {
                $nonEmpty++;
                $colsWithData[$c] = true;
            }
        }
        if ($nonEmpty >= 1) $rows[] = $row;
    }

    // Quitar columnas completamente vacías o columnas generadas sin encabezado real y sin datos.
    $finalHeaders = [];
    foreach ($headers as $c => $h) {
        if (!$colsWithData[$c] && str_starts_with($h, 'Columna_')) continue;
        $finalHeaders[] = $h;
    }

    $cleanRows = [];
    foreach ($rows as $row) {
        $clean = [];
        $nonEmpty = 0;
        foreach ($finalHeaders as $h) {
            $clean[$h] = $row[$h] ?? '';
            if ($clean[$h] !== '') $nonEmpty++;
        }
        if ($nonEmpty >= 1) $cleanRows[] = $clean;
    }

    return [
        'header_row' => $headerRow,
        'headers' => $finalHeaders,
        'rows' => $cleanRows,
    ];
}

function it_get_or_create_modulo(mysqli $conn, string $nombreModulo): int {
    $stmt = $conn->prepare("SELECT id_modulo FROM it_modulos WHERE nombre_modulo=? LIMIT 1");
    $stmt->bind_param('s', $nombreModulo);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($res) return (int)$res['id_modulo'];

    $desc = 'Módulo creado automáticamente desde importación de Excel.';
    $stmt = $conn->prepare("INSERT INTO it_modulos (nombre_modulo, descripcion, estado) VALUES (?, ?, 'ACTIVO')");
    $stmt->bind_param('ss', $nombreModulo, $desc);
    $stmt->execute();
    $id = $stmt->insert_id;
    $stmt->close();
    return (int)$id;
}

function it_get_or_create_campo(mysqli $conn, int $moduloId, string $campo, int $orden): array {
    $stmt = $conn->prepare("SELECT id_campo_modulo, es_sensible FROM it_modulo_campos WHERE modulo_id=? AND nombre_campo=? LIMIT 1");
    $stmt->bind_param('is', $moduloId, $campo);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($res) return ['id' => (int)$res['id_campo_modulo'], 'es_sensible' => (int)$res['es_sensible']];

    $tipo = it_tipo_dato_para_campo($campo);
    $sensible = it_is_sensitive_name($campo) ? 1 : 0;
    $stmt = $conn->prepare("INSERT INTO it_modulo_campos (modulo_id, nombre_campo, tipo_dato, orden, requerido, es_sensible, estado) VALUES (?, ?, ?, ?, 0, ?, 'ACTIVO')");
    $stmt->bind_param('issii', $moduloId, $campo, $tipo, $orden, $sensible);
    $stmt->execute();
    $id = $stmt->insert_id;
    $stmt->close();
    return ['id' => (int)$id, 'es_sensible' => $sensible];
}

function it_guess_title(array $row): string {
    $priority = ['DESCRIPCION','DESCRIPCIÓN','DISPOSITIVO','Persona encargada','Marca','Modelo','No. Serial','IP','DIRECCION IP','Dirección IP'];
    foreach ($priority as $p) {
        foreach ($row as $k => $v) {
            if (it_header_key($k) === it_header_key($p) && trim((string)$v) !== '') {
                return mb_substr(trim((string)$v), 0, 180, 'UTF-8');
            }
        }
    }
    foreach ($row as $v) {
        if (trim((string)$v) !== '') return mb_substr(trim((string)$v), 0, 180, 'UTF-8');
    }
    return 'Registro importado';
}

function it_guess_estado(array $row): string {
    foreach ($row as $k => $v) {
        if (it_header_key($k) === 'estado') {
            $t = mb_strtolower(trim((string)$v), 'UTF-8');
            if ($t !== '' && (str_contains($t, 'inactivo') || str_contains($t, 'baja') || str_contains($t, 'no activo'))) return 'INACTIVO';
        }
    }
    return 'ACTIVO';
}

function it_import_data(mysqli $conn, array $workbookData, int $clienteId): array {
    $totalSheets = 0; $totalRows = 0; $imported = 0; $errors = [];
    $usuarioId = (int)($_SESSION['user_id'] ?? 0);

    $conn->begin_transaction();
    try {
        foreach ($workbookData as $sheetName => $data) {
            $headers = $data['headers'];
            $rows = $data['rows'];
            if (!$headers || !$rows) continue;

            $totalSheets++;
            $moduloId = it_get_or_create_modulo($conn, $sheetName);
            $campoInfo = [];
            $orden = 1;
            foreach ($headers as $h) {
                $campoInfo[$h] = it_get_or_create_campo($conn, $moduloId, $h, $orden++);
            }

            foreach ($rows as $idx => $row) {
                $totalRows++;
                $titulo = it_guess_title($row);
                $estado = it_guess_estado($row);
                $clienteSql = $clienteId > 0 ? $clienteId : null;

                $stmt = $conn->prepare("INSERT INTO it_registros (modulo_id, cliente_id, titulo, estado) VALUES (?, ?, ?, ?)");
                $stmt->bind_param('iiss', $moduloId, $clienteSql, $titulo, $estado);
                if (!$stmt->execute()) {
                    $errors[] = "Hoja $sheetName fila " . ($idx + 1) . ': ' . $stmt->error;
                    $stmt->close();
                    continue;
                }
                $registroId = $stmt->insert_id;
                $stmt->close();

                foreach ($headers as $h) {
                    $value = $row[$h] ?? '';
                    $info = $campoInfo[$h];
                    $stored = $info['es_sensible'] ? it_encrypt_value($value) : $value;
                    $stmt = $conn->prepare("INSERT INTO it_registro_campos (registro_id, campo_modulo_id, nombre_campo, valor_campo, es_sensible) VALUES (?, ?, ?, ?, ?)");
                    $stmt->bind_param('iissi', $registroId, $info['id'], $h, $stored, $info['es_sensible']);
                    $stmt->execute();
                    $stmt->close();
                }
                $imported++;
            }
        }
        it_log($conn, 'IMPORTAR_EXCEL_IT', "Importación de Listados IT. Hojas: $totalSheets, filas: $totalRows, registros: $imported", 'it_registros');
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        $errors[] = $e->getMessage();
    }
    return ['sheets' => $totalSheets, 'rows' => $totalRows, 'imported' => $imported, 'errors' => $errors];
}

function it_load_workbook_data(string $path): array {
    $reader = IOFactory::createReaderForFile($path);
    $reader->setReadDataOnly(true);
    $spreadsheet = $reader->load($path);
    $data = [];
    foreach ($spreadsheet->getWorksheetIterator() as $sheet) {
        $name = it_norm_text($sheet->getTitle());
        if ($name === '') continue;
        $sheetData = it_read_sheet_data($sheet);
        $data[$name] = $sheetData;
    }
    $spreadsheet->disconnectWorksheets();
    return $data;
}

$accion = $_POST['accion'] ?? '';
$clienteId = (int)($_POST['cliente_id'] ?? ($_SESSION['it_import_cliente_id'] ?? 0));

if ($accion === 'preview') {
    if (empty($_FILES['archivo_excel']['tmp_name']) || $_FILES['archivo_excel']['error'] !== UPLOAD_ERR_OK) {
        header('Location: it_importar_excel.php?err=' . urlencode('No se pudo subir el archivo Excel.'));
        exit;
    }

    $ext = strtolower(pathinfo($_FILES['archivo_excel']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['xlsx','xls'], true)) {
        header('Location: it_importar_excel.php?err=' . urlencode('El archivo debe ser .xlsx o .xls.'));
        exit;
    }

    $uploadDir = __DIR__ . '/../uploads/importaciones_it';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0775, true);
    $safeName = preg_replace('/[^a-zA-Z0-9_\.\-]+/', '_', $_FILES['archivo_excel']['name']);
    $dest = $uploadDir . '/' . date('Ymd_His') . '_' . session_id() . '_' . $safeName;
    if (!move_uploaded_file($_FILES['archivo_excel']['tmp_name'], $dest)) {
        header('Location: it_importar_excel.php?err=' . urlencode('No se pudo guardar temporalmente el archivo.'));
        exit;
    }

    $_SESSION['it_import_file'] = $dest;
    $_SESSION['it_import_cliente_id'] = $clienteId;

    try {
        $workbookData = it_load_workbook_data($dest);
    } catch (Throwable $e) {
        header('Location: it_importar_excel.php?err=' . urlencode('Error leyendo el Excel: ' . $e->getMessage()));
        exit;
    }

    $title = 'Vista previa de importación IT';
    $subtitle = 'Revisión previa antes de guardar en la base de datos';
    require_once 'layout_top.php';
    ?>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
      <div>
        <h5 class="mb-0" style="color:#0a4fa3;font-weight:800;">Vista previa de importación</h5>
        <div class="hint">Archivo: <?php echo it_h($_FILES['archivo_excel']['name']); ?></div>
      </div>
      <a class="btn btn-outline-secondary" href="it_importar_excel.php">Subir otro archivo</a>
    </div>

    <div class="alert alert-info py-2">
      Revisa las pestañas detectadas. Los valores sensibles se muestran ocultos en esta vista previa.
    </div>

    <?php foreach ($workbookData as $sheetName => $data): ?>
      <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <div>
              <div class="fw-bold" style="color:#0a4fa3;"><?php echo it_h($sheetName); ?></div>
              <div class="hint">Encabezado detectado en fila <?php echo (int)$data['header_row']; ?> · Columnas: <?php echo count($data['headers']); ?> · Filas con datos: <?php echo count($data['rows']); ?></div>
            </div>
          </div>
          <?php if (empty($data['headers']) || empty($data['rows'])): ?>
            <div class="alert alert-warning py-2 mb-0">No se detectaron filas útiles en esta pestaña.</div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-sm table-bordered align-middle mb-0">
                <thead>
                  <tr>
                    <?php foreach ($data['headers'] as $h): ?>
                      <th><?php echo it_h($h); ?><?php if (it_is_sensitive_name($h)): ?> <span class="badge bg-warning text-dark">sensible</span><?php endif; ?></th>
                    <?php endforeach; ?>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach (array_slice($data['rows'], 0, 5) as $row): ?>
                    <tr>
                      <?php foreach ($data['headers'] as $h): ?>
                        <td><?php echo it_h(it_is_sensitive_name($h) && ($row[$h] ?? '') !== '' ? '********' : ($row[$h] ?? '')); ?></td>
                      <?php endforeach; ?>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>

    <form action="it_procesar_importacion.php" method="post" class="d-flex gap-2 flex-wrap">
      <input type="hidden" name="accion" value="importar">
      <button type="submit" class="btn btn-primary" onclick="return confirm('¿Confirmas importar estos datos al módulo Listados IT?');">Confirmar importación</button>
      <a class="btn btn-outline-secondary" href="it_importar_excel.php">Cancelar</a>
    </form>

    <?php require_once 'layout_bottom.php';
    exit;
}

if ($accion === 'importar') {
    $file = $_SESSION['it_import_file'] ?? '';
    if (!$file || !file_exists($file)) {
        header('Location: it_importar_excel.php?err=' . urlencode('No se encontró el archivo temporal. Sube el Excel nuevamente.'));
        exit;
    }

    try {
        $workbookData = it_load_workbook_data($file);
        $result = it_import_data($conn, $workbookData, $clienteId);
    } catch (Throwable $e) {
        header('Location: it_importar_excel.php?err=' . urlencode('Error importando el Excel: ' . $e->getMessage()));
        exit;
    }

    unset($_SESSION['it_import_file'], $_SESSION['it_import_cliente_id']);
    $msg = "Importación finalizada. Hojas: {$result['sheets']}, filas leídas: {$result['rows']}, registros guardados: {$result['imported']}.";
    if (!empty($result['errors'])) $msg .= ' Algunas filas tuvieron error.';
    header('Location: it_modulos.php?ok=' . urlencode($msg));
    exit;
}

header('Location: it_importar_excel.php?err=' . urlencode('Acción no válida.'));
exit;
