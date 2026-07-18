<?php
session_start();
require_once '../../config/database.php';

// Validación de seguridad: expulsa a quien no tenga sesión activa
if(!isset($_SESSION['id_usuario'])){ 
    header("Location: ../../index.php"); 
    exit; 
}

if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $id_producto = $_POST['id_producto'];
    $cantidad = $_POST['cantidad'];
    $motivo = $_POST['motivo'];
    $id_usuario = $_SESSION['id_usuario'];

    try {
        // Iniciar transacción para asegurar la integridad de la base de datos
        $conexion->beginTransaction();
        
        // 1. Validar stock actual (FOR UPDATE bloquea la fila momentáneamente para evitar condiciones de carrera)
        $stmtCheck = $conexion->prepare("SELECT stock FROM productos WHERE id_producto = :prod FOR UPDATE");
        $stmtCheck->execute([':prod' => $id_producto]);
        $stock_actual = $stmtCheck->fetchColumn();

        // 2. Comprobar si la cantidad a mermar es lógicamente válida
        if($cantidad > $stock_actual) {
            echo "<script>alert('Error: La cantidad de merma ($cantidad) supera el stock actual ($stock_actual).');</script>";
            $conexion->rollBack();
        } else {
            // 3. Registrar la merma asociándola al usuario en turno
            $stmt = $conexion->prepare("INSERT INTO mermas (id_producto, id_usuario, cantidad, motivo) VALUES (:prod, :usr, :cant, :mot)");
            $stmt->execute([
                ':prod' => $id_producto, 
                ':usr' => $id_usuario, 
                ':cant' => $cantidad, 
                ':mot' => $motivo
            ]);
            
            // 4. Descontar el stock del producto
            $stmtUpdate = $conexion->prepare("UPDATE productos SET stock = stock - :cant WHERE id_producto = :prod");
            $stmtUpdate->execute([
                ':cant' => $cantidad, 
                ':prod' => $id_producto
            ]);
            
            // 5. Confirmar los cambios si todo salió bien
            $conexion->commit();
            echo "<script>alert('Merma registrada y stock actualizado correctamente.');</script>";
        }
    } catch (Exception $e) {
        // Revertir cualquier cambio si ocurre un error en la consulta
        $conexion->rollBack();
        echo "<script>alert('Error crítico al procesar la transacción.');</script>";
    }
}

// Obtener solo los productos que tienen stock disponible para mermar
$productos = $conexion->query("SELECT id_producto, nombre, stock FROM productos WHERE stock > 0")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Mermas - Sistema de Gestión</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <div class="container">
        <h2>Declarar Merma</h2>
        <form method="POST">
            <div class="form-group">
                <label>Producto:</label>
                <select name="id_producto" class="form-control" required>
                    <option value="">Seleccione un producto</option>
                    <?php foreach($productos as $p): ?>
                        <option value="<?php echo $p['id_producto']; ?>">
                            <?php echo htmlspecialchars($p['nombre']) . " (Stock Actual: " . $p['stock'] . ")"; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Cantidad Mermada:</label>
                <input type="number" name="cantidad" min="1" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label>Motivo de la Merma:</label>
                <select name="motivo" class="form-control" required>
                    <option value="Vencimiento">Vencimiento</option>
                    <option value="Daño en Bodega">Daño en Bodega</option>
                    <option value="Daño en Sala">Daño en Sala</option>
                </select>
            </div>
            
            <button type="submit" class="btn">Registrar Merma</button>
            <a href="../../dashboard.php" class="btn btn-danger">Volver al Menú</a>
        </form>
    </div>
</body>
</html>