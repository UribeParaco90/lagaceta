<?php
$base = base_url();
$usuario = usuario_actual();
$cat_activa = $categoria_activa ?? ($_GET['cat'] ?? '');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo_pagina ?? SITE_NAME) ?> — <?= e(SITE_NAME) ?></title>
    <link rel="stylesheet" href="<?= $base ?>/assets/style.css">
</head>
<body>

<header class="site-header">
    <div class="container">

        <div class="header-meta">
            <span><?php
                $dias  = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
                $meses = ['enero','febrero','marzo','abril','mayo','junio','julio',
                          'agosto','septiembre','octubre','noviembre','diciembre'];
                echo $dias[date('w')] . ', ' . date('j') . ' de ' . $meses[date('n')-1] . ' de ' . date('Y');
            ?></span>
            <span>
                <?php if ($usuario): ?>
                    <?= $usuario['rol'] === 'admin' ? '⚙ Administrador' : '✍ ' . e($usuario['nombre']) ?>
                    &nbsp;|&nbsp;
                    <a href="<?= $base ?>/logout.php">Cerrar sesión</a>
                <?php else: ?>
                    <a href="<?= $base ?>/login.php">Iniciar sesión · Sala de redacción</a>
                <?php endif; ?>
            </span>
        </div>

        <div class="header-brand">
            <a href="<?= $base ?>/index.php">
                <h1><?= SITE_NAME ?></h1>
                <p><?= SITE_SLOGAN ?></p>
            </a>
        </div>

        <nav class="header-nav">
            <?php foreach (CATEGORIAS as $c): ?>
                <a href="<?= $base ?>/index.php?cat=<?= urlencode($c) ?>"
                   class="<?= $cat_activa === $c ? 'active' : '' ?>">
                    <?= e($c) ?>
                </a>
            <?php endforeach; ?>

            <?php if ($usuario): ?>
                <?php if ($usuario['rol'] === 'admin'): ?>
                    <a href="<?= $base ?>/admin/index.php" class="panel-link">Panel Admin</a>
                <?php else: ?>
                    <a href="<?= $base ?>/journalist/index.php" class="panel-link">Mi Panel</a>
                <?php endif; ?>
            <?php endif; ?>
        </nav>

    </div>
</header>