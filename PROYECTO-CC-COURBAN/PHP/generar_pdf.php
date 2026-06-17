<?php
require_once 'db_connection.php';

// Detectar instalación DOMPDF automáticamente
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
} elseif (file_exists(__DIR__ . '/../libs/dompdf/autoload.inc.php')) {
    require_once __DIR__ . '/../libs/dompdf/autoload.inc.php';
} else {
    die("ERROR: La librería DOMPDF no está instalada.");
}

use Dompdf\Dompdf;
use Dompdf\Options;

// Validar mantenimiento
if (!isset($_GET['id_mantenimiento'])) {
    die("ID de mantenimiento no especificado.");
}

$id_mantenimiento = intval($_GET['id_mantenimiento']);

// Obtener datos
$stmt = $conn->prepare("
    SELECT m.*, e.tipo_equipo, e.marca, e.modelo, e.numero_serie,
           c.nombre AS cliente_nombre, c.ubicacion AS cliente_ubicacion
    FROM mantenimiento m
    INNER JOIN equipos e ON m.id_equipo = e.id_equipo
    INNER JOIN clientes c ON e.cliente_id = c.id_cliente
    WHERE m.id_mantenimiento = ?
");
$stmt->bind_param("i", $id_mantenimiento);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    die("Mantenimiento no encontrado.");
}


$options = new Options();
$options->set('isRemoteEnabled', true);
$dompdf = new Dompdf($options);


$html = "
<style>
body {
    font-family: DejaVu Sans, sans-serif;
    margin: 25px;
    font-size: 10.5pt; /* Compacto */
}

/* Azul corporativo */
:root {
    --azul1: #0a4fa3;
    --azul2: #0d6efd;
    --azul-soft: #e8f1ff;
}

.header-container {
    width: 100%;
    display: flex;
    align-items: center;
}

.logo {
    width: 95px;
}

.header-title {
    width: 100%;
    text-align: center;
    font-size: 16pt;
    font-weight: bold;
    color: var(--azul1);
}

.header-line {
    border-bottom: 2px solid var(--azul1);
    margin: 10px auto 18px auto;
    width: 95%;
}

.right-date {
    text-align: right;
    font-size: 10pt;
    color: #444;
    margin-bottom: 10px;
}

.section-title {
    font-size: 12pt;
    font-weight: bold;
    margin-top: 18px;
    margin-bottom: 5px;
    color: var(--azul1);
}

.data-box {
    background: var(--azul-soft);
    padding: 8px;
    border-radius: 4px;
    border: 1px solid #bcd0ff;
}

label {
    font-weight: bold;
    color: var(--azul1);
}

.sign-table {
    width: 100%;
    margin-top: 35px;
    text-align: center;
}

.sign-table td {
    padding-top: 18px;
    font-size: 10pt;
}

/* PIE DE PÁGINA INSTITUCIONAL */
.footer {
    position: fixed;
    bottom: -10px;
    left: 0;
    right: 0;
    text-align: center;
    font-size: 9pt;
    color: #666;
    border-top: 1px solid #aaa;
    padding-top: 5px;
}
</style>

<div class='right-date'>
    Generado el " . date('d/m/Y H:i:s') . "
</div>

<div class='header-container'>
    <img src='assets/courban_logo2.jpg' class='logo'>
    <div class='header-title'>Reporte de Mantenimiento</div>
</div>


<div class='header-line'></div>

<div class='section-title'>Cliente</div>
<div class='data-box'>
    <p>
    <label>Nombre:</label> {$data['cliente_nombre']}<br>
    <label>Ubicación:</label> {$data['cliente_ubicacion']}
    </p>
</div>

<div class='section-title'>Equipo</div>
<div class='data-box'>
    <p>
    <label>Equipo:</label> {$data['tipo_equipo']}<br>
    <label>Marca/Modelo:</label> {$data['marca']} {$data['modelo']}<br>
    <label>Serie:</label> {$data['numero_serie']}
    </p>
</div>

<div class='section-title'>Detalle del Mantenimiento</div>
<div class='data-box'>
    <p>
    <label>ID Mantenimiento:</label> {$data['id_mantenimiento']}<br>
    <label>Tipo:</label> {$data['tipo_mantenimiento']}<br>
    <label>Descripción:</label> {$data['descripcion']}<br>
    <label>Fecha:</label> {$data['fecha_mantenimiento']}<br>
    <label>Técnico:</label> {$data['tecnico']}<br>
    <label>Estado:</label> {$data['estado']}<br>
    <label>Observaciones:</label> {$data['observaciones']}
    </p>
</div>

<table class='sign-table'>
<tr>
    <td>_________________________<br>Técnico</td>
    <td>_________________________<br>Jefe Inmediato</td>
</tr>
</table>

<div class='footer'>
    Sistema de Inventarios SIDB_CC · Gestión de Equipos y Mantenimientos Centros Comerciales · Courban
</div>
";

// Renderizado final
$dompdf->loadHtml($html);
$dompdf->setPaper('letter');
$dompdf->render();
$dompdf->stream("Mantenimiento_{$id_mantenimiento}.pdf", ["Attachment" => false]);
?>
