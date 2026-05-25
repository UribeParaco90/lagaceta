<?php
require_once __DIR__ . '/config.php';

if (usuario_actual()) {
    $u = usuario_actual();
    header('Location: ' . base_url() . ($u['rol'] === 'admin' ? '/admin/index.php' : '/journalist/index.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Por favor completa todos los campos.';
    } else {
        $stmt = db()->prepare("SELECT * FROM usuarios WHERE username = ? AND activo = 1");
        $stmt->execute([$username]);
        $usuario = $stmt->fetch();

        if ($usuario && password_verify($password, $usuario['password'])) {
            $_SESSION['usuario'] = [
                'id'       => $usuario['id'],
                'nombre'   => $usuario['nombre'],
                'username' => $usuario['username'],
                'rol'      => $usuario['rol'],
            ];
            session_regenerate_id(true);
            $destino = $usuario['rol'] === 'admin' ? '/admin/index.php' : '/journalist/index.php';
            header('Location: ' . base_url() . $destino);
            exit;
        } else {
            $error = 'Usuario o contraseña incorrectos.';
            sleep(1);
        }
    }
}

$titulo_pagina = 'Iniciar sesión';
$base = base_url();
include __DIR__ . '/partials/header.php';
?>

<main class="page-main">
<div class="login-wrap">
    <div class="login-box">

        <div class="login-logo">
            <h2><?= SITE_NAME ?></h2>
            <p>Sala de redacción</p>
        </div>

        <div class="card">
            <?php if ($error): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php">

                <div class="form-group">
                    <label class="form-label" for="username">Nombre de usuario</label>
                    <input class="form-control" type="text" id="username" name="username"
                           value="<?= e($_POST['username'] ?? '') ?>"
                           autocomplete="username" placeholder="tu.usuario" required autofocus>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Contraseña</label>
                    <input class="form-control" type="password" id="password" name="password"
                           autocomplete="current-password" placeholder="••••••••" required>
                </div>

                <button class="btn btn-primary btn-block" type="submit"
                        style="padding:.65rem; margin-top:.5rem">
                    Ingresar a la redacción
                </button>

            </form>

            <div class="alert alert-info" style="margin-top:1.2rem; margin-bottom:0">
                <strong>Acceso de prueba:</strong><br>
                Admin: <code>admin</code> / <code>admin123</code><br>
                Periodistas: <code>mgarcia</code> o <code>cruiz</code> / <code>admin123</code>
            </div>
        </div>

        <p style="text-align:center; margin-top:1rem; font-size:.78rem; color:var(--muted)">
            <a href="index.php">← Volver a la portada</a>
        </p>

    </div>
</div>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>