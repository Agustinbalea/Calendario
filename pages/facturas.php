<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_login();
$pdo = db();

if (is_post()) {
    verify_csrf();
    if (post_string('action') === 'delete') {
        require_admin();
        $pdo->prepare('DELETE FROM facturas WHERE id=?')->execute([post_int('id')]);
        flash('Factura eliminada.');
        redirect('facturas.php');
    }

    $numero = post_string('numero', 60);
    $clienteNombre = post_string('cliente_nombre', 140);
    $documento = post_string('documento', 60);
    $fecha = post_string('fecha') ?: date('Y-m-d');
    $estado = in_array(post_string('estado'), ['pagada','pendiente','anulada'], true) ? post_string('estado') : 'pendiente';
    $clienteId = post_int('cliente_id') ?: null;
    $descripciones = $_POST['descripcion'] ?? [];
    $cantidades = $_POST['cantidad'] ?? [];
    $precios = $_POST['precio_unitario'] ?? [];
    $items = [];
    $subtotal = 0.0;

    foreach ($descripciones as $i => $desc) {
        $desc = substr(trim((string)$desc), 0, 180);
        $cantidad = max(0, (int)($cantidades[$i] ?? 0));
        $precio = max(0, (float)str_replace(',', '.', (string)($precios[$i] ?? 0)));
        if ($desc !== '' && $cantidad > 0 && $precio > 0) {
            $line = $cantidad * $precio;
            $items[] = [$desc, $cantidad, $precio, $line];
            $subtotal += $line;
        }
    }

    if ($numero === '' || $clienteNombre === '' || $documento === '' || !$items) {
        flash('Completa numero, cliente, documento y detalle.', 'error');
        redirect('facturas.php');
    }

    $iva = round($subtotal * 0.22, 2);
    $total = $subtotal + $iva;
    $pdo->beginTransaction();
    $pdo->prepare('INSERT INTO facturas (usuario_id,cliente_id,numero,cliente_nombre,documento,fecha,subtotal,iva,total,estado) VALUES (?,?,?,?,?,?,?,?,?,?)')->execute([user()['id'], $clienteId, $numero, $clienteNombre, $documento, $fecha, $subtotal, $iva, $total, $estado]);
    $facturaId = (int)$pdo->lastInsertId();
    $stmt = $pdo->prepare('INSERT INTO detalle_facturas (factura_id,descripcion,cantidad,precio_unitario,subtotal) VALUES (?,?,?,?,?)');
    foreach ($items as $item) {
        $stmt->execute([$facturaId, ...$item]);
    }
    $pdo->commit();
    flash('Factura registrada.');
    redirect('facturas.php');
}

$clientes = $pdo->query('SELECT * FROM clientes ORDER BY nombre')->fetchAll();
$facturas = $pdo->query('SELECT f.*, u.nombre empleado FROM facturas f JOIN usuarios u ON u.id=f.usuario_id ORDER BY f.fecha DESC, f.id DESC LIMIT 80')->fetchAll();
$nextNumber = 'F-' . date('Ymd') . '-' . str_pad((string)((int)$pdo->query('SELECT COUNT(*) c FROM facturas')->fetch()['c'] + 1), 4, '0', STR_PAD_LEFT);
render_header('Facturas');
?>
<section class="grid form-list">
    <form method="post" class="card form-grid invoice-form">
        <?= csrf_field() ?>
        <div class="section-title"><h2>Nueva factura</h2><strong data-invoice-total>$ 0,00</strong></div>
        <label>Numero<input name="numero" required value="<?= e($nextNumber) ?>"></label>
        <label>Cliente guardado<select name="cliente_id" data-client-select><option value="0">Cargar manualmente</option><?php foreach ($clientes as $c): ?><option value="<?= (int)$c['id'] ?>" data-name="<?= e($c['nombre']) ?>" data-doc="<?= e($c['documento']) ?>"><?= e($c['nombre']) ?></option><?php endforeach; ?></select></label>
        <label>Cliente<input name="cliente_nombre" data-client-name required></label>
        <label>RUT / Documento<input name="documento" data-client-doc required></label>
        <label>Fecha<input type="date" name="fecha" required value="<?= e(date('Y-m-d')) ?>"></label>
        <label>Estado<select name="estado"><option value="pagada">Pagada</option><option value="pendiente">Pendiente</option><option value="anulada">Anulada</option></select></label>
        <div class="items" data-invoice-items>
            <div class="item-row invoice-line"><input name="descripcion[]" placeholder="Producto o servicio" required><input type="number" min="1" name="cantidad[]" value="1" data-inv-qty><input type="number" step="0.01" min="0" name="precio_unitario[]" placeholder="Precio" data-inv-price required><button class="btn ghost" type="button" data-remove>Quitar</button></div>
        </div>
        <button class="btn ghost" type="button" data-add-invoice-item>Agregar linea</button>
        <button class="btn primary">Guardar factura</button>
    </form>
    <div class="card table-card">
        <div class="section-title"><h2>Facturas emitidas</h2></div>
        <table><thead><tr><th>Numero</th><th>Cliente</th><th>Fecha</th><th>Estado</th><th>Total</th><th></th></tr></thead><tbody>
        <?php foreach ($facturas as $f): ?>
            <tr><td><?= e($f['numero']) ?></td><td><?= e($f['cliente_nombre']) ?><br><small><?= e($f['documento']) ?></small></td><td><?= e(date('d/m/Y', strtotime($f['fecha']))) ?></td><td><span class="badge <?= e($f['estado']) ?>"><?= e(ucfirst($f['estado'])) ?></span></td><td><strong><?= money($f['total']) ?></strong></td><td class="actions"><a class="btn ghost" target="_blank" href="factura_pdf.php?id=<?= (int)$f['id'] ?>">PDF/Imprimir</a><?php if ((user()['rol'] ?? '') === 'admin'): ?><form method="post" onsubmit="return confirm('Eliminar factura?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>"><button class="btn danger">Eliminar</button></form><?php endif; ?></td></tr>
        <?php endforeach; ?>
        </tbody></table>
    </div>
</section>
<?php render_footer(); ?>
