<?php
session_start();
require_once '../../config/database.php';
if($_SESSION['rol'] != 'Administrador'){ header("Location: ../../dashboard.php"); exit; }

// Obtener lista de trabajadores para el filtro
$trabajadores = $conexion->query("SELECT id_usuario, nombre FROM usuarios")->fetchAll(PDO::FETCH_ASSOC);

// Variables de filtro
$tipo_informe = $_GET['tipo_informe'] ?? 'mermas';
$id_filtro = $_GET['id_usuario'] ?? '';

$resultados = [];

if ($tipo_informe == 'mermas') {
    $sql = "SELECT p.nombre as detalle_1, m.cantidad as detalle_2, m.motivo as detalle_3, m.fecha_registro as fecha, u.nombre as trabajador 
            FROM mermas m 
            JOIN productos p ON m.id_producto = p.id_producto 
            JOIN usuarios u ON m.id_usuario = u.id_usuario ";
    if ($id_filtro != '') { $sql .= " WHERE u.id_usuario = :id "; }
    $sql .= " ORDER BY m.fecha_registro DESC";
} else {
    $sql = "SELECT a.tipo_registro as detalle_1, '-' as detalle_2, '-' as detalle_3, a.fecha_hora as fecha, u.nombre as trabajador 
            FROM asistencia a 
            JOIN usuarios u ON a.id_usuario = u.id_usuario ";
    if ($id_filtro != '') { $sql .= " WHERE u.id_usuario = :id "; }
    $sql .= " ORDER BY a.fecha_hora DESC";
}

$stmt = $conexion->prepare($sql);
if ($id_filtro != '') { $stmt->bindParam(':id', $id_filtro); }
$stmt->execute();
$resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reportes Gerenciales</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <div class="container">
        <h2>Reportes de Gestión</h2>
        
        <!-- Filtros -->
        <form method="GET" style="background: #ecf0f1; padding: 15px; border-radius: 5px; margin-bottom: 20px; display: flex; gap: 10px; align-items: flex-end;">
            <div class="form-group" style="margin-bottom: 0;">
                <label>Tipo de Informe:</label>
                <select name="tipo_informe" class="form-control">
                    <option value="mermas" <?php echo ($tipo_informe == 'mermas') ? 'selected' : ''; ?>>Mermas de Inventario</option>
                    <option value="asistencia" <?php echo ($tipo_informe == 'asistencia') ? 'selected' : ''; ?>>Asistencia del Personal</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label>Trabajador (Opcional):</label>
                <select name="id_usuario" class="form-control">
                    <option value="">Todos los trabajadores</option>
                    <?php foreach($trabajadores as $t): ?>
                        <option value="<?php echo $t['id_usuario']; ?>" <?php echo ($id_filtro == $t['id_usuario']) ? 'selected' : ''; ?>>
                            <?php echo $t['nombre']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn">Generar Reporte</button>
        </form>

        <a href="../../dashboard.php" class="btn btn-danger" style="margin-bottom: 15px;">Volver al Menú</a>
        
        <!-- Tabla de Resultados -->
        <table>
            <thead>
                <tr>
                    <th>Fecha y Hora</th>
                    <th>Trabajador</th>
                    <th><?php echo ($tipo_informe == 'mermas') ? 'Producto' : 'Tipo de Marca'; ?></th>
                    <th><?php echo ($tipo_informe == 'mermas') ? 'Cantidad' : '-'; ?></th>
                    <th><?php echo ($tipo_informe == 'mermas') ? 'Motivo' : '-'; ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if(count($resultados) > 0): ?>
                    <?php foreach($resultados as $r): ?>
                    <tr>
                        <td><?php echo $r['fecha']; ?></td>
                        <td><?php echo $r['trabajador']; ?></td>
                        <td><?php echo $r['detalle_1']; ?></td>
                        <td><?php echo $r['detalle_2']; ?></td>
                        <td><?php echo $r['detalle_3']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align:center;">No hay registros para este filtro.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>