<?php
require_once 'auth.php';
require_login();
require_role(['Administrador','Técnico']);
require_once 'db_connection.php';
require_once 'ft_excel_lib.php';

function ft_get_category_id(mysqli $conn, string $name): int {
    $stmt = $conn->prepare("SELECT id_categoria FROM categorias_equipos WHERE nombre = ? LIMIT 1");
    $stmt->bind_param('s', $name);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) return (int)$row['id_categoria'];
    $activo = 1;
    $stmt = $conn->prepare("INSERT INTO categorias_equipos (nombre, activo) VALUES (?, ?)");
    $stmt->bind_param('si', $name, $activo);
    $stmt->execute();
    return (int)$conn->insert_id;
}

function ft_serial_exists(mysqli $conn, string $serial): bool {
    $stmt = $conn->prepare("SELECT id_equipo FROM equipos WHERE numero_serie = ? LIMIT 1");
    $stmt->bind_param('s', $serial);
    $stmt->execute();
    return $stmt->get_result()->num_rows > 0;
}

function ft_delete_previous_import(mysqli $conn, int $cliente_id): void {
    $ids = [];
    $stmt = $conn->prepare("SELECT id_ficha FROM fichas_tecnicas WHERE cliente_id = ?");
    $stmt->bind_param('i', $cliente_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) $ids[] = (int)$r['id_ficha'];
    if (empty($ids)) return;
    $in = implode(',', array_map('intval', $ids));
    $conn->query("DELETE fec FROM ficha_equipo_campos fec INNER JOIN equipos e ON e.id_equipo = fec.equipo_id WHERE e.ficha_id IN ($in)");
    $conn->query("DELETE FROM equipos WHERE ficha_id IN ($in)");
    $conn->query("DELETE FROM fichas_tecnicas WHERE id_ficha IN ($in)");
}

