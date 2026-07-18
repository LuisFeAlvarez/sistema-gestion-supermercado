<?php
session_start();
require_once '../config/database.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $rut = $_POST['rut'];
    $clave = $_POST['clave'];

    $query = $conexion->prepare("SELECT id_usuario, nombre, rol FROM usuarios WHERE rut = :rut AND clave = :clave");
    $query->bindParam(':rut', $rut);
    $query->bindParam(':clave', $clave);
    $query->execute();

    if ($query->rowCount() > 0) {
        $usuario = $query->fetch(PDO::FETCH_ASSOC);
        $_SESSION['id_usuario'] = $usuario['id_usuario'];
        $_SESSION['nombre'] = $usuario['nombre'];
        $_SESSION['rol'] = $usuario['rol'];
        header("Location: ../dashboard.php");
    } else {
        echo "<script>alert('Credenciales incorrectas'); window.location.href='../index.php';</script>";
    }
}
?>