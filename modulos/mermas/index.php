<?php
session_start();
require_once '../../config/database.php';
if(!isset($_SESSION['id_usuario'])){ header("Location: ../../index.php"); exit; }

$rol = $_SESSION['rol'];
$puede_editar = ($rol == 'Administrador' || $rol == 'Jefe de Local');

// Borrar Merma y devolver stock
if(isset($_GET['borrar']) && $puede_editar){
    $stmt_m = $conexion->prepare("SELECT id_producto, cantidad FROM mermas WHERE id_merma = :id");
    $stmt_m->execute([':id' => $_GET['borrar']]);
    $merma = $stmt_m->fetch();
    
    if($merma){
        $conexion->query("UPDATE productos SET stock = stock + " . $merma['cantidad'] . " WHERE id_producto = " . $merma['id_producto']);
        $conexion->query("DELETE FROM mermas WHERE id_merma = " . (int)$_GET['borrar']);
    }
    header("Location: index.php"); exit;
}

// Crear o Editar Merma
if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $id_producto = $_POST['id_producto'];
    $cantidad = $_POST['cantidad'];
    $motivo = $_POST['motivo'];
    
    if(isset($_POST['id_merma']) && $_POST['id_merma'] != '' && $puede_editar){
        // Lógica de edición: Restaura stock antiguo y aplica el nuevo
        $conexion->beginTransaction();
        $stmtOld = $conexion->prepare("SELECT id_producto, cantidad FROM mermas WHERE id_merma = :id FOR UPDATE");
        $stmtOld->execute([':id' => $_POST['id_merma']]);
        $oldM = $stmtOld->fetch();
        
        $conexion->query("UPDATE productos SET stock = stock + {$oldM['cantidad']} WHERE id_producto = {$oldM['id_producto']}");
        
        $stmtCheck = $conexion->prepare("SELECT stock FROM productos WHERE id_producto = :prod FOR UPDATE");
        $stmtCheck->execute([':prod' => $id_producto]);
        
        if($cantidad > $stmtCheck->fetchColumn()) {
            $conexion->rollBack();
            echo "<script>alert('Error: Cantidad supera el stock.');</script>";
        } else {
            $stmtU = $conexion->prepare("UPDATE mermas SET id_producto = :prod, cantidad = :cant, motivo = :mot WHERE id_merma = :id");
            $stmtU->execute([':prod'=>$id_producto, ':cant'=>$cantidad, ':mot'=>$motivo, ':id'=>$_POST['id_merma']]);
            $conexion->query("UPDATE productos SET stock = stock - $cantidad WHERE id_producto = $id_producto");
            $conexion->commit();
            header("Location: index.php"); exit;
        }
    } else {
        // Lógica de inserción normal
        $conexion->beginTransaction();
        $stmtCheck = $conexion->prepare("SELECT stock FROM productos WHERE id_producto = :prod FOR UPDATE");
        $stmtCheck->execute([':prod' => $id_producto]);
        $stock_actual = $stmtCheck->fetchColumn();
        
        if($cantidad > $stock_actual) {
            echo "<script>alert('Error: La cantidad de merma supera el stock ($stock_actual).');</script>";
            $conexion->rollBack();
        } else {
            $stmt = $conexion->prepare("INSERT INTO mermas (id_producto, id_usuario, cantidad, motivo) VALUES (:prod, :usr, :cant, :mot)");
            $stmt->execute([':prod' => $id_producto, ':usr' => $_SESSION['id_usuario'], ':cant' => $cantidad, ':mot' => $motivo]);
            $conexion->query("UPDATE productos SET stock = stock - $cantidad WHERE id_producto = $id_producto");
            $conexion->commit();
            header("Location: index.php"); exit;
        }
    }
}

$edit_merma = null;
if(isset($_GET['editar']) && $puede_editar){
    $stmt = $conexion->prepare("SELECT * FROM mermas WHERE id_merma = :id");
    $stmt->execute([':id' => $_GET['editar']]);
    $edit_merma = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Para llenar los combobox y la tabla
$productos = $conexion->query("SELECT id_producto, nombre, stock FROM productos")->fetchAll(PDO::FETCH_ASSOC);
$mermas = $conexion->query("SELECT m.*, p.nombre as producto, u.nombre as usuario FROM mermas m JOIN productos p ON m.id_producto = p.id_producto JOIN usuarios u ON m.id_usuario = u.id_usuario ORDER BY m.fecha_registro DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Mermas</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <div class="container">
        <h2><?php echo $edit_merma ? 'Editar Merma' : 'Declarar Merma'; ?></h2>
        
        <form method="POST">
            <?php if($edit_merma): ?>
                <input type="hidden" name="id_merma" value="<?php echo $edit_merma['id_merma']; ?>">
            <?php endif; ?>
            
            <div class="form-group">
                <label>Producto:</label>
                <select name="id_producto" class="form-control" required>
                    <?php foreach($productos as $p): ?>
                        <!-- Solo muestra productos con stock, a menos que estemos editando el producto en sí -->
                        <?php if($p['stock'] > 0 || ($edit_merma && $edit_merma['id_producto'] == $p['id_producto'])): ?>
                            <option value="<?php echo $p['id_producto']; ?>" <?php echo ($edit_merma && $edit_merma['id_producto'] == $p['id_producto']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($p['nombre']) . " (Stock: " . $p['stock'] . ")"; ?>
                            </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Cantidad Mermada:</label>
                <input type="number" name="cantidad" min="1" class="form-control" value="<?php echo $edit_merma ? $edit_merma['cantidad'] : ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label>Motivo:</label>
                <select name="motivo" class="form-control" required>
                    <option value="Vencimiento" <?php echo ($edit_merma && $edit_merma['motivo'] == 'Vencimiento') ? 'selected' : ''; ?>>Vencimiento</option>
                    <option value="Daño en Bodega" <?php echo ($edit_merma && $edit_merma['motivo'] == 'Daño en Bodega') ? 'selected' : ''; ?>>Daño en Bodega</option>
                    <option value="Daño en Sala" <?php echo ($edit_merma && $edit_merma['motivo'] == 'Daño en Sala') ? 'selected' : ''; ?>>Daño en Sala</option>
                </select>
            </div>
            
            <button type="submit" class="btn"><?php echo $edit_merma ? 'Actualizar Merma' : 'Registrar Merma'; ?></button>
            <?php if($edit_merma): ?><a href="index.php" class="btn btn-danger">Cancelar</a><?php endif; ?>
            <a href="../../dashboard.php" class="btn" style="background:#7f8c8d; float:right;">Volver al Menú</a>
        </form>

        <h3 style="margin-top: 30px;">Historial de Mermas</h3>
        <table>
            <tr><th>Fecha</th><th>Producto</th><th>Cant.</th><th>Motivo</th><th>Registrado por</th><?php if($puede_editar) echo "<th>Acciones</th>"; ?></tr>
            <?php foreach($mermas as $m): ?>
            <tr>
                <td><?php echo date('d-m-Y', strtotime($m['fecha_registro'])); ?></td>
                <td><?php echo $m['producto']; ?></td>
                <td><?php echo $m['cantidad']; ?></td>
                <td><?php echo $m['motivo']; ?></td>
                <td><?php echo $m['usuario']; ?></td>
                <?php if($puede_editar): ?>
                <td>
                    <a href="?editar=<?php echo $m['id_merma']; ?>">Editar</a> | 
                    <a href="?borrar=<?php echo $m['id_merma']; ?>" onclick="return confirm('¿Borrar y devolver stock?');">Borrar</a>
                </td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</body>
</html>