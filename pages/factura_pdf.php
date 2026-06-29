<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pdo = db();
$stmt = $pdo->prepare('SELECT f.*, u.nombre empleado FROM facturas f JOIN usuarios u ON u.id=f.usuario_id WHERE f.id=?');
$stmt->execute([(int)($_GET['id'] ?? 0)]);
$factura = $stmt->fetch();
if (!$factura) { http_response_code(404); exit('Factura no encontrada'); }
$stmt = $pdo->prepare('SELECT * FROM detalle_facturas WHERE factura_id=?');
$stmt->execute([$factura['id']]);
$items = $stmt->fetchAll();
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Factura <?= e($factura['numero']) ?></title><link rel="stylesheet" href="../assets/css/styles.css"></head>
<body class="print-body">
<section class="invoice-print">
    <div class="print-head"><div><h1>MesaPro Restaurante</h1><p>Factura <?= e($factura['numero']) ?></p></div><button class="btn primary no-print" onclick="window.print()">Descargar / imprimir PDF</button></div>
    <div class="print-meta"><p><strong>Cliente:</strong> <?= e($factura['cliente_nombre']) ?></p><p><strong>Documento:</strong> <?= e($factura['documento']) ?></p><p><strong>Fecha:</strong> <?= e(date('d/m/Y', strtotime($factura['fecha']))) ?></p><p><strong>Estado:</strong> <?= e(ucfirst($factura['estado'])) ?></p></div>
    <table><thead><tr><th>Detalle</th><th>Cantidad</th><th>Precio</th><th>Subtotal</th></tr></thead><tbody><?php foreach ($items as $i): ?><tr><td><?= e($i['descripcion']) ?></td><td><?= (int)$i['cantidad'] ?></td><td><?= money($i['precio_unitario']) ?></td><td><?= money($i['subtotal']) ?></td></tr><?php endforeach; ?></tbody></table>
    <div class="totals"><p>Subtotal: <strong><?= money($factura['subtotal']) ?></strong></p><p>IVA 22%: <strong><?= money($factura['iva']) ?></strong></p><p>Total: <strong><?= money($factura['total']) ?></strong></p></div>
</section>
</body></html>
