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
        $stmt = $pdo->prepare('DELETE FROM productos WHERE id=?');
        $stmt->execute([post_int('id')]);
        flash('Producto eliminado.');
        redirect('productos.php');
    }

    $id = post_int('id');
    $data = [post_string('nombre', 140), post_string('categoria', 100), post_float('precio'), post_string('descripcion', 1000), isset($_POST['disponible']) ? 1 : 0];
    if ($data[0] === '' || $data[1] === '' || $data[2] <= 0) {
        flash('Completa nombre, categoria y precio valido.', 'error');
    } elseif ($id > 0) {
        require_admin();
        $pdo->prepare('UPDATE productos SET nombre=?, categoria=?, precio=?, descripcion=?, disponible=? WHERE id=?')->execute([...$data, $id]);
        flash('Producto actualizado.');
    } else {
        $pdo->prepare('INSERT INTO productos (nombre,categoria,precio,descripcion,disponible) VALUES (?,?,?,?,?)')->execute($data);
        flash('Producto creado.');
    }
    redirect('productos.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM productos WHERE id=?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}
$productos = $pdo->query('SELECT * FROM productos ORDER BY categoria,nombre')->fetchAll();
render_header('Productos');
?>
<section class="grid form-list">
    <form method="post" class="card form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e((string)($edit['id'] ?? 0)) ?>">
        <div class="section-title"><h2><?= $edit ? 'Editar producto' : 'Nuevo producto' ?></h2></div>
        <label>Nombre<input name="nombre" required value="<?= e($edit['nombre'] ?? '') ?>"></label>
        <label>Categoria<input name="categoria" required value="<?= e($edit['categoria'] ?? '') ?>"></label>
        <label>Precio<input type="number" step="0.01" min="0" name="precio" required value="<?= e((string)($edit['precio'] ?? '')) ?>"></label>
        <label>Descripcion<textarea name="descripcion"><?= e($edit['descripcion'] ?? '') ?></textarea></label>
        <label class="check"><input type="checkbox" name="disponible" <?= (!$edit || (int)$edit['disponible'] === 1) ? 'checked' : '' ?>> Disponible</label>
        <button class="btn primary" type="submit">Guardar producto</button>
    </form>
    <div class="card table-card">
        <div class="section-title"><h2>Menu del restaurante</h2></div>
        <table><thead><tr><th>Plato</th><th>Categoria</th><th>Precio</th><th>Estado</th><th></th></tr></thead><tbody>
        <?php foreach ($productos as $p): ?>
            <tr><td><?= e($p['nombre']) ?></td><td><?= e($p['categoria']) ?></td><td><?= money($p['precio']) ?></td><td><span class="badge <?= $p['disponible'] ? 'ok' : 'off' ?>"><?= $p['disponible'] ? 'Disponible' : 'No disponible' ?></span></td><td class="actions"><a class="btn ghost" href="?edit=<?= (int)$p['id'] ?>">Editar</a><?php if ((user()['rol'] ?? '') === 'admin'): ?><form method="post" onsubmit="return confirm('Eliminar producto?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn danger">Eliminar</button></form><?php endif; ?></td></tr>
        <?php endforeach; ?>
        </tbody></table>
    </div>
</section>
<?php render_footer(); ?>
