<?php
session_start();
if(!isset($_SESSION['id_usuario'])){ header("Location: index.php"); exit; }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Sistema Supermercado</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="container">
        <h2>Bienvenido, <?php echo $_SESSION['nombre']; ?> (<?php echo $_SESSION['rol']; ?>)</h2>
        <div class="nav">
            <?php if($_SESSION['rol'] == 'Administrador' || $_SESSION['rol'] == 'Jefe de Local'): ?>
                <a href="modulos/asistencia/index.php" class="btn">Control Asistencia</a>
            <?php endif; ?>
            
            <?php if($_SESSION['rol'] == 'Administrador' || $_SESSION['rol'] == 'Encargado de Bodega' || $_SESSION['rol'] == 'Jefe de Local'): ?>
                <a href="modulos/mermas/index.php" class="btn">Registro de Mermas</a>
            <?php endif; ?>

            <?php if($_SESSION['rol'] == 'Administrador'): ?>
                <a href="modulos/reportes/index.php" class="btn">Reportes Gerenciales</a>
            <?php endif; ?>
            
            <a href="auth/logout.php" class="btn btn-danger" style="margin-left: auto;">Cerrar Sesión</a>
        </div>
    </div>
</body>
</html>