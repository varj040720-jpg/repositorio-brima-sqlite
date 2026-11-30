<?php
header('Content-Type: application/json');
include_once 'conexion.php';
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// ==========================================
// PETICIONES GET (LISTAR Y OBTENER DETALLE) servicios.php
// ==========================================
if ($method === 'GET') {
    if ($action === 'listar') {
        try {
            $stmt = $conexion->query("SELECT * FROM servicios_fisioterapia ORDER BY id DESC");
            $servicios = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(["status" => "success", "data" => $servicios]);
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
        exit;
    } 
    
    elseif ($action === 'obtener') {
        $id = $_GET['id'] ?? 0;
        try {
            $stmt = $conexion->prepare("SELECT * FROM servicios_fisioterapia WHERE id = ?");
            $stmt->execute([$id]);
            $servicio = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($servicio) {
                echo json_encode(["status" => "success", "data" => $servicio]);
            } else {
                echo json_encode(["status" => "error", "message" => "Servicio no encontrado"]);
            }
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
        exit;
    }
}

// ==========================================
// PETICIONES POST (CREAR / EDITAR SERVICIO)
// ==========================================
if ($method === 'POST') {
    try {
        $id = $_POST['id'] ?? null;
        $fisioterapia = $_POST['fisioterapia'] ?? '';
        $precio = $_POST['precio'] ?? 0;
        $color = $_POST['color'] ?? 'rosa'; // Recibe el color ('rojo', 'rosa', 'azul') por defecto rosa

        if (empty($fisioterapia)) {
            echo json_encode(["status" => "error", "message" => "El nombre del servicio es obligatorio"]);
            exit;
        }

        if (!empty($id)) {
            // === ACTUALIZAR SERVICIO EXISTENTE ===
            $sql = "UPDATE servicios_fisioterapia SET fisioterapia = ?, precio = ?, color = ? WHERE id = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$fisioterapia, $precio, $color, $id]);
            $mensaje = "Servicio actualizado correctamente";
        } else {
            // === CREAR NUEVO SERVICIO ===
            $sql = "INSERT INTO servicios_fisioterapia (fisioterapia, precio, color) VALUES (?, ?, ?)";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([$fisioterapia, $precio, $color]);
            $mensaje = "Servicio creado correctamente";
        }

        echo json_encode(["status" => "success", "message" => $mensaje]);

    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => "Error al guardar el servicio: " . $e->getMessage()]);
    }
    exit;
}

// ==========================================
// PETICIONES DELETE (ELIMINAR SERVICIO)
// ==========================================
if ($method === 'DELETE') {
    $action = $_GET['action'] ?? '';
    $id = $_GET['id'] ?? 0;

    if ($action === 'eliminar' && !empty($id)) {
        try {
            // Verificamos opcionalmente si está en uso antes de borrar (opcional pero recomendado)
            $stmtCheck = $conexion->prepare("SELECT COUNT(*) FROM paciente_servicios WHERE servicio_id = ?");
            $stmtCheck->execute([$id]);
            $enUso = $stmtCheck->fetchColumn();

            if ($enUso > 0) {
                echo json_encode(["status" => "error", "message" => "No se puede eliminar el servicio porque está asociado a expedientes de pacientes."]);
                exit;
            }

            $stmt = $conexion->prepare("DELETE FROM servicios_fisioterapia WHERE id = ?");
            $stmt->execute([$id]);

            echo json_encode(["status" => "success", "message" => "Servicio eliminado correctamente"]);
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => "Error al eliminar: " . $e->getMessage()]);
        }
        exit;
    }
}
?>