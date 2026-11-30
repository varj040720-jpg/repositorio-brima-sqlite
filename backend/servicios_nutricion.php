<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'conexion.php';

// Migración automática compatible con SQLite: agrega color sin borrar servicios existentes.
try {
    $cols = $conexion->query("PRAGMA table_info(servicios_nutricion)")->fetchAll(PDO::FETCH_ASSOC);
    $names = array_column($cols, 'name');
    if (!in_array('color', $names, true)) $conexion->exec("ALTER TABLE servicios_nutricion ADD COLUMN color TEXT NOT NULL DEFAULT 'rojo'");
    // Ajustar nombres/precios de servicios heredados para conservar sus IDs y expedientes.
    $conexion->exec("UPDATE servicios_nutricion SET nombre='Valoración integral de nutrición primera valoración', precio=400, descripcion='Primera valoración integral', color='rojo' WHERE lower(nombre)=lower('Consulta nutricional inicial')");
    $conexion->exec("UPDATE servicios_nutricion SET nombre='Plan de alimentación personalizado', precio=215, color='verde' WHERE lower(nombre)=lower('Plan alimenticio personalizado')");
    $conexion->exec("UPDATE servicios_nutricion SET nombre='Seguimiento nutricional', precio=350, color='rojo' WHERE lower(nombre)=lower('Seguimiento nutricional')");
    // Completar catálogo nutricional solicitado; no duplica nombres ya registrados.
    $catalogo = [
      ['Valoración integral de nutrición primera valoración',400,'Primera valoración integral','rojo'],
      ['Valoración integral de nutrición seguimiento',340,'Seguimiento integral','rojo'],
      ['Valoración antropométrica y composición corporal',55,'','verde'],
      ['Cálculo de requerimiento energético',75,'','verde'],
      ['Educación alimentaria (pláticas o asesoría)',65,'','verde'],
      ['Plan de alimentación personalizado',215,'','verde'],
      ['Seguimiento nutricional',350,'Control de avance y ajuste de plan','rojo'],
      ['Nutrición deportiva y guía de suplementación para deportistas',0,'Servicio elegible para descuento familiar y FitLine. Configurar precio antes de cobrar.','rojo'],
      ['Nutrición infantil',0,'Servicio elegible para descuento familiar. Configurar precio antes de cobrar.','rojo'],
      ['Nutrición durante el embarazo',0,'Servicio elegible para descuento familiar. Configurar precio antes de cobrar.','rojo']
    ];
    $buscar = $conexion->prepare("SELECT id FROM servicios_nutricion WHERE lower(nombre)=lower(?) LIMIT 1");
    $insertar = $conexion->prepare("INSERT INTO servicios_nutricion (nombre,precio,descripcion,color) VALUES (?,?,?,?)");
    $actualizarColor = $conexion->prepare("UPDATE servicios_nutricion SET color=? WHERE id=?");
    foreach ($catalogo as $item) {
      $buscar->execute([$item[0]]); $sid = $buscar->fetchColumn();
      if (!$sid) $insertar->execute($item);
      else if ($item[0] === 'Valoración integral de nutrición seguimiento' || $item[0] === 'Valoración integral de nutrición primera valoración') $actualizarColor->execute([$item[3],$sid]);
    }
} catch (Exception $migrationError) { /* El endpoint devolverá el error real si no puede continuar. */ }

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if ($action === 'listar') {
        try {
            $stmt = $conexion->query("SELECT * FROM servicios_nutricion WHERE activo = 1 ORDER BY nombre ASC");
            $servicios = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(["status" => "success", "data" => $servicios]);
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
        exit;
    }
}

if ($method === 'POST') {
    try {
        $id = $_POST['id'] ?? null;
        $nombre = trim($_POST['nombre'] ?? '');
        $precio = $_POST['precio'] ?? 0;
        $descripcion = $_POST['descripcion'] ?? null;
        $color = strtolower(trim($_POST['color'] ?? 'rojo'));
        if (!in_array($color, ['rojo','azul','verde','amarillo','rosa','morado','gris'], true)) $color = 'rojo';

        if (empty($nombre)) {
            echo json_encode(["status" => "error", "message" => "El nombre del servicio es obligatorio"]);
            exit;
        }

        if (!empty($id)) {
            $sql = "UPDATE servicios_nutricion SET nombre = ?, precio = ?, descripcion = ?, color = ? WHERE id = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$nombre, $precio, $descripcion, $color, $id]);
            $mensaje = "Servicio actualizado correctamente";
        } else {
            $sql = "INSERT INTO servicios_nutricion (nombre, precio, descripcion, color) VALUES (?, ?, ?, ?)";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$nombre, $precio, $descripcion, $color]);
            $mensaje = "Servicio creado correctamente";
        }
        echo json_encode(["status" => "success", "message" => $mensaje]);
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => "Error al guardar: " . $e->getMessage()]);
    }
    exit;
}

