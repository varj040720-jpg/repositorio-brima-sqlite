<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'conexion.php';

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if ($action === 'listar') {
        try {
            $stmt = $conexion->query("SELECT * FROM servicios_medicina WHERE activo = 1 ORDER BY nombre ASC");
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

        if (empty($nombre)) {
            echo json_encode(["status" => "error", "message" => "El nombre del servicio es obligatorio"]);
            exit;
        }

        if (!empty($id)) {
            $sql = "UPDATE servicios_medicina SET nombre = ?, precio = ?, descripcion = ? WHERE id = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$nombre, $precio, $descripcion, $id]);
            $mensaje = "Servicio actualizado correctamente";
        } else {
            $sql = "INSERT INTO servicios_medicina (nombre, precio, descripcion) VALUES (?, ?, ?)";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$nombre, $precio, $descripcion]);
            $mensaje = "Servicio creado correctamente";
        }
        echo json_encode(["status" => "success", "message" => $mensaje]);
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => "Error al guardar: " . $e->getMessage()]);
    }
    exit;
}

if ($method === 'DELETE') {
    $action = $_GET['action'] ?? '';
    $id = $_GET['id'] ?? 0;

    if ($action === 'eliminar' && !empty($id)) {
        try {
            $stmtCheck = $conexion->prepare("SELECT COUNT(*) FROM paciente_servicios_medicina WHERE servicio_id = ?");
            $stmtCheck->execute([$id]);
            if ($stmtCheck->fetchColumn() > 0) {
                echo json_encode(["status" => "error", "message" => "No se puede eliminar: el servicio está asociado a expedientes."]);
                exit;
            }
            $stmt = $conexion->prepare("DELETE FROM servicios_medicina WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(["status" => "success", "message" => "Servicio eliminado correctamente"]);
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
        exit;
    }
}
?>
