<?php
header('Content-Type: application/json; charset=utf-8');

// Incluimos tu archivo de conexión centralizado (ajusta la ruta relativa si es necesario, ej: '../conexion.php')
require_once 'conexion.php';

// Migración compatible: guardar el convenio elegido en las citas existentes.
try {
    $cols = $conexion->query("PRAGMA table_info(pacientes_fisioterapia)")->fetchAll(PDO::FETCH_ASSOC);
    $names = array_column($cols, 'name');
    if (!in_array('tipo_convenio', $names, true)) {
        $conexion->exec("ALTER TABLE pacientes_fisioterapia ADD COLUMN tipo_convenio TEXT NOT NULL DEFAULT 'ninguno'");
    }
} catch (Throwable $e) { /* La base puede no ser SQLite; no interrumpir el módulo. */ }
 

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// ==========================================
// PETICIONES GET (LISTAR Y OBTENER DETALLES)
// ==========================================
if ($method === 'GET') {
    if ($action === 'listar') {
        try {
            $sql = "
                SELECT p.*, 
                       GROUP_CONCAT(s.fisioterapia, ', ') AS servicios
                FROM pacientes_fisioterapia p
                LEFT JOIN paciente_servicios ps ON p.id = ps.paciente_id
                LEFT JOIN servicios_fisioterapia s ON ps.servicio_id = s.id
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
    
    elseif ($action === 'obtener' || $action === 'obtener_detalle') {
        $id = $_GET['id'] ?? 0;
        try {
            // Obtener datos principales del paciente incluyendo el monto_descuento
            $stmt = $conexion->prepare("SELECT * FROM pacientes_fisioterapia WHERE id = ?");
            $stmt->execute([$id]);
            $paciente = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($paciente) {
                // Obtener los IDs de los servicios asociados
                $stmtIds = $conexion->prepare("SELECT servicio_id FROM paciente_servicios WHERE paciente_id = ?");
                $stmtIds->execute([$id]);
                $paciente['servicios_ids'] = $stmtIds->fetchAll(PDO::FETCH_COLUMN);

                // Obtener detalle completo de los servicios para auditoría
                $stmtServ = $conexion->prepare("
                    SELECT s.id, s.fisioterapia, s.precio, s.color 
                    FROM paciente_servicios ps 
                    JOIN servicios_fisioterapia s ON ps.servicio_id = s.id 
                    WHERE ps.paciente_id = ?
                ");
                $stmtServ->execute([$id]);
                $paciente['servicios_detalle'] = $stmtServ->fetchAll(PDO::FETCH_ASSOC);

                // Servicios concatenados en texto plano
                $nombresServicios = array_column($paciente['servicios_detalle'], 'fisioterapia');
                $paciente['servicios'] = implode(', ', $nombresServicios);

                echo json_encode(["status" => "success", "data" => $paciente]);
            } else {
                echo json_encode(["status" => "error", "message" => "Paciente no encontrado"]);
            }
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
        exit;
    }

    elseif ($action === 'verificar_choques') {
        // Verifica si las fechas+hora ya tienen pacientes agendados
        $fechasStr = $_GET['fechas'] ?? '';
        $hora = substr(trim($_GET['hora'] ?? '16:00'), 0, 5);
        $fechas = array_filter(array_map('trim', explode(',', $fechasStr)));
        $choques = [];
        try {
            if (!empty($fechas) && $hora !== '') {
                $placeholders = implode(',', array_fill(0, count($fechas), '?'));
                $sql = "SELECT fecha, nombre, hora FROM pacientes_fisioterapia 
                        WHERE fecha IN ($placeholders) 
                          AND substr(hora, 1, 5) = ?
                        ORDER BY fecha";
                $params = array_merge($fechas, [$hora]);
                $stmt = $conexion->prepare($sql);
                $stmt->execute($params);
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $choques[$row['fecha']] = [
                        'nombre' => $row['nombre'],
                        'hora' => substr($row['hora'] ?? '', 0, 5)
                    ];
                }
            }
            echo json_encode(["status" => "success", "choques" => $choques]);
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => $e->getMessage(), "choques" => []]);
        }
        exit;
    }

    elseif ($action === 'validar_cupon') {
        // Redirige a la validación centralizada de cupones registrados
        $folio = strtoupper(trim($_GET['cupon'] ?? ''));
        $paciente_id = (int)($_GET['paciente_id'] ?? 0);

        if ($folio === '') {
            echo json_encode(["status" => "error", "message" => "Ingresa el folio del cupón."]);
            exit;
        }

        try {
            $stmt = $conexion->prepare("SELECT * FROM cupones WHERE folio = ? AND area = 'fisioterapia'");
            $stmt->execute([$folio]);
            $c = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$c) {
                echo json_encode(["status" => "error", "message" => "Cupón no registrado en la base de datos."]);
                exit;
            }
            if ((int)$c['activo'] !== 1) {
                echo json_encode(["status" => "error", "message" => "Este cupón está inactivo."]);
                exit;
            }
            if ((int)$c['usado'] === 1) {
                if ($paciente_id > 0 && (int)$c['paciente_id'] === $paciente_id) {
                    // Revalidación en edición del mismo paciente
                } else {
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
                $stmtS = $conexion->prepare("SELECT fisioterapia AS nombre, precio FROM servicios_fisioterapia WHERE id = ?");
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

// ==========================================
// PETICIONES POST (CREAR / EDITAR PACIENTE)
// ==========================================
// ==========================================
// PETICIONES POST (CREAR / EDITAR PACIENTE)
// ==========================================
if ($method === 'POST') {
    try {
        $id = $_POST['id'] ?? null;
        $fecha = $_POST['fecha'] ?? null;
        $hora = $_POST['hora'] ?? null;
        $nombre = $_POST['nombre'] ?? '';
        $telefono = $_POST['telefono'] ?? null;
        $nota_especial = $_POST['nota_especial'] ?? null;
        $precio_pagar = $_POST['precio_pagar'] ?? 0;
        $pago = $_POST['pago'] ?? 0;
        $asistio = $_POST['asistio'] ?? 'Pendiente';
        
        // Campos para pacientes fijos y geriatría
        $tipo_paciente = $_POST['tipo_paciente'] ?? 'Normal';
        $dias_fijos = $_POST['dias_fijos'] ?? null;
        $tipo_convenio = $_POST['tipo_convenio'] ?? 'ninguno';
        if (!in_array($tipo_convenio, ['ninguno', 'familiar', 'clinica'], true)) $tipo_convenio = 'ninguno';

        // ID del servicio que se decidió descontar/cortesía y monto del descuento automático
        $servicio_descuento_id = !empty($_POST['servicio_descuento_id']) ? $_POST['servicio_descuento_id'] : null;
        $monto_descuento = $_POST['monto_descuento'] ?? 0.00;

        // Arreglo de servicios seleccionados
        $servicios_ids = $_POST['servicios_ids'] ?? [];

        // ====== CUPÓN REGISTRADO EN BD ======
        $cupon = !empty($_POST['cupon']) ? strtoupper(trim($_POST['cupon'])) : null;
        $es_gratuito = 0;
        $cuponRow = null;

        if ($cupon !== null) {
            $stmtC = $conexion->prepare("SELECT * FROM cupones WHERE folio = ? AND area = 'fisioterapia'");
            $stmtC->execute([$cupon]);
            $cuponRow = $stmtC->fetch(PDO::FETCH_ASSOC);

            if (!$cuponRow) {
                echo json_encode(["status" => "error", "message" => "Cupón no registrado en la base de datos."]);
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

            // El cupón descuenta los servicios autorizados (uno o varios)
            $es_gratuito = 1;
            $stmtIds = $conexion->prepare("SELECT servicio_id FROM cupon_servicios WHERE cupon_id = ?");
            $stmtIds->execute([$cuponRow['id']]);
            $cuponServIds = array_map('intval', $stmtIds->fetchAll(PDO::FETCH_COLUMN));
            $servicio_descuento_id = $cuponServIds[0] ?? null;

            $totalDesc = 0.0;
            foreach ($cuponServIds as $sid) {
                $stmtPrecio = $conexion->prepare("SELECT precio FROM servicios_fisioterapia WHERE id = ?");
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

        
        // Validación de hora: acepta cualquier HH:MM (incluyendo 17:30, 16:45, etc.)
        if (!empty($fecha) && !empty($hora)) {
            $horaNorm = substr(trim($hora), 0, 5);
            if (!preg_match('/^\d{2}:\d{2}$/', $horaNorm)) {
                echo json_encode(["status" => "error", "message" => "Hora inválida. Usa formato HH:MM (ej. 17:30)."]);
                exit;
            }
            list($hh, $mm) = array_map('intval', explode(':', $horaNorm));
            if ($hh < 0 || $hh > 23 || $mm < 0 || $mm > 59) {
                echo json_encode(["status" => "error", "message" => "Hora fuera de rango. Usa un valor entre 00:00 y 23:59."]);
                exit;
            }
            // Conservar la hora exacta (incluye medias horas y minutos personalizados)
            $hora = sprintf('%02d:%02d', $hh, $mm);
            $horaNorm = $hora;

            // Verificar si esa fecha+hora exacta ya está ocupada
            $sqlDup = "SELECT id, nombre, hora FROM pacientes_fisioterapia
                       WHERE fecha = ?
                         AND substr(hora, 1, 5) = ?";
            $paramsDup = [$fecha, $hora];
            if (!empty($id)) {
                $sqlDup .= " AND id != ?";
                $paramsDup[] = $id;
            }
            $sqlDup .= " LIMIT 1";
            $stmtDup = $conexion->prepare($sqlDup);
            $stmtDup->execute($paramsDup);
            $ocupado = $stmtDup->fetch(PDO::FETCH_ASSOC);
            if ($ocupado) {
                $hOcup = substr($ocupado['hora'] ?? $hora, 0, 5);
                echo json_encode([
                    "status" => "error",
                    "message" => "La hora $hora del $fecha ya está ocupada por " . $ocupado['nombre'] . ". Elige otra hora."
                ]);
                exit;
            }
        }

        $conexion->beginTransaction();

        if (!empty($id)) {
            // === ACTUALIZAR PACIENTE EXISTENTE ===
            $sql = "UPDATE pacientes_fisioterapia SET 
                    fecha = ?, hora = ?, nombre = ?, telefono = ?, 
                    nota_especial = ?, precio_pagar = ?, pago = ?, asistio = ?, 
                    servicio_descuento_id = ?, tipo_paciente = ?, dias_fijos = ?, monto_descuento = ?,
                    cupon = ?, es_gratuito = ?, tipo_convenio = ?
                    WHERE id = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([
                $fecha, $hora, $nombre, $telefono, 
                $nota_especial, $precio_pagar, $pago, $asistio, 
                $servicio_descuento_id, $tipo_paciente, $dias_fijos, $monto_descuento,
                $cupon, $es_gratuito, $tipo_convenio, $id
            ]);

            // Limpiar servicios anteriores en la tabla pivote
            $stmtDel = $conexion->prepare("DELETE FROM paciente_servicios WHERE paciente_id = ?");
            $stmtDel->execute([$id]);
            $paciente_id = $id;

        } else {
            // === CREAR NUEVO PACIENTE ===
            $sql = "INSERT INTO pacientes_fisioterapia 
                    (fecha, hora, nombre, telefono, nota_especial, precio_pagar, pago, asistio, 
                     servicio_descuento_id, tipo_paciente, dias_fijos, monto_descuento, cupon, es_gratuito, tipo_convenio) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([
                $fecha, $hora, $nombre, $telefono, 
                $nota_especial, $precio_pagar, $pago, $asistio, 
                $servicio_descuento_id, $tipo_paciente, $dias_fijos, $monto_descuento,
                $cupon, $es_gratuito, $tipo_convenio
            ]);
            $paciente_id = $conexion->lastInsertId();
        }

        // === BORRAR CUPÓN AL USARLO ===
        if ($es_gratuito === 1 && $cupon !== null && $cuponRow) {
            $cid = (int)$cuponRow['id'];
            $conexion->prepare("DELETE FROM cupon_servicios WHERE cupon_id = ?")->execute([$cid]);
            $conexion->prepare("DELETE FROM cupones WHERE id = ?")->execute([$cid]);
            $conexion->prepare("DELETE FROM cupones_usados WHERE codigo = ? OR paciente_id = ?")->execute([$cupon, $paciente_id]);
        }

        // === INSERTAR RELACIÓN DE SERVICIOS EN TABLA PIVOTE (cita principal) ===
        if (!empty($servicios_ids)) {
            $stmtPivot = $conexion->prepare("INSERT INTO paciente_servicios (paciente_id, servicio_id) VALUES (?, ?)");
            foreach ($servicios_ids as $servId) {
                $stmtPivot->execute([$paciente_id, $servId]);
            }
        }

        // === SEGUIMIENTO (1 a 4 semanas): generar citas adicionales (omite días ocupados + terapias por día) ===
        $citasExtra = 0;
        $citasOmitidas = 0;
        $esSeguimiento = ($tipo_paciente === 'Seguimiento' || $tipo_paciente === 'Seguimiento_2_Semanas');
        if (empty($id) && $esSeguimiento && !empty($fecha)) {
            $diasSeg = $_POST['dias_seguimiento'] ?? '';
            $diasArr = array_filter(array_map('intval', explode(',', $diasSeg)));
            $semanas = max(1, min(4, (int)($_POST['semanas_seguimiento'] ?? 2)));
            // Terapias distintas por día de la semana: {"1":["2","5"], "3":["1"]}
            $serviciosPorDia = [];
            $jsonSpd = $_POST['servicios_por_dia_json'] ?? '';
            if ($jsonSpd !== '') {
                $decoded = json_decode($jsonSpd, true);
                if (is_array($decoded)) {
                    foreach ($decoded as $k => $v) {
                        $serviciosPorDia[(string)$k] = array_map('strval', (array)$v);
                    }
                }
            }
            if (!empty($diasArr)) {
                $inicio = new DateTime($fecha);
                $diasTotales = ($semanas * 7) - 1;
                $fin = (clone $inicio)->modify("+{$diasTotales} days");
                $sqlExtra = "INSERT INTO pacientes_fisioterapia 
                    (fecha, hora, nombre, telefono, nota_especial, precio_pagar, pago, asistio, 
                     servicio_descuento_id, tipo_paciente, dias_fijos, monto_descuento, cupon, es_gratuito, tipo_convenio) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmtExtra = $conexion->prepare($sqlExtra);
                $stmtPivotExtra = $conexion->prepare("INSERT INTO paciente_servicios (paciente_id, servicio_id) VALUES (?, ?)");
                $stmtCheck = $conexion->prepare("SELECT id, nombre FROM pacientes_fisioterapia WHERE fecha = ? AND substr(hora,1,5) = ? LIMIT 1");
                $stmtPrecio = $conexion->prepare("SELECT precio FROM servicios_fisioterapia WHERE id = ?");

                $cursor = clone $inicio;
                $cursor->modify('+1 day');
                while ($cursor <= $fin) {
                    $dow = (int)$cursor->format('N');
                    if (in_array($dow, $diasArr, true)) {
                        $fechaExtra = $cursor->format('Y-m-d');
                        $stmtCheck->execute([$fechaExtra, $hora]);
                        $ocupado = $stmtCheck->fetch(PDO::FETCH_ASSOC);
                        if ($ocupado) {
                            $citasOmitidas++;
                        } else {
                            // Servicios de ese día (o los del formulario principal si no se eligieron)
                            $servsDia = $serviciosPorDia[(string)$dow] ?? $serviciosPorDia[$dow] ?? null;
                            if (empty($servsDia)) {
                                $servsDia = $servicios_ids;
                            }
                            // Precio del día según sus terapias
                            $precioDia = $precio_pagar;
                            if (!empty($servsDia) && !empty($serviciosPorDia)) {
                                $precioDia = 0;
                                foreach ($servsDia as $sid) {
                                    $stmtPrecio->execute([$sid]);
                                    $precioDia += (float)($stmtPrecio->fetchColumn() ?: 0);
                                }
                            }
                            $stmtExtra->execute([
                                $fechaExtra, $hora, $nombre, $telefono,
                                $nota_especial, $precioDia, 0, 'Pendiente',
                                null, 'Seguimiento', $dias_fijos, 0,
                                null, 0, $tipo_convenio
                            ]);
                            $nuevoId = $conexion->lastInsertId();
                            if (!empty($servsDia)) {
                                foreach ($servsDia as $servId) {
                                    $stmtPivotExtra->execute([$nuevoId, $servId]);
                                }
                            }
                            $citasExtra++;
                        }
                    }
                    $cursor->modify('+1 day');
                }
            }
        }

        $conexion->commit();
        $msg = "Paciente guardado correctamente";
        if ($citasExtra > 0 || (isset($citasOmitidas) && $citasOmitidas > 0)) {
            $sem = max(1, min(4, (int)($_POST['semanas_seguimiento'] ?? 2)));
            $msg = "Seguimiento de $sem semana(s): 1 cita inicial + $citasExtra citas adicionales generadas.";
            if (!empty($citasOmitidas)) {
                $msg .= " Se omitieron $citasOmitidas día(s) porque ya estaban ocupados.";
            }
        }
        echo json_encode(["status" => "success", "message" => $msg]);

    } catch (Exception $e) {
        if ($conexion->inTransaction()) {
            $conexion->rollBack();
        }
        echo json_encode(["status" => "error", "message" => "Error al guardar: " . $e->getMessage()]);
    }
    exit;
}

// ==========================================
// PETICIONES DELETE (ELIMINAR PACIENTE)
// ==========================================
if ($method === 'DELETE') {
    $action = $_GET['action'] ?? '';
    $id = $_GET['id'] ?? 0;

    if ($action === 'eliminar' && !empty($id)) {
        try {
            $conexion->beginTransaction();

            $stmtPiv = $conexion->prepare("DELETE FROM paciente_servicios WHERE paciente_id = ?");
            $stmtPiv->execute([$id]);

            $stmt = $conexion->prepare("DELETE FROM pacientes_fisioterapia WHERE id = ?");
            $stmt->execute([$id]);

            $conexion->commit();
            echo json_encode(["status" => "success", "message" => "Registro eliminado correctamente"]);
        } catch (Exception $e) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }
            echo json_encode(["status" => "error", "message" => "Error al eliminar: " . $e->getMessage()]);
        }
        exit;
    }
}
?>