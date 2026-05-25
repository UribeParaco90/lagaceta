<?php
require_once __DIR__ . '/config.php';

$busqueda   = trim($_GET['q']   ?? '');
$cat_activa = trim($_GET['cat'] ?? '');

$where  = ["a.estado = 'publicado'"];
$params = [];

if ($busqueda !== '') {
    $where[]       = "(a.titulo LIKE :q OR a.contenido LIKE :q2)";
    $params[':q']  = '%' . $busqueda . '%';
    $params[':q2'] = '%' . $busqueda . '%';
}
if ($cat_activa !== '') {
    $where[]        = "a.categoria = :cat";
    $params[':cat'] = $cat_activa;
}

$sql = "SELECT a.id, a.titulo, a.contenido, a.categoria, a.publicado_en, u.nombre AS autor
        FROM articulos a
        JOIN usuarios u ON a.autor_id = u.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY a.publicado_en DESC
        LIMIT 50";

$stmt = db()->prepare($sql);
$stmt->execute($params);
$articulos = $stmt->fetchAll();

$titulo_pagina = $cat_activa ?: 'Portada';
$base = base_url();
include __DIR__ . '/partials/header.php';
?>

<main class="page-main">
<div class="container">

    <?php if (isset($_GET['publicado'])): ?>
        <div class="alert alert-success">¡Artículo publicado con éxito!</div>
    <?php endif; ?>

    <!-- Buscador -->
    <div class="filter-bar">
        <form method="GET" action="index.php">
            <?php if ($cat_activa): ?>
                <input type="hidden" name="cat" value="<?= e($cat_activa) ?>">
            <?php endif; ?>
            <input type="text" name="q" value="<?= e($busqueda) ?>" placeholder="Buscar noticias…">
            <button class="btn btn-primary btn-sm" type="submit">Buscar</button>
            <?php if ($busqueda || $cat_activa): ?>
                <a href="index.php" class="btn btn-ghost btn-sm">✕ Limpiar</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Chips de categorías -->
    <div class="chips" style="margin-bottom:1.4rem">
        <a href="index.php<?= $busqueda ? '?q='.urlencode($busqueda) : '' ?>"
           class="chip <?= $cat_activa === '' ? 'active' : '' ?>">Todas</a>
        <?php foreach (CATEGORIAS as $c): ?>
            <a href="index.php?cat=<?= urlencode($c) ?><?= $busqueda ? '&q='.urlencode($busqueda) : '' ?>"
               class="chip <?= $cat_activa === $c ? 'active' : '' ?>"><?= e($c) ?></a>
        <?php endforeach; ?>
    </div>

    <?php if (empty($articulos)): ?>
        <div class="empty-state">
            <p>No se encontraron artículos.</p>
            <small>Intenta con otras palabras o cambia la categoría.</small>
        </div>

    <?php else:
        $principal   = $articulos[0];
        $secundarios = array_slice($articulos, 1, 2);
        $resto       = array_slice($articulos, 3);
    ?>

        <!-- Bloque principal -->
        <div class="hero-main">
                <?php if ($principal['foto']): ?>
                    <img class="article-img lg"
                         src="uploads/articulos/<?= e($principal['foto']) ?>"
                         alt="<?= e($principal['titulo']) ?>">
                <?php else: ?>
                    <div class="img-placeholder lg">Fotografía principal</div>
                <?php endif; ?>
                <span class="section-label"><?= e($principal['categoria']) ?></span>
                <h2 class="headline h-xl">
                    <a href="articulo.php?id=<?= $principal['id'] ?>"><?= e($principal['titulo']) ?></a>
                </h2>
                <p class="byline">
                    Por <?= e($principal['autor']) ?> &nbsp;·&nbsp; <?= fecha($principal['publicado_en']) ?>
                </p>
                <p class="excerpt"><?= e(extracto($principal['contenido'], 220)) ?></p>
                <a href="articulo.php?id=<?= $principal['id'] ?>" class="read-more">Leer artículo completo →</a>
            </div>

            <div class="hero-aside">
                <?php foreach ($secundarios as $art): ?>
                <div class="hero-aside-item">
                    <?php if ($art['foto']): ?>
                        <img class="article-img sm"
                             src="uploads/articulos/<?= e($art['foto']) ?>"
                             alt="<?= e($art['titulo']) ?>">
                    <?php else: ?>
                        <div class="img-placeholder sm">Fotografía</div>
                    <?php endif; ?>
                    <span class="section-label"><?= e($art['categoria']) ?></span>
                    <h3 class="headline h-md">
                        <a href="articulo.php?id=<?= $art['id'] ?>"><?= e($art['titulo']) ?></a>
                    </h3>
                    <p class="byline">Por <?= e($art['autor']) ?> · <?= fecha($art['publicado_en']) ?></p>
                    <p class="excerpt" style="font-size:.8rem"><?= e(extracto($art['contenido'], 110)) ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Más noticias -->
        <?php if (!empty($resto)): ?>
        <div class="rule-double"></div>
        <div class="section-header">
            <div class="section-title-bar">Más noticias</div>
        </div>
        <div class="article-grid">
            <?php foreach ($resto as $art): ?>
            <div class="article-card">
                <?php if ($art['foto']): ?>
                    <img class="article-img md"
                         src="uploads/articulos/<?= e($art['foto']) ?>"
                         alt="<?= e($art['titulo']) ?>">
                <?php else: ?>
                    <div class="img-placeholder md">Fotografía</div>
                <?php endif; ?>
                <span class="section-label"><?= e($art['categoria']) ?></span>
                <h3 class="headline h-md" style="margin-bottom:.3rem">
                    <a href="articulo.php?id=<?= $art['id'] ?>"><?= e($art['titulo']) ?></a>
                </h3>
                <p class="byline">Por <?= e($art['autor']) ?> · <?= fecha($art['publicado_en']) ?></p>
                <hr class="rule">
                <p class="excerpt" style="font-size:.8rem"><?= e(extracto($art['contenido'], 130)) ?></p>
                <a href="articulo.php?id=<?= $art['id'] ?>" class="read-more">Leer →</a>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    <?php endif; ?>

</div>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>