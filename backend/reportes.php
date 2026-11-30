<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'conexion.php';

$action = $_GET['action'] ?? '';
$desde = $_GET['desde'] ?? '';
$hasta = $_GET['hasta'] ?? '';
$area = strtolower($_GET['area'] ?? 'todas');

if ($action !== 'resumen') {
    echo json_encode(["status" => "error", "message" => "Acción no válida"]);
    exit;
}

if ($desde === '' || $hasta === '') {
    // Mes actual por defecto
    $desde = date('Y-m-01');
    $hasta = date('Y-m-t');
}

function resumenTabla($conexion, $tabla, $desde, $hasta) {
    $sql = "SELECT
                COUNT(*) AS citas,
                SUM(CASE WHEN asistio = 'Pendiente' THEN 1 ELSE 0 END) AS pendientes,
                SUM(CASE WHEN asistio IN ('Sí','Asistió','Si') THEN 1 ELSE 0 END) AS asistieron,
                COALESCE(SUM(precio_pagar), 0) AS por_cobrar,
                COALESCE(SUM(pago), 0) AS cobrado
            FROM $tabla
            WHERE date(fecha) >= date(?) AND date(fecha) <= date(?)";
    $stmt = $conexion->prepare($sql);
    $stmt->execute([$desde, $hasta]);
    $r = $stmt->fetch(PDO::FETCH_ASSOC);
    $r['citas'] = (int)$r['citas'];
    $r['pendientes'] = (int)$r['pendientes'];
    $r['asistieron'] = (int)$r['asistieron'];
    $r['por_cobrar'] = (float)$r['por_cobrar'];
    $r['cobrado'] = (float)$r['cobrado'];
    $r['pendiente_cobro'] = max(0, $r['por_cobrar'] - $r['cobrado']);
    return $r;
}

try {
    $modulos = [];
    if ($area === 'todas' || $area === 'fisioterapia') {
        $modulos['fisioterapia'] = resumenTabla($conexion, 'pacientes_fisioterapia', $desde, $hasta);
    }
    if ($area === 'todas' || $area === 'medicina') {
        $modulos['medicina'] = resumenTabla($conexion, 'pacientes_medicina', $desde, $hasta);
    }
    if ($area === 'todas' || $area === 'nutricion') {
        $modulos['nutricion'] = resumenTabla($conexion, 'pacientes_nutricion', $desde, $hasta);
    }

    $total = [
        'citas' => 0, 'pendientes' => 0, 'asistieron' => 0,
        'por_cobrar' => 0.0, 'cobrado' => 0.0, 'pendiente_cobro' => 0.0
    ];
    foreach ($modulos as $m) {
        foreach ($total as $k => $v) {
            $total[$k] += $m[$k];
        }
    }

    // Detalle por día (opcional, para tabla)
    $detalle = [];
    $mapas = [];
    if ($area === 'todas' || $area === 'fisioterapia') $mapas['Fisio'] = 'pacientes_fisioterapia';
    if ($area === 'todas' || $area === 'medicina') $mapas['Medicina'] = 'pacientes_medicina';
    if ($area === 'todas' || $area === 'nutricion') $mapas['Nutrición'] = 'pacientes_nutricion';

    foreach ($mapas as $label => $tabla) {
        $stmt = $conexion->prepare("SELECT fecha, nombre, hora, precio_pagar, pago, asistio FROM $tabla WHERE date(fecha) >= date(?) AND date(fecha) <= date(?) ORDER BY fecha, hora");
        $stmt->execute([$desde, $hasta]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $row['modulo'] = $label;
            $detalle[] = $row;
        }
    }
    usort($detalle, function ($a, $b) {
        $c = strcmp($a['fecha'] ?? '', $b['fecha'] ?? '');
        if ($c !== 0) return $c;
        return strcmp(substr($a['hora'] ?? '', 0, 5), substr($b['hora'] ?? '', 0, 5));
    });

    echo json_encode([
        "status" => "success",
        "desde" => $desde,
        "hasta" => $hasta,
        "area" => $area,
        "modulos" => $modulos,
        "total" => $total,
        "detalle" => $detalle
    ]);
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
