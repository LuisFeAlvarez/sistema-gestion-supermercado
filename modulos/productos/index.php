<?php
session_start();
require_once '../../config/database.php';
if(!isset($_SESSION['id_usuario'])){ header("Location: ../../index.php"); exit; }

$rol = $_SESSION['rol'];
// Bodeguero solo ingresa y ve. Admin y Jefe editan y borran.
$puede_editar = ($rol == 'Administrador' || $rol == 'Jefe de Local');

if(isset($_GET['borrar']) && $puede_editar){
    try {
        $conexion->query("DELETE FROM productos WHERE id_producto = " . (int)$_GET['borrar']);
        header("Location: index.php"); exit;
    } catch(Exception $e) {
        echo "<script>alert('Error: No se puede borrar este producto porque tiene mermas asociadas en el historial.'); window.location='index.php';</script>";
    }
}

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $codigo = $_POST['codigo_barra'];
    $nombre = $_POST['nombre'];
    $stock = $_POST['stock'];
    
    if(isset($_POST['id_producto']) && $_POST['id_producto'] != '' && $puede_editar){
        $stmt = $conexion->prepare("UPDATE productos SET codigo_barra = :cod, nombre = :nom, stock = :stock WHERE id_producto = :id");
        $stmt->execute([':cod'=>$codigo, ':nom'=>$nombre, ':stock'=>$stock, ':id'=>$_POST['id_producto']]);
    } else {
        $stmt = $conexion->prepare("INSERT INTO productos (codigo_barra, nombre, stock) VALUES (:cod, :nom, :stock)");
        $stmt->execute([':cod'=>$codigo, ':nom'=>$nombre, ':stock'=>$stock]);
    }
    header("Location: index.php"); exit;
}

$edit_prod = null;
if(isset($_GET['editar']) && $puede_editar){
    $stmt = $conexion->prepare("SELECT * FROM productos WHERE id_producto = :id");
    $stmt->execute([':id' => $_GET['editar']]);
    $edit_prod = $stmt->fetch(PDO::FETCH_ASSOC);
}

$productos = $conexion->query("SELECT * FROM productos ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Productos</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <div class="container">
        <h2><?php echo $edit_prod ? 'Editar Producto' : 'Registrar Nuevo Producto'; ?></h2>
        
        <form method="POST">
            <?php if($edit_prod): ?>
                <input type="hidden" name="id_producto" value="<?php echo $edit_prod['id_producto']; ?>">
            <?php endif; ?>
            <div class="form-group">
                <label>Código de Barra:</label>
                <input type="text" name="codigo_barra" class="form-control" value="<?php echo $edit_prod ? $edit_prod['codigo_barra'] : ''; ?>" required>
            </div>
            <div class="form-group">
                <label>Nombre del Producto:</label>
                <input type="text" name="nombre" class="form-control" value="<?php echo $edit_prod ? $edit_prod['nombre'] : ''; ?>" required>
            </div>
            <div class="form-group">
                <label>Stock en Inventario:</label>
                <input type="number" name="stock" class="form-control" value="<?php echo $edit_prod ? $edit_prod['stock'] : '0'; ?>" required>
            </div>
            
            <button type="submit" class="btn"><?php echo $edit_prod ? 'Actualizar Producto' : 'Guardar Producto'; ?></button>
            <?php if($edit_prod): ?><a href="index.php" class="btn btn-danger">Cancelar</a><?php endif; ?>
            <a href="../../dashboard.php" class="btn" style="background:#7f8c8d; float:right;">Volver al Menú</a>
        </form>

        <h3 style="margin-top: 30px;">Catálogo de Productos</h3>
        <table>
            <tr><th>Código</th><th>Nombre</th><th>Stock</th><?php if($puede_editar) echo "<th>Acciones</th>"; ?></tr>
            <?php foreach($productos as $p): ?>
            <tr>
                <td><?php echo $p['codigo_barra']; ?></td>
                <td><?php echo $p['nombre']; ?></td>
                <td><?php echo $p['stock']; ?></td>
                <?php if($puede_editar): ?>
                <td>
                    <a href="?editar=<?php echo $p['id_producto']; ?>">Editar</a> | 
                    <a href="?borrar=<?php echo $p['id_producto']; ?>" onclick="return confirm('¿Seguro que deseas borrar este producto?');">Borrar</a>
                </td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</body>
</html>