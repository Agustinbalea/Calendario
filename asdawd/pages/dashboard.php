<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_login();

$pdo = db();
$today = date('Y-m-d');

$summary = $pdo->prepare("SELECT COALESCE(SUM(total),0) total, COUNT(*) cantidad FROM ventas WHERE DATE(fecha)=?");
$summary->execute([$today]);
$summary = $summary->fetch();

$invoices = $pdo->prepare("SELECT COUNT(*) cantidad FROM facturas WHERE fecha=?");
$invoices->execute([$today]);
$invoiceCount = (int)$invoices->fetch()['cantidad'];

$payments = $pdo->prepare("SELECT mp.nombre, COALESCE(SUM(v.total),0) total FROM metodos_pago mp LEFT JOIN ventas v ON v.metodo_pago_id=mp.id AND DATE(v.fecha)=? GROUP BY mp.id ORDER BY total DESC");
$payments->execute([$today]);
$payments = $payments->fetchAll();

$top = $pdo->prepare("SELECT p.nombre, SUM(dv.cantidad) cantidad FROM detalle_ventas dv JOIN ventas v ON v.id=dv.venta_id JOIN productos p ON p.id=dv.producto_id WHERE DATE(v.fecha)=? GROUP BY p.id ORDER BY cantidad DESC LIMIT 5");
$top->execute([$today]);
$top = $top->fetchAll();

$week = $pdo->query("SELECT DATE(fecha) dia, SUM(total) total FROM ventas WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(fecha) ORDER BY dia")->fetchAll();

render_header('Dashboard');
?>
<section class="stats-grid">
    <article class="stat-card"><span>Total vendido hoy</span><strong><?= money($summary['total']) ?></strong></article>
    <article class="stat-card"><span>Cantidad de ventas</span><strong><?= (int)$summary['cantidad'] ?></strong></article>
    <article class="stat-card"><span>Facturas emitidas</span><strong><?= $invoiceCount ?></strong></article>
    <article class="stat-card"><span>Ticket promedio</span><strong><?= money(((int)$summary['cantidad'] > 0) ? (float)$summary['total'] / (int)$summary['cantidad'] : 0) ?></strong></article>
</section>

<section class="grid two">
    <div class="card">
        <div class="section-title"><h2>Metodos de pago</h2></div>
        <?php foreach ($payments as $payment): ?>
            <div class="bar-row">
                <span><?= e($payment['nombre']) ?></span>
                <div><i style="width: <?= min(100, ((float)$summary['total'] > 0 ? ((float)$payment['total'] / (float)$summary['total']) * 100 : 0)) ?>%"></i></div>
                <strong><?= money($payment['total']) ?></strong>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="card">
        <div class="section-title"><h2>Platos mas vendidos</h2></div>
        <?php if (!$top): ?><p class="muted">Todavia no hay ventas registradas hoy.</p><?php endif; ?>
        <?php foreach ($top as $item): ?>
            <div class="list-row"><span><?= e($item['nombre']) ?></span><strong><?= (int)$item['cantidad'] ?> uds.</strong></div>
        <?php endforeach; ?>
    </div>
</section>

<section class="card">
    <div class="section-title"><h2>Ingresos ultimos 7 dias</h2></div>
    <div class="mini-chart">
        <?php $max = max(array_map(fn($r) => (float)$r['total'], $week ?: [['total' => 1]])); ?>
        <?php foreach ($week as $day): ?>
            <div class="chart-col">
                <span style="height: <?= max(8, ((float)$day['total'] / max(1, $max)) * 150) ?>px"></span>
                <small><?= date('d/m', strtotime($day['dia'])) ?></small>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php render_footer(); ?>