if ($method === 'DELETE') {
    // Migración automática compatible con SQLite: agrega color sin borrar servicios existentes.
try {
    $cols = $conexion->query("PRAGMA table_info(servicios_nutricion)")->fetchAll(PDO::FETCH_ASSOC);
    $names = array_column($cols, 'name');
    if (!in_array('color', $names, true)) $conexion->exec("ALTER TABLE servicios_nutricion ADD COLUMN color TEXT NOT NULL DEFAULT 'rojo'");
    // Ajustar nombres/precios de servicios heredados para conservar sus IDs y expedientes.
    $conexion->exec("UPDATE servicios_nutricion SET nombre='Valoración integral de nutrición primera valoración', precio=400, descripcion='Primera valoración integral', color='rojo' WHERE lower(nombre)=lower('Consulta nutricional inicial')");
    $conexion->exec("UPDATE servicios_nutricion SET nombre='Plan de alimentación personalizado', precio=215, color='verde' WHERE lower(nombre)=lower('Plan alimenticio personalizado')");
    $conexion->exec("UPDATE servicios_nutricion SET nombre='Seguimiento nutricional', precio=350, color='rojo' WHERE lower(nombre)=lower('Seguimiento nutricional')");
    // Completar catálogo nutricional solicitado; no duplica nombres ya registrados.
    $catalogo = [
      ['Valoración integral de nutrición primera valoración',400,'Primera valoración integral','rojo'],
      ['Valoración integral de nutrición seguimiento',340,'Seguimiento integral','rojo'],
      ['Valoración antropométrica y composición corporal',55,'','verde'],
      ['Cálculo de requerimiento energético',75,'','verde'],
      ['Educación alimentaria (pláticas o asesoría)',65,'','verde'],
      ['Plan de alimentación personalizado',215,'','verde'],
      ['Seguimiento nutricional',350,'Control de avance y ajuste de plan','rojo'],
      ['Nutrición deportiva y guía de suplementación para deportistas',0,'Servicio elegible para descuento familiar y FitLine. Configurar precio antes de cobrar.','rojo'],
      ['Nutrición infantil',0,'Servicio elegible para descuento familiar. Configurar precio antes de cobrar.','rojo'],
      ['Nutrición durante el embarazo',0,'Servicio elegible para descuento familiar. Configurar precio antes de cobrar.','rojo']
    ];
    $buscar = $conexion->prepare("SELECT id FROM servicios_nutricion WHERE lower(nombre)=lower(?) LIMIT 1");
    $insertar = $conexion->prepare("INSERT INTO servicios_nutricion (nombre,precio,descripcion,color) VALUES (?,?,?,?)");
    $actualizarColor = $conexion->prepare("UPDATE servicios_nutricion SET color=? WHERE id=?");
    foreach ($catalogo as $item) {
      $buscar->execute([$item[0]]); $sid = $buscar->fetchColumn();
      if (!$sid) $insertar->execute($item);
      else if ($item[0] === 'Valoración integral de nutrición seguimiento' || $item[0] === 'Valoración integral de nutrición primera valoración') $actualizarColor->execute([$item[3],$sid]);
    }
} catch (Exception $migrationError) { /* El endpoint devolverá el error real si no puede continuar. */ }

$action = $_GET['action'] ?? '';
    $id = $_GET['id'] ?? 0;

    if ($action === 'eliminar' && !empty($id)) {
        try {
            $stmtCheck = $conexion->prepare("SELECT COUNT(*) FROM paciente_servicios_nutricion WHERE servicio_id = ?");
            $stmtCheck->execute([$id]);
            if ($stmtCheck->fetchColumn() > 0) {
                echo json_encode(["status" => "error", "message" => "No se puede eliminar: el servicio está asociado a expedientes."]);
                exit;
            }
            $stmt = $conexion->prepare("DELETE FROM servicios_nutricion WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(["status" => "success", "message" => "Servicio eliminado correctamente"]);
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
        exit;
    }
}
?>
