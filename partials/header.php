<?php
$titulo_pagina = $titulo_pagina ?? 'La Gaceta';
$base = $base ?? base_url();
$usuario = $usuario ?? usuario_actual();
$categoria_activa = $categoria_activa ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo_pagina) ?> — <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= $base ?>/assets/style.css">
</head>
<body>

<header class="site-header">
    <div class="header-meta">
        <div>
            <?php if ($usuario): ?>
                Hola, <strong><?= e($usuario['nombre']) ?></strong>
            <?php endif; ?>
        </div>
        <div>
            <?php if ($usuario): ?>
                <?php if ($usuario['rol'] === 'admin'): ?>
                    <a href="<?= $base ?>/admin/">Panel admin</a> &nbsp;·&nbsp;
                <?php elseif ($usuario['rol'] === 'periodista'): ?>
                    <a href="<?= $base ?>/journalist/">Mi panel</a> &nbsp;·&nbsp;
                <?php endif; ?>
                <a href="<?= $base ?>/logout.php">Salir</a>
            <?php else: ?>
                <a href="<?= $base ?>/login.php">Iniciar sesión</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="header-brand">
        <a href="<?= $base ?>/" style="text-decoration:none;color:inherit">
            <h1><?= SITE_NAME ?></h1>
            <p><?= SITE_SLOGAN ?></p>
        </a>
    </div>

    <nav class="header-nav">
        <?php foreach (CATEGORIAS as $cat): ?>
            <a href="<?= $base ?>/index.php?cat=<?= urlencode($cat) ?>"
               class="<?= $categoria_activa === $cat ? 'active' : '' ?>">
                <?= e($cat) ?>
            </a>
        <?php endforeach; ?>
    </nav>
</header>