<?php
session_start();
if(!isset($_SESSION['id_usuario'])){
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Sistema Supermercado</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Estilos adicionales solo para el cuadro del Administrador */
        .admin-box {
            border: 2px solid #34495e;
            border-radius: 8px;
            padding: 20px;
            background-color: #f8f9fa;
            margin-bottom: 25px;
        }
        .admin-box h3 {
            margin-top: 0;
            color: #2c3e50;
            border-bottom: 2px solid #bdc3c7;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .admin-nav {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Bienvenido, <?php echo $_SESSION['nombre']; ?> (<?php echo $_SESSION['rol']; ?>)</h2>
        
        <?php if($_SESSION['rol'] == 'Administrador'): ?>
            <!-- VISTA EXCLUSIVA DEL ADMINISTRADOR -->
            <div class="admin-box">
                <h3>Reportes y Gestión General</h3>
                <div class="admin-nav">
                    <a href="modulos/asistencia/index.php" class="btn">Gestión de Asistencias</a>
                    <a href="modulos/mermas/index.php" class="btn">Gestión de Mermas</a>
                    <a href="modulos/productos/index.php" class="btn">Gestión de Productos</a>
                    <a href="modulos/usuarios/index.php" class="btn">Gestión de Usuarios</a>
                </div>
            </div>
            
            <!-- Botones fuera del cuadro para uso personal del Admin -->
            <div class="nav" style="flex-wrap: wrap;">
                <!-- Usamos ?modo=personal para decirle al código que solo muestre la asistencia de él mismo -->
                <a href="modulos/asistencia/index.php?modo=personal" class="btn" style="background-color: #27ae60;">Mi Asistencia Personal</a>
                <a href="auth/logout.php" class="btn btn-danger" style="margin-left: auto;">Cerrar Sesión</a>
            </div>

        <?php else: ?>
            <!-- VISTA NORMAL PARA JEFE DE LOCAL Y BODEGUERO -->
            <div class="nav" style="flex-wrap: wrap;">
                <a href="modulos/asistencia/index.php" class="btn">Mi Asistencia</a>
                <a href="modulos/mermas/index.php" class="btn">Mermas</a>
                <a href="modulos/productos/index.php" class="btn">Productos</a>
                <a href="auth/logout.php" class="btn btn-danger" style="margin-left: auto;">Cerrar Sesión</a>
            </div>
        <?php endif; ?>

    </div>
</body>
</html>