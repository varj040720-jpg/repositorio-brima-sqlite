<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'conexion.php';

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

$AREAS_VALIDAS = ['fisioterapia', 'medicina', 'nutricion'];

function nombreServicio($conexion, $area, $servicio_id) {
    if ($area === 'fisioterapia') {
        $stmt = $conexion->prepare("SELECT fisioterapia AS nombre, precio FROM servicios_fisioterapia WHERE id = ?");
    } elseif ($area === 'medicina') {
        $stmt = $conexion->prepare("SELECT nombre, precio FROM servicios_medicina WHERE id = ?");
    } else {
        $stmt = $conexion->prepare("SELECT nombre, precio FROM servicios_nutricion WHERE id = ?");
    }
    $stmt->execute([$servicio_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function serviciosDelCupon($conexion, $cupon_id, $area) {
    $stmt = $conexion->prepare("SELECT servicio_id FROM cupon_servicios WHERE cupon_id = ? ORDER BY servicio_id");
    $stmt->execute([$cupon_id]);
    $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    $detalle = [];
    $total = 0.0;
    foreach ($ids as $sid) {
        $s = nombreServicio($conexion, $area, $sid);
        if ($s) {
            $precio = (float)$s['precio'];
            $detalle[] = ['id' => $sid, 'nombre' => $s['nombre'], 'precio' => $precio];
            $total += $precio;
        }
    }
    return ['ids' => $ids, 'detalle' => $detalle, 'total' => $total];
}

function enriquecerCupon($conexion, &$c) {
    $serv = serviciosDelCupon($conexion, $c['id'], $c['area']);
    $c['servicios_ids'] = $serv['ids'];
    $c['servicios_detalle'] = $serv['detalle'];
    $c['servicios_total'] = $serv['total'];
    $nombres = array_map(function ($s) { return $s['nombre']; }, $serv['detalle']);
    $c['servicio_nombre'] = $nombres ? implode(', ', $nombres) : '(sin servicios)';
    $c['servicio_precio'] = $serv['total'];
    $c['servicio_id'] = $serv['ids'][0] ?? null;

    $c['estado'] = 'Disponible';
    if ((int)$c['usado'] === 1) $c['estado'] = 'Usado';
    elseif ((int)$c['activo'] !== 1) $c['estado'] = 'Inactivo';
    elseif (strtotime($c['fecha_caducidad']) < strtotime(date('Y-m-d'))) $c['estado'] = 'Caducado';
}

if ($method === 'GET') {
    if ($action === 'listar') {
        try {
            $area = $_GET['area'] ?? '';
            $soloDisponibles = isset($_GET['disponibles']) && $_GET['disponibles'] === '1';
            $sql = "SELECT c.* FROM cupones c WHERE 1=1";
            $params = [];
            if (in_array($area, $AREAS_VALIDAS, true)) {
                $sql .= " AND c.area = ?";
                $params[] = $area;
            }
            if ($soloDisponibles) {
                $sql .= " AND c.activo = 1 AND c.usado = 0 AND date(c.fecha_caducidad) >= date('now')";
            }
            $sql .= " ORDER BY c.id DESC";
            $stmt = $conexion->prepare($sql);
            $stmt->execute($params);
            $cupones = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($cupones as &$c) { enriquecerCupon($conexion, $c); }
            unset($c);
            echo json_encode(["status" => "success", "data" => $cupones]);
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
        exit;
    }

    if ($action === 'obtener') {
        $id = (int)($_GET['id'] ?? 0);
        try {
            $stmt = $conexion->prepare("SELECT * FROM cupones WHERE id = ?");
            $stmt->execute([$id]);
            $c = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($c) {
                enriquecerCupon($conexion, $c);
                echo json_encode(["status" => "success", "data" => $c]);
            } else {
                echo json_encode(["status" => "error", "message" => "Cupón no encontrado"]);
            }
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
        exit;
    }

    if ($action === 'validar') {
        $folio = strtoupper(trim($_GET['folio'] ?? $_GET['cupon'] ?? ''));
        $area  = strtolower(trim($_GET['area'] ?? ''));
        $paciente_id = (int)($_GET['paciente_id'] ?? 0);

        if ($folio === '') {
            echo json_encode(["status" => "error", "message" => "Ingresa el número de folio del cupón."]);
            exit;
        }
        if (!in_array($area, $AREAS_VALIDAS, true)) {
            echo json_encode(["status" => "error", "message" => "Área inválida."]);
            exit;
        }

        try {
            $stmt = $conexion->prepare("SELECT * FROM cupones WHERE folio = ? AND area = ?");
            $stmt->execute([$folio, $area]);
            $c = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$c) {
                echo json_encode(["status" => "error", "message" => "Cupón no registrado en la base de datos para esta área."]);
                exit;
            }
            if ((int)$c['activo'] !== 1) {
                echo json_encode(["status" => "error", "message" => "Este cupón está inactivo."]);
                exit;
            }
            if ((int)$c['usado'] === 1) {
                if (!($paciente_id > 0 && (int)$c['paciente_id'] === $paciente_id)) {
                    echo json_encode(["status" => "error", "message" => "Este cupón ya fue utilizado."]);
                    exit;
                }
            }
            if (strtotime($c['fecha_caducidad']) < strtotime(date('Y-m-d'))) {
                $fcFmt = date('d/m/Y', strtotime($c['fecha_caducidad']));
                echo json_encode(["status" => "error", "message" => "Este cupón caducó el $fcFmt y no se puede utilizar."]);
                exit;
            }

            $serv = serviciosDelCupon($conexion, $c['id'], $c['area']);
            if (empty($serv['ids'])) {
                echo json_encode(["status" => "error", "message" => "El cupón no tiene servicios autorizados."]);
                exit;
            }

            $nombres = array_map(function ($s) {
                return $s['nombre'] . ' ($' . number_format($s['precio'], 2) . ')';
            }, $serv['detalle']);

            echo json_encode([
                "status" => "success",
                "message" => "Cupón válido. Descuenta: " . implode(', ', $nombres) . ". Total: $" . number_format($serv['total'], 2) . ".",
                "data" => [
                    "folio" => $c['folio'],
                    "area" => $c['area'],
                    "servicios_ids" => $serv['ids'],
                    "servicios_detalle" => $serv['detalle'],
                    "servicios_total" => $serv['total'],
                    "servicio_id" => $serv['ids'][0],
                    "servicio_nombre" => implode(', ', array_column($serv['detalle'], 'nombre')),
                    "servicio_precio" => $serv['total'],
                    "fecha_caducidad" => $c['fecha_caducidad']
                ]
            ]);
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
        exit;
    }
}

if ($method === 'POST') {
    try {
        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $folio = strtoupper(trim($_POST['folio'] ?? ''));
        $area = strtolower(trim($_POST['area'] ?? ''));
        $fecha_caducidad = trim($_POST['fecha_caducidad'] ?? '');
        $nota = trim($_POST['nota'] ?? '');
        $activo = isset($_POST['activo']) ? (int)$_POST['activo'] : 1;

        $servicios_ids = $_POST['servicios_ids'] ?? [];
        if (is_string($servicios_ids)) {
            $servicios_ids = array_filter(array_map('intval', explode(',', $servicios_ids)));
        } else {
            $servicios_ids = array_values(array_unique(array_filter(array_map('intval', (array)$servicios_ids))));
        }

        if ($folio === '' || !preg_match('/^[A-Z0-9]{3,20}$/', $folio)) {
            echo json_encode(["status" => "error", "message" => "El folio debe tener entre 3 y 20 caracteres alfanuméricos (letras y/o números)."]);
            exit;
        }
        if (!in_array($area, $AREAS_VALIDAS, true)) {
            echo json_encode(["status" => "error", "message" => "Selecciona el área (fisioterapia, medicina o nutrición)."]);
            exit;
        }
        if (empty($servicios_ids)) {
            echo json_encode(["status" => "error", "message" => "Selecciona al menos un servicio autorizado para este cupón."]);
            exit;
        }
        if ($fecha_caducidad === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_caducidad)) {
            echo json_encode(["status" => "error", "message" => "Indica una fecha de caducidad válida (AAAA-MM-DD)."]);
            exit;
        }

        foreach ($servicios_ids as $sid) {
            if (!nombreServicio($conexion, $area, $sid)) {
                echo json_encode(["status" => "error", "message" => "El servicio #$sid no existe en el área $area."]);
                exit;
            }
        }

        $stmtDup = $conexion->prepare("SELECT id FROM cupones WHERE folio = ? AND (? IS NULL OR id != ?)");
        $stmtDup->execute([$folio, $id, $id]);
        if ($stmtDup->fetch()) {
            echo json_encode(["status" => "error", "message" => "Ya existe un cupón con el folio \"$folio\"."]);
            exit;
        }

        $conexion->beginTransaction();

        if ($id) {
            $check = $conexion->prepare("SELECT usado FROM cupones WHERE id=?");
            $check->execute([$id]);
            $row = $check->fetch();
            if (!$row) {
                $conexion->rollBack();
                echo json_encode(["status" => "error", "message" => "Cupón no encontrado."]);
                exit;
            }
            if ((int)$row['usado'] === 1) {
                $conexion->rollBack();
                echo json_encode(["status" => "error", "message" => "No se puede editar un cupón ya utilizado."]);
                exit;
            }

            $stmt = $conexion->prepare("UPDATE cupones SET folio=?, area=?, fecha_caducidad=?, nota=?, activo=? WHERE id=?");
            $stmt->execute([$folio, $area, $fecha_caducidad, $nota, $activo, $id]);
            $conexion->prepare("DELETE FROM cupon_servicios WHERE cupon_id = ?")->execute([$id]);
            $ins = $conexion->prepare("INSERT INTO cupon_servicios (cupon_id, servicio_id) VALUES (?, ?)");
            foreach ($servicios_ids as $sid) { $ins->execute([$id, $sid]); }
            $conexion->commit();
            echo json_encode(["status" => "success", "message" => "Cupón actualizado correctamente."]);
        } else {
            $stmt = $conexion->prepare("INSERT INTO cupones (folio, area, fecha_caducidad, nota, activo) VALUES (?,?,?,?,?)");
            $stmt->execute([$folio, $area, $fecha_caducidad, $nota, $activo]);
            $newId = (int)$conexion->lastInsertId();
            $ins = $conexion->prepare("INSERT INTO cupon_servicios (cupon_id, servicio_id) VALUES (?, ?)");
            foreach ($servicios_ids as $sid) { $ins->execute([$newId, $sid]); }
            $conexion->commit();
            echo json_encode(["status" => "success", "message" => "Cupón registrado correctamente.", "id" => $newId]);
        }
    } catch (Exception $e) {
        if ($conexion->inTransaction()) $conexion->rollBack();
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    exit;
}

if ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        echo json_encode(["status" => "error", "message" => "ID inválido."]);
        exit;
    }
    try {
        $stmt = $conexion->prepare("SELECT usado FROM cupones WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            echo json_encode(["status" => "error", "message" => "Cupón no encontrado."]);
            exit;
        }
        if ((int)$row['usado'] === 1) {
            $conexion->prepare("UPDATE cupones SET activo = 0 WHERE id = ?")->execute([$id]);
            echo json_encode(["status" => "success", "message" => "Cupón usado: se desactivó (se conserva el historial)."]);
        } else {
            $conexion->prepare("DELETE FROM cupon_servicios WHERE cupon_id = ?")->execute([$id]);
            $conexion->prepare("DELETE FROM cupones WHERE id = ?")->execute([$id]);
            echo json_encode(["status" => "success", "message" => "Cupón eliminado."]);
        }
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    exit;
}

echo json_encode(["status" => "error", "message" => "Acción no válida."]);
?>
