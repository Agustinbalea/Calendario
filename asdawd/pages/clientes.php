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
        $pdo->prepare('DELETE FROM clientes WHERE id=?')->execute([post_int('id')]);
        flash('Cliente eliminado.');
        redirect('clientes.php');
    }
    $id = post_int('id');
    $data = [post_string('nombre', 140), post_string('telefono', 40), post_string('documento', 60), filter_var(post_string('correo', 160), FILTER_VALIDATE_EMAIL) ?: ''];
    if ($data[0] === '') {
        flash('El nombre del cliente es obligatorio.', 'error');
    } elseif ($id > 0) {
        $pdo->prepare('UPDATE clientes SET nombre=?, telefono=?, documento=?, correo=? WHERE id=?')->execute([...$data, $id]);
        flash('Cliente actualizado.');
    } else {
        $pdo->prepare('INSERT INTO clientes (nombre,telefono,documento,correo) VALUES (?,?,?,?)')->execute($data);
        flash('Cliente registrado.');
    }
    redirect('clientes.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM clientes WHERE id=?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}
$clientes = $pdo->query('SELECT c.*, COUNT(f.id) facturas, COALESCE(SUM(f.total),0) total FROM clientes c LEFT JOIN facturas f ON f.cliente_id=c.id GROUP BY c.id ORDER BY c.nombre')->fetchAll();
render_header('Clientes');
?>
<section class="grid form-list">
    <form method="post" class="card form-grid">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= e((string)($edit['id'] ?? 0)) ?>">
        <div class="section-title"><h2><?= $edit ? 'Editar cliente' : 'Nuevo cliente' ?></h2></div>
        <label>Nombre<input name="nombre" required value="<?= e($edit['nombre'] ?? '') ?>"></label>
        <label>Telefono<input name="telefono" value="<?= e($edit['telefono'] ?? '') ?>"></label>
        <label>Documento / RUT<input name="documento" value="<?= e($edit['documento'] ?? '') ?>"></label>
        <label>Correo<input type="email" name="correo" value="<?= e($edit['correo'] ?? '') ?>"></label>
        <button class="btn primary">Guardar cliente</button>
    </form>
    <div class="card table-card">
        <div class="section-title"><h2>Clientes frecuentes</h2></div>
        <table><thead><tr><th>Nombre</th><th>Documento</th><th>Contacto</th><th>Historial</th><th></th></tr></thead><tbody>
        <?php foreach ($clientes as $c): ?>
            <tr><td><?= e($c['nombre']) ?></td><td><?= e($c['documento']) ?></td><td><?= e($c['telefono']) ?><br><small><?= e($c['correo']) ?></small></td><td><?= (int)$c['facturas'] ?> facturas<br><strong><?= money($c['total']) ?></strong></td><td class="actions"><a class="btn ghost" href="?edit=<?= (int)$c['id'] ?>">Editar</a><?php if ((user()['rol'] ?? '') === 'admin'): ?><form method="post" onsubmit="return confirm('Eliminar cliente?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="btn danger">Eliminar</button></form><?php endif; ?></td></tr>
        <?php endforeach; ?>
        </tbody></table>
    </div>
</section>
<?php render_footer(); ?>
