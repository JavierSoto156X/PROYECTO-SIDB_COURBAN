<?php

require_once 'db_connection.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $cliente_id = $_POST['cliente_id'];
    $tipo_equipo = $_POST['tipo_equipo'];
    $marca = $_POST['marca'];
    $modelo = $_POST['modelo'];
    $numero_serie = $_POST['numero_serie'];
    $ubicacion = $_POST['ubicacion'];
    $bitacora = $_POST['bitacora'];
    $estado_equipo = $_POST['estado_equipo'];
    $fecha_bitacora = $_POST['fecha_bitacora'];

    $stmt = $conn->prepare("
        INSERT INTO equipos (cliente_id, tipo_equipo, marca, modelo, numero_serie, ubicacion, bitacora, fecha_bitacora, estado_equipo)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param("issssssss", $cliente_id, $tipo_equipo, $marca, $modelo, $numero_serie, $ubicacion, $bitacora, $fecha_bitacora, $estado_equipo);

    if ($stmt->execute()) {
        echo "<script>
                alert('✅ Equipo registrado correctamente.');
                window.location.href='equipos_cliente.php?id_cliente=$cliente_id';
              </script>";
    } else {
        echo "<script>
                alert('❌ Error al registrar el equipo: " . $stmt->error . "');
                window.history.back();
              </script>";
    }

    $stmt->close();
    $conn->close();
} else {
    header("Location: nuevo_equipo.php");
    exit;
}
?>
