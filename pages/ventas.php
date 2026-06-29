<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_login();
$pdo = db();

if (is_post()) {
    verify_csrf();
    if (post_string('action') === 'delete') {
        $pdo->prepare('DELETE FROM ventas WHERE id=?')->execute([post_int('id')]);
        flash('Venta eliminada.');
        redirect('ventas.php');
    }

    $ventaId = post_int('id');
    $fecha = post_string('fecha') ?: date('Y-m-d\TH:i');
    $mesa = post_string('mesa_cliente', 80);
    $clienteId = post_int('cliente_id') ?: null;
    $metodoId = post_int('metodo_pago_id');
    $productos = $_POST['producto_id'] ?? [];
    $cantidades = $_POST['cantidad'] ?? [];
    $items = [];
    $total = 0.0;

    foreach ($productos as $i => $productoId) {
        $productoId = (int)$productoId;
        $cantidad = max(0, (int)($cantidades[$i] ?? 0));
        if ($productoId > 0 && $cantidad > 0) {
            $stmt = $pdo->prepare('SELECT precio FROM productos WHERE id=?');
            $stmt->execute([$productoId]);
            $producto = $stmt->fetch();
            if ($producto) {
                $subtotal = (float)$producto['precio'] * $cantidad;
                $items[] = [$productoId, $cantidad, (float)$producto['precio'], $subtotal];
                $total += $subtotal;
            }
        }
    }

    if ($mesa === '' || $metodoId <= 0 || !$items) {
        flash('Completa mesa/cliente, metodo de pago y al menos un producto.', 'error');
        redirect('ventas.php' . ($ventaId ? '?edit=' . $ventaId : ''));
    }

    $pdo->beginTransaction();
    if ($ventaId > 0) {
        $pdo->prepare('UPDATE ventas SET cliente_id=?, metodo_pago_id=?, mesa_cliente=?, fecha=?, total=? WHERE id=?')->execute([$clienteId, $metodoId, $mesa, str_replace('T', ' ', $fecha), $total, $ventaId]);
        $pdo->prepare('DELETE FROM detalle_ventas WHERE venta_id=?')->execute([$ventaId]);
    } else {
        $pdo->prepare('INSERT INTO ventas (usuario_id,cliente_id,metodo_pago_id,mesa_cliente,fecha,total) VALUES (?,?,?,?,?,?)')->execute([user()['id'], $clienteId, $metodoId, $mesa, str_replace('T', ' ', $fecha), $total]);
        $ventaId = (int)$pdo->lastInsertId();
    }
    $detail = $pdo->prepare('INSERT INTO detalle_ventas (venta_id,producto_id,cantidad,precio_unitario,subtotal) VALUES (?,?,?,?,?)');
    foreach ($items as $item) {
        $detail->execute([$ventaId, ...$item]);
    }
    $pdo->commit();
    flash('Venta guardada correctamente.');
    redirect('ventas.php');
}

$edit = null;
$editItems = [];
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM ventas WHERE id=?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
    if ($edit) {
        $stmt = $pdo->prepare('SELECT * FROM detalle_ventas WHERE venta_id=?');
        $stmt->execute([$edit['id']]);
        $editItems = $stmt->fetchAll();
    }
}

$productos = $pdo->query('SELECT * FROM productos WHERE disponible=1 ORDER BY nombre')->fetchAll();
$clientes = $pdo->query('SELECT id,nombre FROM clientes ORDER BY nombre')->fetchAll();
$metodos = $pdo->query('SELECT * FROM metodos_pago WHERE activo=1 ORDER BY nombre')->fetchAll();
$ventas = $pdo->query('SELECT v.*, u.nombre empleado, c.nombre cliente, mp.nombre metodo FROM ventas v JOIN usuarios u ON u.id=v.usuario_id LEFT JOIN clientes c ON c.id=v.cliente_id JOIN metodos_pago mp ON mp.id=v.metodo_pago_id ORDER BY v.fecha DESC LIMIT 80')->fetchAll();
render_header('Ventas');
?>
<section class="grid form-list">
    <form method="post" class="card form-grid sale-form">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= e((string)($edit['id'] ?? 0)) ?>">
        <div class="section-title"><h2><?= $edit ? 'Editar venta' : 'Registrar venta' ?></h2><strong data-total><?= money($edit['total'] ?? 0) ?></strong></div>
        <label>Fecha y hora<input type="datetime-local" name="fecha" required value="<?= e($edit ? date('Y-m-d\TH:i', strtotime($edit['fecha'])) : date('Y-m-d\TH:i')) ?>"></label>
        <label>Mesa o cliente<input name="mesa_cliente" required value="<?= e($edit['mesa_cliente'] ?? '') ?>" placeholder="Mesa 8 / Delivery / Mostrador"></label>
        <label>Cliente<select name="cliente_id"><option value="0">Sin cliente asociado</option><?php foreach ($clientes as $c): ?><option value="<?= (int)$c['id'] ?>" <?= ($edit && (int)$edit['cliente_id'] === (int)$c['id']) ? 'selected' : '' ?>><?= e($c['nombre']) ?></option><?php endforeach; ?></select></label>
        <label>Metodo de pago<select name="metodo_pago_id" required><option value="">Seleccionar</option><?php foreach ($metodos as $m): ?><option value="<?= (int)$m['id'] ?>" <?= ($edit && (int)$edit['metodo_pago_id'] === (int)$m['id']) ? 'selected' : '' ?>><?= e($m['nombre']) ?></option><?php endforeach; ?></select></label>
        <div class="items" data-items>
            <?php $rows = $editItems ?: [['producto_id' => 0, 'cantidad' => 1]]; foreach ($rows as $row): ?>
                <div class="item-row">
                    <select name="producto_id[]" data-product required><option value="">Producto</option><?php foreach ($productos as $p): ?><option value="<?= (int)$p['id'] ?>" data-price="<?= e((string)$p['precio']) ?>" <?= (int)$row['producto_id'] === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['nombre']) ?> - <?= money($p['precio']) ?></option><?php endforeach; ?></select>
                    <input type="number" min="1" name="cantidad[]" data-qty value="<?= e((string)$row['cantidad']) ?>">
                    <button class="btn ghost" type="button" data-remove>Quitar</button>
                </div>
            <?php endforeach; ?>
        </div>
        <button class="btn ghost" type="button" data-add-item>Agregar producto</button>
        <button class="btn primary" type="submit">Guardar venta</button>
    </form>
    <div class="card table-card">
        <div class="section-title"><h2>Ventas recientes</h2></div>
        <table><thead><tr><th>Fecha</th><th>Mesa/cliente</th><th>Pago</th><th>Empleado</th><th>Total</th><th></th></tr></thead><tbody>
        <?php foreach ($ventas as $v): ?>
            <tr><td><?= e(date('d/m/Y H:i', strtotime($v['fecha']))) ?></td><td><?= e($v['mesa_cliente']) ?><br><small><?= e($v['cliente'] ?? '') ?></small></td><td><?= e($v['metodo']) ?></td><td><?= e($v['empleado']) ?></td><td><strong><?= money($v['total']) ?></strong></td><td class="actions"><a class="btn ghost" href="?edit=<?= (int)$v['id'] ?>">Editar</a><form method="post" onsubmit="return confirm('Eliminar venta?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$v['id'] ?>"><button class="btn danger">Eliminar</button></form></td></tr>
        <?php endforeach; ?>
        </tbody></table>
    </div>
</section>
<?php render_footer(); ?>