function ft_save_import(mysqli $conn, array $parsed, int $cliente_id, string $archivo, bool $replace): array {
    $conn->begin_transaction();
    try {
        if ($replace) ft_delete_previous_import($conn, $cliente_id);
        $totalFichas = 0; $totalEquipos = 0; $omitidos = 0; $errores = [];
        $categoriaCache = [];

        foreach ($parsed['fichas'] as $ficha) {
            $catName = $ficha['category'];
            if (!isset($categoriaCache[$catName])) $categoriaCache[$catName] = ft_get_category_id($conn, $catName);
            $catId = $categoriaCache[$catName];
            $titulo = ft_limit($ficha['title'], 220) ?? 'Ficha técnica';
            $nombreDispositivo = ft_limit($ficha['device_name'] ?? ft_extract_nombre_dispositivo($titulo, $ficha['sheet'] ?? ''), 180);
            $hoja = ft_limit($ficha['sheet'], 120);
            $ipP = ft_limit($ficha['meta']['ip'] ?? '', 100);
            $marcaModeloP = ft_limit($ficha['meta']['marca_modelo'] ?? '', 220);
            $fechaFicha = $ficha['meta']['fecha'] ?: null;
            $encargado = ft_limit($ficha['meta']['encargado'] ?? '', 150);
            $archivoOrigen = ft_limit($archivo, 255);

            $stmt = $conn->prepare("INSERT INTO fichas_tecnicas (cliente_id, categoria_id, titulo_ficha, nombre_dispositivo_principal, hoja_excel, ip_principal, marca_modelo_principal, fecha_ficha, encargado, archivo_origen) VALUES (?,?,?,?,?,?,?,?,?,?)");
            if (!$stmt) throw new Exception($conn->error);
            $stmt->bind_param('iissssssss', $cliente_id, $catId, $titulo, $nombreDispositivo, $hoja, $ipP, $marcaModeloP, $fechaFicha, $encargado, $archivoOrigen);
            $stmt->execute();
            $fichaId = (int)$conn->insert_id;
            $totalFichas++;

            foreach ($ficha['rows'] as $rowInfo) {
                $row = $rowInfo['data_row'];
                $map = $rowInfo['map'];
                $tipo = ft_value_by($row, $map, 'tipo_equipo');
                $marca = ft_value_by($row, $map, 'marca');
                $modelo = ft_value_by($row, $map, 'modelo');
                $marcaModelo = ft_value_by($row, $map, 'marca_modelo');
                if ($marcaModelo !== '') {
                    $parts = array_map('trim', preg_split('/\s*\/\s*/', $marcaModelo, 2));
                    if ($marca === '' && isset($parts[0])) $marca = $parts[0];
                    if ($modelo === '' && isset($parts[1])) $modelo = $parts[1];
                    if ($modelo === '' && isset($parts[0])) $modelo = $parts[0];
                }
                $espec = ft_value_by($row, $map, 'especificaciones');
                if ($modelo === '') $modelo = $espec;
                $serial = ft_clean_serial(ft_value_by($row, $map, 'numero_serie'));
                if ($serial !== null && ft_serial_exists($conn, $serial)) {
                    $omitidos++;
                    $errores[] = 'Fila Excel ' . (int)$rowInfo['excel_row'] . ': serie duplicada omitida (' . $serial . ')';
                    continue;
                }
                $ubicacion = ft_value_by($row, $map, 'ubicacion');
                $bitacora = ft_value_by($row, $map, 'bitacora');
                $estado = ft_value_by($row, $map, 'estado');
                $fechaBit = ft_date_time_sql_from_text(ft_value_by($row, $map, 'fecha_bitacora'));
                $passEquipo = ft_limit(ft_value_by($row, $map, 'pass'), 255);
                $corr = ft_limit(ft_value_by($row, $map, 'correlativo'), 50);
                $ipEquipo = ft_limit(ft_value_by($row, $map, 'ip'), 100);
                $fechaRegistro = $fechaFicha ?: date('Y-m-d');
                $estadoReg = 'ACTIVO';

                $tipo = ft_limit($tipo ?: $catName, 50);
                $marca = ft_limit($marca, 50);
                $modelo = ft_limit($modelo, 50);
                $ubicacion = ft_limit($ubicacion, 100);
                $estado = ft_limit($estado ?: 'Activo', 20);

                $stmt = $conn->prepare("INSERT INTO equipos (cliente_id, categoria_id, ficha_id, correlativo_excel, ip_equipo, tipo_equipo, marca, modelo, numero_serie, fecha_registro, ubicacion, bitacora, fecha_bitacora, pass_equipo, estado_equipo, estado_registro) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
                if (!$stmt) throw new Exception($conn->error);
                $stmt->bind_param('iiisssssssssssss', $cliente_id, $catId, $fichaId, $corr, $ipEquipo, $tipo, $marca, $modelo, $serial, $fechaRegistro, $ubicacion, $bitacora, $fechaBit, $passEquipo, $estado, $estadoReg);
                $stmt->execute();
                $equipoId = (int)$conn->insert_id;
                $totalEquipos++;

                foreach ($rowInfo['raw'] as $campo => $valor) {
                    $campo = ft_limit($campo, 120) ?? '';
                    if ($campo === '') continue;
                    $valor = trim((string)$valor);
                    $sens = ft_detect_sensitive($campo);
                    $stmtD = $conn->prepare("INSERT INTO ficha_equipo_campos (equipo_id, nombre_campo, valor_campo, es_sensible) VALUES (?,?,?,?)");
                    $stmtD->bind_param('issi', $equipoId, $campo, $valor, $sens);
                    $stmtD->execute();
                }
            }
        }

        $usuarioId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
        $obs = implode("\n", array_slice($errores, 0, 30));
        $stmtI = $conn->prepare("INSERT INTO importaciones_fichas (cliente_id, usuario_id, nombre_archivo, total_fichas, total_equipos, total_omitidos, observaciones) VALUES (?,?,?,?,?,?,?)");
        $stmtI->bind_param('iisiiis', $cliente_id, $usuarioId, $archivo, $totalFichas, $totalEquipos, $omitidos, $obs);
        $stmtI->execute();

        $conn->commit();
        return ['ok'=>true, 'fichas'=>$totalFichas, 'equipos'=>$totalEquipos, 'omitidos'=>$omitidos, 'errores'=>$errores];
    } catch (Throwable $e) {
        $conn->rollback();
        return ['ok'=>false, 'error'=>$e->getMessage()];
    }
}

$action = $_POST['action'] ?? '';
$title = 'Procesar fichas técnicas';
$subtitle = 'Vista previa e importación de Excel';
require_once __DIR__ . '/layout_top.php';

try {
    if ($action === 'preview') {
        $cliente_id = (int)($_POST['cliente_id'] ?? 0);
        if ($cliente_id <= 0) throw new Exception('Debe seleccionar un centro comercial.');
        if (empty($_FILES['archivo_excel']['tmp_name'])) throw new Exception('No se recibió archivo Excel.');
        $ext = strtolower(pathinfo($_FILES['archivo_excel']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx','xls'], true)) throw new Exception('Formato inválido. Use .xlsx o .xls.');
        $uploadDir = __DIR__ . '/uploads_fichas';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0775, true);
        $safeName = 'fichas_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $dest = $uploadDir . '/' . $safeName;
        if (!move_uploaded_file($_FILES['archivo_excel']['tmp_name'], $dest)) throw new Exception('No se pudo guardar el archivo temporal.');
        $parsed = ft_parse_excel_fichas($dest);
        $totalRows = array_sum(array_map(fn($f)=>count($f['rows']), $parsed['fichas']));
        ?>
        <div class="d-flex gap-2 mb-3"><a href="ft_importar_fichas.php" class="btn btn-outline-primary">← Volver</a></div>
        <div class="alert alert-success">Archivo leído correctamente. Se detectaron <strong><?php echo count($parsed['fichas']); ?></strong> fichas/bloques y <strong><?php echo $totalRows; ?></strong> filas de equipos.</div>
        <?php if (empty($parsed['fichas'])): ?>
          <div class="alert alert-warning">No se detectaron tablas válidas. Revisa que las hojas tengan encabezados como Canal, Tipo de cámara, Marca, IP, No. Serie, Ubicación, Estado.</div>
        <?php else: ?>
          <form method="post" action="ft_procesar_fichas.php" class="mb-3">
            <input type="hidden" name="action" value="import">
            <input type="hidden" name="cliente_id" value="<?php echo (int)$cliente_id; ?>">
            <input type="hidden" name="archivo_tmp" value="<?php echo h($safeName); ?>">
            <input type="hidden" name="archivo_original" value="<?php echo h($_FILES['archivo_excel']['name']); ?>">
            <div class="form-check mb-2">
              <input class="form-check-input" type="checkbox" value="1" id="replace" name="replace_previous">
              <label class="form-check-label" for="replace">Reemplazar fichas técnicas importadas anteriormente para este centro comercial</label>
            </div>
            <button class="btn btn-primary">Confirmar importación a SQL</button>
            <a href="ft_importar_fichas.php" class="btn btn-outline-secondary">Cancelar</a>
          </form>
          <div class="accordion" id="prevAcc">
            <?php foreach ($parsed['fichas'] as $i => $f): ?>
              <div class="accordion-item">
                <h2 class="accordion-header">
                  <button class="accordion-button <?php echo $i? 'collapsed':''; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#p<?php echo $i; ?>">
                    <?php echo h($f['category'] . ' / ' . ($f['device_name'] ?: $f['title'])); ?> <span class="badge bg-secondary ms-2"><?php echo count($f['rows']); ?></span>
                  </button>
                </h2>
                <div id="p<?php echo $i; ?>" class="accordion-collapse collapse <?php echo $i===0? 'show':''; ?>" data-bs-parent="#prevAcc">
                  <div class="accordion-body">
                    <div class="hint mb-2">Equipo principal: <strong><?php echo h($f['device_name'] ?: $f['title']); ?></strong> · Hoja: <strong><?php echo h($f['sheet']); ?></strong> · IP principal: <strong><?php echo h($f['meta']['ip'] ?? ''); ?></strong> · Marca/Modelo: <strong><?php echo h($f['meta']['marca_modelo'] ?? ''); ?></strong></div>
                    <div class="table-responsive"><table class="table table-sm table-bordered"><thead><tr><th>Fila</th><th>Tipo</th><th>Marca</th><th>Modelo/Espec.</th><th>IP</th><th>Serie</th><th>Ubicación</th><th>Estado</th><th>Bitácora</th><th>Fecha Bitácora</th><th>PASS</th></tr></thead><tbody>
                    <?php foreach (array_slice($f['rows'], 0, 8) as $ri): $row=$ri['data_row']; $map=$ri['map']; ?>
                      <tr><td><?php echo (int)$ri['excel_row']; ?></td><td><?php echo h(ft_value_by($row,$map,'tipo_equipo')); ?></td><td><?php echo h(ft_value_by($row,$map,'marca') ?: ft_value_by($row,$map,'marca_modelo')); ?></td><td><?php echo h(ft_value_by($row,$map,'modelo') ?: ft_value_by($row,$map,'especificaciones')); ?></td><td><?php echo h(ft_value_by($row,$map,'ip')); ?></td><td><?php echo h(ft_value_by($row,$map,'numero_serie')); ?></td><td><?php echo h(ft_value_by($row,$map,'ubicacion')); ?></td><td><?php echo h(ft_value_by($row,$map,'estado')); ?></td><td style="min-width:240px;white-space:normal;"><?php echo nl2br(h(ft_value_by($row,$map,'bitacora'))); ?></td><td><?php echo h(ft_value_by($row,$map,'fecha_bitacora')); ?></td><td><?php echo h(ft_value_by($row,$map,'pass')); ?></td></tr>
                    <?php endforeach; ?>
                    </tbody></table></div>
                    <?php if (count($f['rows']) > 8): ?><div class="hint">Solo se muestran 8 filas de vista previa.</div><?php endif; ?>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
        <?php
    } elseif ($action === 'import') {
        $cliente_id = (int)($_POST['cliente_id'] ?? 0);
        $tmp = basename((string)($_POST['archivo_tmp'] ?? ''));
        $original = (string)($_POST['archivo_original'] ?? $tmp);
        $path = __DIR__ . '/uploads_fichas/' . $tmp;
        if ($cliente_id <= 0 || !file_exists($path)) throw new Exception('No se encontró el archivo temporal para importar. Vuelve a subirlo.');
        $parsed = ft_parse_excel_fichas($path);
        $replace = !empty($_POST['replace_previous']);
        $res = ft_save_import($conn, $parsed, $cliente_id, $original, $replace);
        if (!$res['ok']) throw new Exception($res['error']);
        ?>
        <div class="alert alert-success">
          <h5 class="fw-bold">Importación completada</h5>
          Fichas creadas: <strong><?php echo (int)$res['fichas']; ?></strong><br>
          Equipos importados: <strong><?php echo (int)$res['equipos']; ?></strong><br>
          Filas omitidas por serie duplicada: <strong><?php echo (int)$res['omitidos']; ?></strong>
        </div>
        <?php if (!empty($res['errores'])): ?>
          <div class="alert alert-warning"><strong>Advertencias:</strong><br><?php echo nl2br(h(implode("\n", array_slice($res['errores'], 0, 20)))); ?></div>
        <?php endif; ?>
        <a class="btn btn-primary" href="ft_fichas_cliente.php?id_cliente=<?php echo (int)$cliente_id; ?>">Ver fichas del centro comercial</a>
        <a class="btn btn-outline-secondary" href="ft_importar_fichas.php">Importar otro archivo</a>
        <?php
    } else {
        throw new Exception('Acción no válida.');
    }
} catch (Throwable $e) {
    ?>
    <div class="alert alert-danger">Error: <?php echo h($e->getMessage()); ?></div>
    <a class="btn btn-outline-primary" href="ft_importar_fichas.php">Volver</a>
    <?php
}
require_once __DIR__ . '/layout_bottom.php';
