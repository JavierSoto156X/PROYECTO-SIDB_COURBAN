<?php
require_once 'db_connection.php';

if (!isset($_GET['id_mantenimiento']) || !isset($_GET['id_equipo'])) {
    die("Error: Datos insuficientes.");
}

$id_mantenimiento = $_GET['id_mantenimiento'];
$id_equipo = $_GET['id_equipo'];

// Cargar mantenimiento
$stmt = $conn->prepare("SELECT * FROM mantenimientos WHERE id_mantenimiento = ?");
$stmt->bind_param("i", $id_mantenimiento);
$stmt->execute();
$mantenimiento = $stmt->get_result()->fetch_assoc();

if (!$mantenimiento) {
    die("Error: Mantenimiento no encontrado.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo_mantenimiento = $_POST['tipo_mantenimiento'];
    $descripcion = $_POST['descripcion'];
    $tecnico = $_POST['tecnico'];
    $estado = $_POST['estado'];
    $observaciones = $_POST['observaciones'];

    $stmt2 = $conn->prepare("UPDATE mantenimientos SET tipo_mantenimiento=?, descripcion=?, tecnico=?, estado=?, observaciones=? WHERE id_mantenimiento=?");
    $stmt2->bind_param("sssssi", $tipo_mantenimiento, $descripcion, $tecnico, $estado, $observaciones, $id_mantenimiento);

    if ($stmt2->execute()) {
        header("Location: mantenimientos_equipo.php?id_equipo=$id_equipo");
        exit();
    } else {
        $error = "Error al actualizar el mantenimiento.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar mantenimiento</title>
    <link rel="stylesheet" href="../AdminLTE-master/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="../AdminLTE-master/plugins/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="../AdminLTE-master/plugins/bootstrap/css/bootstrap.min.css">
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
    <div class="content-wrapper p-4">
        <section class="content-header">
            <h1><i class="fas fa-edit"></i> Editar mantenimiento</h1>
        </section>

        <section class="content">
            <div class="card card-warning">
                <div class="card-body">
                    <?php if (isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>

                    <form method="POST">
                        <div class="form-group">
                            <label>Tipo de mantenimiento</label>
                            <input type="text" name="tipo_mantenimiento" class="form-control" value="<?php echo htmlspecialchars($mantenimiento['tipo_mantenimiento']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Descripción</label>
                            <textarea name="descripcion" class="form-control" rows="3" required><?php echo htmlspecialchars($mantenimiento['descripcion']); ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Técnico responsable</label>
                            <input type="text" name="tecnico" class="form-control" value="<?php echo htmlspecialchars($mantenimiento['tecnico']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Estado</label>
                            <select name="estado" class="form-control">
                                <option value="Pendiente" <?php if ($mantenimiento['estado']=="Pendiente") echo "selected"; ?>>Pendiente</option>
                                <option value="En proceso" <?php if ($mantenimiento['estado']=="En proceso") echo "selected"; ?>>En proceso</option>
                                <option value="Completado" <?php if ($mantenimiento['estado']=="Completado") echo "selected"; ?>>Completado</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Observaciones</label>
                            <textarea name="observaciones" class="form-control" rows="3"><?php echo htmlspecialchars($mantenimiento['observaciones']); ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> Actualizar</button>
                        <a href="mantenimientos_equipo.php?id_equipo=<?php echo $id_equipo; ?>" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Cancelar</a>
                    </form>
                </div>
            </div>
        </section>
    </div>
</div>
</body>
</html>
