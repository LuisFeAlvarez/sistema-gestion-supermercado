<?php session_start(); if(isset($_SESSION['id_usuario'])) { header("Location: dashboard.php"); exit; } ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Login - Sistema de Gestión Supermercado</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="container" style="max-width: 400px; text-align: center;">
        <h2>Acceso al Sistema</h2>
        <form action="auth/login.php" method="POST">
            <div class="form-group">
                <input type="text" name="rut" class="form-control" placeholder="RUT (ej: 11111111-1)" required>
            </div>
            <div class="form-group">
                <input type="password" name="clave" class="form-control" placeholder="Contraseña" required>
            </div>
            <button type="submit" class="btn" style="width: 100%;">Ingresar</button>
        </form>
    </div>
</body>
</html>