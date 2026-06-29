<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_login();
$pdo = db();

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
$method = (int)($_GET['method'] ?? 0);
$employee = (int)($_GET['employee'] ?? 0);
$export = $_GET['export'] ?? '';

$where = ['DATE(v.fecha) BETWEEN ? AND ?'];
$params = [$from, $to];
if ($method > 0) { $where[] = 'v.metodo_pago_id=?'; $params[] = $method; }
if ($employee > 0) { $where[] = 'v.usuario_id=?'; $params[] = $employee; }
$whereSql = implode(' AND ', $where);

$stmt = $pdo->prepare("SELECT v.*, u.nombre empleado, mp.nombre metodo FROM ventas v JOIN usuarios u ON u.id=v.usuario_id JOIN metodos_pago mp ON mp.id=v.metodo_pago_id WHERE $whereSql ORDER BY v.fecha DESC");
$stmt->execute($params);
$ventas = $stmt->fetchAll();
$income = array_sum(array_map(fn($v) => (float)$v['total'], $ventas));

$topStmt = $pdo->prepare("SELECT p.nombre, SUM(dv.cantidad) cantidad, SUM(dv.subtotal) total FROM detalle_ventas dv JOIN ventas v ON v.id=dv.venta_id JOIN productos p ON p.id=dv.producto_id WHERE $whereSql GROUP BY p.id ORDER BY cantidad DESC LIMIT 10");
$topStmt->execute($params);
$top = $topStmt->fetchAll();

if ($export === 'excel') {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename=reporte_ventas.xls');
    echo "Fecha\tMesa/Cliente\tMetodo\tEmpleado\tTotal\n";
    foreach ($ventas as $v) {
        echo date('d/m/Y H:i', strtotime($v['fecha'])) . "\t" . $v['mesa_cliente'] . "\t" . $v['metodo'] . "\t" . $v['empleado'] . "\t" . $v['total'] . "\n";
    }
    exit;
}

$metodos = $pdo->query('SELECT * FROM metodos_pago ORDER BY nombre')->fetchAll();
$usuarios = $pdo->query('SELECT id,nombre FROM usuarios ORDER BY nombre')->fetchAll();
render_header('Reportes');
?>
<section class="card">
    <form class="filters" method="get">
        <label>Desde<input type="date" name="from" value="<?= e($from) ?>"></label>
        <label>Hasta<input type="date" name="to" value="<?= e($to) ?>"></label>
        <label>Metodo<select name="method"><option value="0">Todos</option><?php foreach ($metodos as $m): ?><option value="<?= (int)$m['id'] ?>" <?= $method === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['nombre']) ?></option><?php endforeach; ?></select></label>
        <label>Empleado<select name="employee"><option value="0">Todos</option><?php foreach ($usuarios as $u): ?><option value="<?= (int)$u['id'] ?>" <?= $employee === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['nombre']) ?></option><?php endforeach; ?></select></label>
        <button class="btn primary">Filtrar</button>
        <a class="btn ghost" href="?from=<?= e($from) ?>&to=<?= e($to) ?>&method=<?= $method ?>&employee=<?= $employee ?>&export=excel">Exportar Excel</a>
        <button class="btn ghost" type="button" onclick="window.print()">Exportar PDF</button>
    </form>
</section>
<section class="stats-grid">
    <article class="stat-card"><span>Ingresos totales</span><strong><?= money($income) ?></strong></article>
    <article class="stat-card"><span>Ventas registradas</span><strong><?= count($ventas) ?></strong></article>
    <article class="stat-card"><span>Promedio por venta</span><strong><?= money(count($ventas) ? $income / count($ventas) : 0) ?></strong></article>
</section>
<section class="grid two">
    <div class="card table-card"><div class="section-title"><h2>Detalle de ventas</h2></div><table><thead><tr><th>Fecha</th><th>Mesa</th><th>Metodo</th><th>Empleado</th><th>Total</th></tr></thead><tbody><?php foreach ($ventas as $v): ?><tr><td><?= e(date('d/m/Y H:i', strtotime($v['fecha']))) ?></td><td><?= e($v['mesa_cliente']) ?></td><td><?= e($v['metodo']) ?></td><td><?= e($v['empleado']) ?></td><td><strong><?= money($v['total']) ?></strong></td></tr><?php endforeach; ?></tbody></table></div>
    <div class="card"><div class="section-title"><h2>Productos mas vendidos</h2></div><?php foreach ($top as $p): ?><div class="list-row"><span><?= e($p['nombre']) ?><small><?= money($p['total']) ?></small></span><strong><?= (int)$p['cantidad'] ?> uds.</strong></div><?php endforeach; ?><?php if (!$top): ?><p class="muted">No hay datos para el periodo.</p><?php endif; ?></div>
</section>
<?php render_footer(); ?>
