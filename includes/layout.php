<?php
declare(strict_types=1);

function render_header(string $title): void
{
    $current = current_path();
    $items = [
        'dashboard.php' => 'Dashboard',
        'ventas.php' => 'Ventas',
        'facturas.php' => 'Facturas',
        'productos.php' => 'Productos',
        'clientes.php' => 'Clientes',
        'reportes.php' => 'Reportes',
    ];
    ?>
    <!doctype html>
    <html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> | MesaPro</title>
        <link rel="stylesheet" href="../assets/css/styles.css">
    </head>
    <body>
    <button class="mobile-menu" type="button" data-menu>Menu</button>
    <aside class="sidebar" data-sidebar>
        <div class="brand">
            <span class="brand-mark">M</span>
            <div>
                <strong>MesaPro</strong>
                <small>Gestion gastronomica</small>
            </div>
        </div>
        <nav>
            <?php foreach ($items as $file => $label): ?>
                <a class="<?= $current === $file ? 'active' : '' ?>" href="<?= e($file) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-user">
            <span><?= e(user()['nombre'] ?? '') ?></span>
            <small><?= e(ucfirst(user()['rol'] ?? '')) ?></small>
            <a href="logout.php">Cerrar sesion</a>
        </div>
    </aside>
    <main class="main">
        <header class="topbar">
            <div>
                <p>Restaurante</p>
                <h1><?= e($title) ?></h1>
            </div>
            <span class="pill"><?= e(date('d/m/Y')) ?></span>
        </header>
        <?php if ($flash = flash()): ?>
            <div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>
    <?php
}

function render_footer(): void
{
    ?>
    </main>
    <script src="../assets/js/app.js"></script>
    </body>
    </html>
    <?php
}
