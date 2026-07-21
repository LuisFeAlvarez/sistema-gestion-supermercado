<?php
session_start();
require_once '../../config/database.php';
// Solo un Administrador puro puede ver y modificar usuarios
if($_SESSION['rol'] != 'Administrador'){ header("Location: ../../dashboard.php"); exit; }

if(isset($_GET['borrar'])){
    try {
        $conexion->query("DELETE FROM usuarios WHERE id_usuario = " . (int)$_GET['borrar']);
        header("Location: index.php"); exit;
    } catch(Exception $e) {
        echo "<script>alert('Error: No puedes borrar a un usuario que ya tiene asistencias o mermas asociadas.'); window.location='index.php';</script>";
    }
}

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $rut = $_POST['rut'];
    $nombre = $_POST['nombre'];
    $clave = $_POST['clave'];
    $rol_usu = $_POST['rol_usuario'];
    
    if(isset($_POST['id_usuario']) && $_POST['id_usuario'] != ''){
        $stmt = $conexion->prepare("UPDATE usuarios SET rut = :rut, nombre = :nom, clave = :clave, rol = :rol WHERE id_usuario = :id");
        $stmt->execute([':rut'=>$rut, ':nom'=>$nombre, ':clave'=>$clave, ':rol'=>$rol_usu, ':id'=>$_POST['id_usuario']]);
    } else {
        $stmt = $conexion->prepare("INSERT INTO usuarios (rut, nombre, clave, rol) VALUES (:rut, :nom, :clave, :rol)");
        $stmt->execute([':rut'=>$rut, ':nom'=>$nombre, ':clave'=>$clave, ':rol'=>$rol_usu]);
    }
    header("Location: index.php"); exit;
}

$edit_usu = null;
if(isset($_GET['editar'])){
    $stmt = $conexion->prepare("SELECT * FROM usuarios WHERE id_usuario = :id");
    $stmt->execute([':id' => $_GET['editar']]);
    $edit_usu = $stmt->fetch(PDO::FETCH_ASSOC);
}

$usuarios = $conexion->query("SELECT * FROM usuarios ORDER BY id_usuario DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Usuarios</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <div class="container">
        <h2><?php echo $edit_usu ? 'Editar Usuario' : 'Crear Nuevo Usuario'; ?></h2>
        
        <form method="POST">
            <?php if($edit_usu): ?>
                <input type="hidden" name="id_usuario" value="<?php echo $edit_usu['id_usuario']; ?>">
            <?php endif; ?>
            <div class="form-group">
                <label>RUT:</label>
                <input type="text" name="rut" class="form-control" value="<?php echo $edit_usu ? $edit_usu['rut'] : ''; ?>" required>
            </div>
            <div class="form-group">
                <label>Nombre Completo:</label>
                <input type="text" name="nombre" class="form-control" value="<?php echo $edit_usu ? $edit_usu['nombre'] : ''; ?>" required>
            </div>
            <div class="form-group">
                <label>Contraseña:</label>
                <input type="text" name="clave" class="form-control" value="<?php echo $edit_usu ? $edit_usu['clave'] : ''; ?>" required>
            </div>
            <div class="form-group">
                <label>Rol en el Sistema:</label>
                <select name="rol_usuario" class="form-control" required>
                    <option value="Encargado de Bodega" <?php echo ($edit_usu && $edit_usu['rol'] == 'Encargado de Bodega') ? 'selected' : ''; ?>>Encargado de Bodega</option>
                    <option value="Jefe de Local" <?php echo ($edit_usu && $edit_usu['rol'] == 'Jefe de Local') ? 'selected' : ''; ?>>Jefe de Local</option>
                    <option value="Administrador" <?php echo ($edit_usu && $edit_usu['rol'] == 'Administrador') ? 'selected' : ''; ?>>Administrador</option>
                </select>
            </div>
            
            <button type="submit" class="btn"><?php echo $edit_usu ? 'Actualizar Usuario' : 'Crear Usuario'; ?></button>
            <?php if($edit_usu): ?><a href="index.php" class="btn btn-danger">Cancelar</a><?php endif; ?>
            <a href="../../dashboard.php" class="btn" style="background:#7f8c8d; float:right;">Volver al Menú</a>
        </form>

        <h3 style="margin-top: 30px;">Lista de Usuarios</h3>
        <table>
            <tr><th>RUT</th><th>Nombre</th><th>Rol</th><th>Acciones</th></tr>
            <?php foreach($usuarios as $u): ?>
            <tr>
                <td><?php echo $u['rut']; ?></td>
                <td><?php echo $u['nombre']; ?></td>
                <td><?php echo $u['rol']; ?></td>
                <td>
                    <a href="?editar=<?php echo $u['id_usuario']; ?>">Editar</a> | 
                    <a href="?borrar=<?php echo $u['id_usuario']; ?>" onclick="return confirm('¿Seguro que deseas borrar este usuario?');">Borrar</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</body>
</html>