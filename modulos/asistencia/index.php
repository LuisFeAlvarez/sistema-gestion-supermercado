<?php
session_start();
require_once '../../config/database.php';
if(!isset($_SESSION['id_usuario'])){ header("Location: ../../index.php"); exit; }

$rol = $_SESSION['rol'];
$es_admin = ($rol == 'Administrador');
$modo_personal = (isset($_GET['modo']) && $_GET['modo'] == 'personal');

// Bandera que define si el admin está viendo todo o si está viendo su asistencia personal
$gestiona_todos = ($es_admin && !$modo_personal);
$id_actual = $_SESSION['id_usuario'];

// Procesar Borrado (Solo Admin gestionando todos)
if(isset($_GET['borrar']) && $gestiona_todos){
    $conexion->query("DELETE FROM asistencia WHERE id_asistencia = " . (int)$_GET['borrar']);
    header("Location: index.php"); exit;
}

// Procesar Formulario
if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $tipo = $_POST['tipo_registro'];
    $id_usuario_marcar = ($gestiona_todos && isset($_POST['id_usuario'])) ? $_POST['id_usuario'] : $id_actual;
    
    if(isset($_POST['id_asistencia']) && $_POST['id_asistencia'] != '' && $gestiona_todos){
        $stmt = $conexion->prepare("UPDATE asistencia SET id_usuario = :usu, tipo_registro = :tipo WHERE id_asistencia = :id");
        $stmt->execute([':usu'=>$id_usuario_marcar, ':tipo'=>$tipo, ':id'=>$_POST['id_asistencia']]);
    } else {
        $stmt = $conexion->prepare("INSERT INTO asistencia (id_usuario, tipo_registro) VALUES (:usu, :tipo)");
        $stmt->execute([':usu'=>$id_usuario_marcar, ':tipo'=>$tipo]);
    }
    
    // Redirigir al mismo modo en el que estaba
    $redirect = $modo_personal ? "index.php?modo=personal" : "index.php";
    header("Location: " . $redirect); exit;
}

// Consultar datos para editar
$edit_asis = null;
if(isset($_GET['editar']) && $gestiona_todos){
    $stmt = $conexion->prepare("SELECT * FROM asistencia WHERE id_asistencia = :id");
    $stmt->execute([':id' => $_GET['editar']]);
    $edit_asis = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Listar asistencias según el modo
if($gestiona_todos){
    $asistencias = $conexion->query("SELECT a.*, u.nombre FROM asistencia a JOIN usuarios u ON a.id_usuario = u.id_usuario ORDER BY a.fecha_hora DESC")->fetchAll(PDO::FETCH_ASSOC);
    $usuarios = $conexion->query("SELECT id_usuario, nombre FROM usuarios")->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $conexion->prepare("SELECT a.*, u.nombre FROM asistencia a JOIN usuarios u ON a.id_usuario = u.id_usuario WHERE a.id_usuario = :id ORDER BY a.fecha_hora DESC");
    $stmt->execute([':id' => $id_actual]);
    $asistencias = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
        <!-- El título cambia dependiendo de qué esté haciendo el administrador -->
        <h2><?php echo $edit_asis ? 'Editar Asistencia' : ($gestiona_todos ? 'Gestión de Asistencia General' : 'Mi Asistencia Personal'); ?></h2>
        
        <form method="POST">
            <?php if($edit_asis): ?>
                <input type="hidden" name="id_asistencia" value="<?php echo $edit_asis['id_asistencia']; ?>">
            <?php endif; ?>
            
            <?php if($gestiona_todos): ?>
            <div class="form-group">
                <label>Trabajador:</label>
                <select name="id_usuario" class="form-control" required>
                    <?php foreach($usuarios as $u): ?>
                        <option value="<?php echo $u['id_usuario']; ?>" <?php echo ($edit_asis && $edit_asis['id_usuario'] == $u['id_usuario']) ? 'selected' : ''; ?>>
                            <?php echo $u['nombre']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <div class="form-group">
                <label>Seleccione Acción:</label>
                <select name="tipo_registro" class="form-control" required>
                    <option value="Entrada" <?php echo ($edit_asis && $edit_asis['tipo_registro'] == 'Entrada') ? 'selected' : ''; ?>>Registrar Entrada</option>
                    <option value="Salida" <?php echo ($edit_asis && $edit_asis['tipo_registro'] == 'Salida') ? 'selected' : ''; ?>>Registrar Salida</option>
                </select>
            </div>
            
            <button type="submit" class="btn"><?php echo $edit_asis ? 'Actualizar' : 'Guardar'; ?></button>
            <?php if($edit_asis): ?><a href="index.php" class="btn btn-danger">Cancelar</a><?php endif; ?>
            <a href="../../dashboard.php" class="btn" style="background:#7f8c8d; float:right;">Volver al Menú</a>
        </form>

        <h3 style="margin-top: 30px;">Historial de Asistencia</h3>
        <table>
            <tr><th>Fecha y Hora</th><th>Trabajador</th><th>Acción</th><?php if($gestiona_todos) echo "<th>Opciones</th>"; ?></tr>
            <?php foreach($asistencias as $a): ?>
            <tr>
                <td><?php echo date('d-m-Y H:i:s', strtotime($a['fecha_hora'])); ?></td>
                <td><?php echo $a['nombre']; ?></td>
                <td><?php echo $a['tipo_registro']; ?></td>
                <?php if($gestiona_todos): ?>
                <td>
                    <a href="?editar=<?php echo $a['id_asistencia']; ?>">Editar</a> | 
                    <a href="?borrar=<?php echo $a['id_asistencia']; ?>" onclick="return confirm('¿Seguro que deseas borrar este registro?');">Borrar</a>
                </td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</body>
</html>