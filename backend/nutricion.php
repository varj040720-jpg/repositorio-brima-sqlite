<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'conexion.php';
// Migraciones compatibles con bases SQLite ya existentes.
try {
    $colsNutri = array_column($conexion->query("PRAGMA table_info(pacientes_nutricion)")->fetchAll(PDO::FETCH_ASSOC), 'name');
    foreach (['tipo_descuento_nutri' => "TEXT NOT NULL DEFAULT 'ninguno'", 'sesiones_rojas_confirmadas' => 'INTEGER NOT NULL DEFAULT 0', 'familiar_directiva' => 'INTEGER NOT NULL DEFAULT 0', 'fitline_comprobante' => 'INTEGER NOT NULL DEFAULT 0'] as $col => $def) {
        if (!in_array($col, $colsNutri, true)) $conexion->exec("ALTER TABLE pacientes_nutricion ADD COLUMN $col $def");
    }
} catch (Exception $e) { /* La consulta/guardado devuelve el error si la migración falla. */ }


$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if ($action === 'listar') {
        try {
            $sql = "
                SELECT p.*,
                       GROUP_CONCAT(s.nombre, ', ') AS servicios
                FROM pacientes_nutricion p
                LEFT JOIN paciente_servicios_nutricion ps ON p.id = ps.paciente_id
                LEFT JOIN servicios_nutricion s ON ps.servicio_id = s.id
                GROUP BY p.id
                ORDER BY p.id DESC
            ";
            $stmt = $conexion->query($sql);
            $pacientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(["status" => "success", "data" => $pacientes]);
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
        exit;
    }

    if ($action === 'obtener' || $action === 'obtener_detalle') {
        $id = $_GET['id'] ?? 0;
        try {
            $stmt = $conexion->prepare("SELECT * FROM pacientes_nutricion WHERE id = ?");
            $stmt->execute([$id]);
            $paciente = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($paciente) {
                $stmtIds = $conexion->prepare("SELECT servicio_id FROM paciente_servicios_nutricion WHERE paciente_id = ?");
                $stmtIds->execute([$id]);
                $paciente['servicios_ids'] = $stmtIds->fetchAll(PDO::FETCH_COLUMN);

                $stmtServ = $conexion->prepare("
                    SELECT s.id, s.nombre, s.precio
                    FROM paciente_servicios_nutricion ps
                    JOIN servicios_nutricion s ON ps.servicio_id = s.id
                    WHERE ps.paciente_id = ?
                ");
                $stmtServ->execute([$id]);
                $paciente['servicios_detalle'] = $stmtServ->fetchAll(PDO::FETCH_ASSOC);

                echo json_encode(["status" => "success", "data" => $paciente]);
            } else {
                echo json_encode(["status" => "error", "message" => "Paciente no encontrado"]);
            }
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
        exit;
    }

    if ($action === 'validar_cupon') {
        $folio = strtoupper(trim($_GET['cupon'] ?? ''));
        $paciente_id = (int)($_GET['paciente_id'] ?? 0);

        if ($folio === '') {
            echo json_encode(["status" => "error", "message" => "Ingresa el folio del cupón."]);
            exit;
        }

        try {
            $stmt = $conexion->prepare("SELECT * FROM cupones WHERE folio = ? AND area = 'nutricion'");
            $stmt->execute([$folio]);
            $c = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$c) {
                echo json_encode(["status" => "error", "message" => "Cupón no registrado en la base de datos para Nutrición."]);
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
                $fc = $c['fecha_caducidad'];
                $fcFmt = date('d/m/Y', strtotime($fc));
                echo json_encode(["status" => "error", "message" => "Este cupón caducó el $fcFmt y no se puede utilizar."]);
                exit;
            }

            $stmtIds = $conexion->prepare("SELECT servicio_id FROM cupon_servicios WHERE cupon_id = ?");
            $stmtIds->execute([$c['id']]);
            $servIds = array_map('intval', $stmtIds->fetchAll(PDO::FETCH_COLUMN));
            if (empty($servIds)) {
                echo json_encode(["status" => "error", "message" => "El cupón no tiene servicios autorizados."]);
                exit;
            }

            $detalle = [];
            $total = 0.0;
            $nombres = [];
            foreach ($servIds as $sid) {
                $stmtS = $conexion->prepare("SELECT nombre, precio FROM servicios_nutricion WHERE id = ?");
                $stmtS->execute([$sid]);
                $serv = $stmtS->fetch(PDO::FETCH_ASSOC);
                if ($serv) {
                    $precio = (float)$serv['precio'];
                    $detalle[] = ['id' => $sid, 'nombre' => $serv['nombre'], 'precio' => $precio];
                    $total += $precio;
                    $nombres[] = $serv['nombre'] . ' ($' . number_format($precio, 2) . ')';
                }
            }
            if (empty($detalle)) {
                echo json_encode(["status" => "error", "message" => "Los servicios del cupón ya no existen."]);
                exit;
            }

            echo json_encode([
                "status" => "success",
                "message" => "Cupón válido. Descuenta: " . implode(', ', $nombres) . ". Total: $" . number_format($total, 2) . ".",
                "data" => [
                    "folio" => $c['folio'],
                    "servicios_ids" => $servIds,
                    "servicios_detalle" => $detalle,
                    "servicios_total" => $total,
                    "servicio_id" => $servIds[0],
                    "servicio_nombre" => implode(', ', array_column($detalle, 'nombre')),
                    "servicio_precio" => $total,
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
        $id = $_POST['id'] ?? null;
        $fecha = $_POST['fecha'] ?? null;
        $hora = $_POST['hora'] ?? null;
        $nombre = trim($_POST['nombre'] ?? '');
        $telefono = $_POST['telefono'] ?? null;
        $peso = $_POST['peso'] ?? null;
        $talla = $_POST['talla'] ?? null;
        $imc = $_POST['imc'] ?? null;
        $objetivo = $_POST['objetivo'] ?? null;
        $plan_alimenticio = $_POST['plan_alimenticio'] ?? null;
        $nota_especial = $_POST['nota_especial'] ?? null;
        $precio_pagar = $_POST['precio_pagar'] ?? 0;
        $pago = $_POST['pago'] ?? 0;
        $asistio = $_POST['asistio'] ?? 'Pendiente';
        $monto_descuento = $_POST['monto_descuento'] ?? 0.00;
        $servicios_ids = $_POST['servicios_ids'] ?? [];
        $tipo_descuento_nutri = $_POST['tipo_descuento_nutri'] ?? 'ninguno';
        if (!in_array($tipo_descuento_nutri, ['ninguno','clinica','familiar','personal_familiar','fitline'], true)) $tipo_descuento_nutri = 'ninguno';
        $sesiones_rojas_confirmadas = !empty($_POST['sesiones_rojas_confirmadas']) ? 1 : 0;
        $familiar_directiva = !empty($_POST['familiar_directiva']) ? 1 : 0;
        $fitline_comprobante = !empty($_POST['fitline_comprobante']) ? 1 : 0;

        $cupon = !empty($_POST['cupon']) ? strtoupper(trim($_POST['cupon'])) : null;
        $es_gratuito = 0;
        $servicio_descuento_id = !empty($_POST['servicio_descuento_id']) ? (int)$_POST['servicio_descuento_id'] : null;
        $cuponRow = null;

        if ($cupon !== null) {
            $stmtC = $conexion->prepare("SELECT * FROM cupones WHERE folio = ? AND area = 'nutricion'");
            $stmtC->execute([$cupon]);
            $cuponRow = $stmtC->fetch(PDO::FETCH_ASSOC);

            if (!$cuponRow) {
                echo json_encode(["status" => "error", "message" => "Cupón no registrado en la base de datos para Nutrición."]);
                exit;
            }
            if ((int)$cuponRow['activo'] !== 1) {
                echo json_encode(["status" => "error", "message" => "Este cupón está inactivo."]);
                exit;
            }
            if ((int)$cuponRow['usado'] === 1) {
                $mismo = !empty($id) && (int)$cuponRow['paciente_id'] === (int)$id;
                if (!$mismo) {
                    echo json_encode(["status" => "error", "message" => "Este cupón ya fue utilizado."]);
                    exit;
                }
            }
            if (strtotime($cuponRow['fecha_caducidad']) < strtotime(date('Y-m-d'))) {
                $fc = $cuponRow['fecha_caducidad'];
                $fcFmt = date('d/m/Y', strtotime($fc));
                echo json_encode(["status" => "error", "message" => "Este cupón caducó el $fcFmt y no se puede utilizar."]);
                exit;
            }

            $es_gratuito = 1;
            $stmtIds = $conexion->prepare("SELECT servicio_id FROM cupon_servicios WHERE cupon_id = ?");
            $stmtIds->execute([$cuponRow['id']]);
            $cuponServIds = array_map('intval', $stmtIds->fetchAll(PDO::FETCH_COLUMN));
            $servicio_descuento_id = $cuponServIds[0] ?? null;

            $totalDesc = 0.0;
            foreach ($cuponServIds as $sid) {
                $stmtPrecio = $conexion->prepare("SELECT precio FROM servicios_nutricion WHERE id = ?");
                $stmtPrecio->execute([$sid]);
                $totalDesc += (float)($stmtPrecio->fetchColumn() ?: 0);
            }
            if ($totalDesc > 0 && (float)$monto_descuento <= 0) {
                $monto_descuento = $totalDesc;
            }
        }

        if (empty($nombre)) {
            echo json_encode(["status" => "error", "message" => "El nombre del paciente es obligatorio"]);
            exit;
        }

        
        // Bloquear mismo fecha + hora (otro registro)
        if (!empty($fecha) && !empty($hora)) {
            $horaNorm = substr(trim($hora), 0, 5);
            $sqlDup = "SELECT id, nombre FROM pacientes_nutricion WHERE fecha = ? AND substr(hora, 1, 5) = ?";
            $paramsDup = [$fecha, $horaNorm];
            if (!empty($id)) {
                $sqlDup .= " AND id != ?";
                $paramsDup[] = $id;
            }
            $sqlDup .= " LIMIT 1";
            $stmtDup = $conexion->prepare($sqlDup);
            $stmtDup->execute($paramsDup);
            $ocupado = $stmtDup->fetch(PDO::FETCH_ASSOC);
            if ($ocupado) {
                echo json_encode([
                    "status" => "error",
                    "message" => "Ya hay una cita el $fecha a las $horaNorm (Nutrición: " . $ocupado['nombre'] . "). Elige otra hora."
                ]);
                exit;
            }
        }

        $conexion->beginTransaction();

        if (!empty($id)) {
            $sql = "UPDATE pacientes_nutricion SET
                    fecha = ?, hora = ?, nombre = ?, telefono = ?,
                    peso = ?, talla = ?, imc = ?, objetivo = ?, plan_alimenticio = ?,
                    nota_especial = ?, precio_pagar = ?, pago = ?, asistio = ?,
                    monto_descuento = ?, cupon = ?, es_gratuito = ?, servicio_descuento_id = ?, tipo_descuento_nutri = ?, sesiones_rojas_confirmadas = ?, familiar_directiva = ?, fitline_comprobante = ?
                    WHERE id = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([
                $fecha, $hora, $nombre, $telefono,
                $peso, $talla, $imc, $objetivo, $plan_alimenticio,
                $nota_especial, $precio_pagar, $pago, $asistio,
                $monto_descuento, $cupon, $es_gratuito, $servicio_descuento_id, $tipo_descuento_nutri, $sesiones_rojas_confirmadas, $familiar_directiva, $fitline_comprobante, $id
            ]);
            $stmtDel = $conexion->prepare("DELETE FROM paciente_servicios_nutricion WHERE paciente_id = ?");
            $stmtDel->execute([$id]);
            $paciente_id = $id;
        } else {
            $sql = "INSERT INTO pacientes_nutricion
                    (fecha, hora, nombre, telefono, peso, talla, imc, objetivo, plan_alimenticio,
                     nota_especial, precio_pagar, pago, asistio, monto_descuento, cupon, es_gratuito, servicio_descuento_id, tipo_descuento_nutri, sesiones_rojas_confirmadas, familiar_directiva, fitline_comprobante)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([
                $fecha, $hora, $nombre, $telefono,
                $peso, $talla, $imc, $objetivo, $plan_alimenticio,
                $nota_especial, $precio_pagar, $pago, $asistio,
                $monto_descuento, $cupon, $es_gratuito, $servicio_descuento_id, $tipo_descuento_nutri, $sesiones_rojas_confirmadas, $familiar_directiva, $fitline_comprobante
            ]);
            $paciente_id = $conexion->lastInsertId();
        }

        // Borrar cupón al usarlo
        if ($es_gratuito === 1 && $cupon !== null && $cuponRow) {
            $cid = (int)$cuponRow['id'];
            $conexion->prepare("DELETE FROM cupon_servicios WHERE cupon_id = ?")->execute([$cid]);
            $conexion->prepare("DELETE FROM cupones WHERE id = ?")->execute([$cid]);
            $conexion->prepare("DELETE FROM cupones_usados WHERE codigo = ? OR paciente_id = ?")->execute([$cupon, $paciente_id]);
        }

        if (!empty($servicios_ids)) {
            $stmtPivot = $conexion->prepare("INSERT INTO paciente_servicios_nutricion (paciente_id, servicio_id) VALUES (?, ?)");
            foreach ($servicios_ids as $servId) {
                $stmtPivot->execute([$paciente_id, $servId]);
            }
        }

        // === SEGUIMIENTO (1 a 4 semanas): generar citas adicionales ===
        $citasExtra = 0;
        $esSeg = !empty($_POST['es_seguimiento_2sem']);
        if (empty($id) && $esSeg && !empty($fecha)) {
            $diasSeg = $_POST['dias_seguimiento'] ?? '';
            $diasArr = array_filter(array_map('intval', explode(',', $diasSeg)));
            $semanas = max(1, min(4, (int)($_POST['semanas_seguimiento'] ?? 2)));
            if (!empty($diasArr)) {
                $inicio = new DateTime($fecha);
                $diasTotales = ($semanas * 7) - 1;
                $fin = (clone $inicio)->modify("+{$diasTotales} days");
                $sqlExtra = "INSERT INTO pacientes_nutricion
                    (fecha, hora, nombre, telefono, peso, talla, imc, objetivo, plan_alimenticio,
                     nota_especial, precio_pagar, pago, asistio, monto_descuento, cupon, es_gratuito, servicio_descuento_id, tipo_descuento_nutri, sesiones_rojas_confirmadas, familiar_directiva, fitline_comprobante)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmtExtra = $conexion->prepare($sqlExtra);
                $stmtPivotExtra = $conexion->prepare("INSERT INTO paciente_servicios_nutricion (paciente_id, servicio_id) VALUES (?, ?)");
                $cursor = clone $inicio;
                $cursor->modify('+1 day');
                while ($cursor <= $fin) {
                    $dow = (int)$cursor->format('N');
                    if (in_array($dow, $diasArr, true)) {
                        $fechaExtra = $cursor->format('Y-m-d');
                        $stmtExtra->execute([
                            $fechaExtra, $hora, $nombre, $telefono,
                            $peso, $talla, $imc, $objetivo, $plan_alimenticio,
                            $nota_especial . " [Seguimiento $semanas sem]", $precio_pagar, 0, 'Pendiente',
                            $monto_descuento, null, 0, $servicio_descuento_id, $tipo_descuento_nutri, $sesiones_rojas_confirmadas, $familiar_directiva, $fitline_comprobante
                        ]);
                        $nuevoId = $conexion->lastInsertId();
                        if (!empty($servicios_ids)) {
                            foreach ($servicios_ids as $servId) {
                                $stmtPivotExtra->execute([$nuevoId, $servId]);
                            }
                        }
                        $citasExtra++;
                    }
                    $cursor->modify('+1 day');
                }
            }
        }

        $conexion->commit();
        $msg = "Paciente de nutrición guardado correctamente";
        if ($citasExtra > 0) {
            $sem = max(1, min(4, (int)($_POST['semanas_seguimiento'] ?? 2)));
            $msg = "Seguimiento de $sem semana(s) creado: 1 cita inicial + $citasExtra citas adicionales generadas.";
        }
        echo json_encode(["status" => "success", "message" => $msg]);
    } catch (Exception $e) {
        if ($conexion->inTransaction()) $conexion->rollBack();
        echo json_encode(["status" => "error", "message" => "Error al guardar: " . $e->getMessage()]);
    }
    exit;
}

if ($method === 'DELETE') {
    $action = $_GET['action'] ?? '';
    $id = $_GET['id'] ?? 0;

    if ($action === 'eliminar' && !empty($id)) {
        try {
            $conexion->beginTransaction();
            $stmtPiv = $conexion->prepare("DELETE FROM paciente_servicios_nutricion WHERE paciente_id = ?");
            $stmtPiv->execute([$id]);
            $stmt = $conexion->prepare("DELETE FROM pacientes_nutricion WHERE id = ?");
            $stmt->execute([$id]);
            $conexion->commit();
            echo json_encode(["status" => "success", "message" => "Registro eliminado correctamente"]);
        } catch (Exception $e) {
            if ($conexion->inTransaction()) $conexion->rollBack();
            echo json_encode(["status" => "error", "message" => "Error al eliminar: " . $e->getMessage()]);
        }
        exit;
    }
}
?>
