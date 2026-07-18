<?php
session_start();
require_once '../../config/database.php';
if(!isset($_SESSION['id_usuario'])){ header("Location: ../../index.php"); exit; }

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $tipo = $_POST['tipo_registro'];
    $id_usuario = $_SESSION['id_usuario'];

    $stmt = $conexion->prepare("INSERT INTO asistencia (id_usuario, tipo_registro) VALUES (:id_usuario, :tipo)");
    $stmt->bindParam(':id_usuario', $id_usuario);
    $stmt->bindParam(':tipo', $tipo);
    if($stmt->execute()){
        echo "<script>alert('Registro de $tipo guardado correctamente.');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Asistencia</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <div class="container">
        <h2>Registro de Asistencia</h2>
        <form method="POST">
            <div class="form-group">
                <label>Seleccione Acción:</label>
                <select name="tipo_registro" class="form-control" required>
                    <option value="Entrada">Registrar Entrada</option>
                    <option value="Salida">Registrar Salida</option>
                </select>
            </div>
            <button type="submit" class="btn">Guardar Asistencia</button>
            <a href="../../dashboard.php" class="btn btn-danger">Volver</a>
        </form>
    </div>
</body>
</html>