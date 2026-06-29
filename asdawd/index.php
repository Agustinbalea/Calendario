<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

if (user()) {
    redirect('pages/dashboard.php');
}

$error = '';
if (is_post()) {
    verify_csrf();
    $email = filter_var(post_string('email', 160), FILTER_VALIDATE_EMAIL) ?: '';
    $password = post_string('password', 255);

    if ($email && $password && login($email, $password)) {
        redirect('pages/dashboard.php');
    }
    $error = 'Credenciales invalidas o usuario inactivo.';
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | MesaPro</title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="login-body">
    <section class="login-card">
        <div class="login-hero">
            <span class="brand-mark">M</span>
            <h1>MesaPro</h1>
            <p>Sistema profesional para controlar ventas, facturas, clientes y reportes diarios de tu restaurante.</p>
        </div>
        <form method="post" class="form-panel">
            <?= csrf_field() ?>
            <h2>Iniciar sesion</h2>
            <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
            <label>Email
                <input type="email" name="email" required placeholder="admin@restaurante.com">
            </label>
            <label>Contrasena
                <input type="password" name="password" required placeholder="123456">
            </label>
            <button class="btn primary" type="submit">Entrar al sistema</button>
            <p class="hint">Demo: admin@restaurante.com / 123456</p>
        </form>
    </section>
</body>
</html>
