<?php
require_once __DIR__ . '/config.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: index.php'); exit; }

$stmt = db()->prepare(
    "SELECT a.*, u.nombre AS autor
     FROM articulos a
     JOIN usuarios u ON a.autor_id = u.id
     WHERE a.id = ? AND a.estado = 'publicado'"
);
$stmt->execute([$id]);
$art = $stmt->fetch();

if (!$art) {
    header('HTTP/1.0 404 Not Found');
    $titulo_pagina = 'Artículo no encontrado';
    include __DIR__ . '/partials/header.php';
    echo '<div class="container" style="padding:3rem 0">
            <div class="empty-state">
                <p>Este artículo no existe o no está publicado.</p>
                <small><a href="index.php">← Volver a la portada</a></small>
            </div>
          </div>';
    include __DIR__ . '/partials/footer.php';
    exit;
}

$titulo_pagina    = $art['titulo'];
$categoria_activa = $art['categoria'];

// Artículos relacionados de la misma categoría
$stmt2 = db()->prepare(
    "SELECT id, titulo, publicado_en, categoria
     FROM articulos
     WHERE estado = 'publicado' AND categoria = ? AND id != ?
     ORDER BY publicado_en DESC LIMIT 3"
);
$stmt2->execute([$art['categoria'], $id]);
$relacionados = $stmt2->fetchAll();

include __DIR__ . '/partials/header.php';
?>

<main class="page-main">
<div class="container">

    <div style="margin-bottom:1.2rem">
        <a href="index.php" class="btn btn-ghost btn-sm">← Volver a la portada</a>
        &nbsp;
        <a href="index.php?cat=<?= urlencode($art['categoria']) ?>" class="btn btn-ghost btn-sm">
            Ver más en <?= e($art['categoria']) ?>
        </a>
    </div>

    <div class="container-sm" style="padding:0">

        <!-- Cabecera del artículo -->
        <div class="article-header">
            <span class="tag tag-red"><?= e($art['categoria']) ?></span>
            <h1 class="headline h-xl" style="margin-top:.8rem; line-height:1.2">
                <?= e($art['titulo']) ?>
            </h1>
            <p class="byline" style="margin-top:.6rem; font-size:.8rem; display:flex; align-items:center; justify-content:center; gap:.6rem">
                <?php
                $stmt3 = db()->prepare("SELECT foto FROM usuarios WHERE nombre = ?");
                $stmt3->execute([$art['autor']]);
                $autor_data = $stmt3->fetch();
                ?>
                <?php if (!empty($autor_data['foto'])): ?>
                    <img class="avatar-img"
                         src="<?= $base ?>/uploads/periodistas/<?= e($autor_data['foto']) ?>"
                         alt="<?= e($art['autor']) ?>">
                <?php else: ?>
                    <div class="avatar" style="width:28px;height:28px;font-size:.65rem">
                        <?php
                        $partes = explode(' ', $art['autor']);
                        echo strtoupper(mb_substr($partes[0], 0, 1) . (isset($partes[1]) ? mb_substr($partes[1], 0, 1) : ''));
                        ?>
                    </div>
                <?php endif; ?>
                Por <strong><?= e($art['autor']) ?></strong>
                &nbsp;·&nbsp;
                <?= fecha($art['publicado_en']) ?>
            </p>
        </div>

        <!-- Imagen destacada -->
        <?php if ($art['foto']): ?>
            <img src="<?= $base ?>/uploads/articulos/<?= e($art['foto']) ?>"
                 alt="<?= e($art['titulo']) ?>"
                 style="width:100%; height:320px; object-fit:cover; display:block; margin-bottom:1.6rem;">
        <?php else: ?>
            <div class="img-placeholder xl">Fotografía del artículo</div>
        <?php endif; ?>

        <!-- Cuerpo del artículo -->
        <div class="article-body" style="margin-top:1.6rem">
            <?php
            $parrafos = explode("\n", trim($art['contenido']));
            foreach ($parrafos as $p):
                $p = trim($p);
                if ($p !== ''):
            ?>
                <p><?= e($p) ?></p>
            <?php
                endif;
            endforeach;
            ?>
        </div>

    </div>

    <!-- Artículos relacionados -->
    <?php if (!empty($relacionados)): ?>
    <div class="rule-double"></div>
    <div class="section-header">
        <div class="section-title-bar">También en <?= e($art['categoria']) ?></div>
    </div>
    <div class="article-grid">
        <?php foreach ($relacionados as $r): ?>
        <div class="article-card">
            <span class="section-label"><?= e($r['categoria']) ?></span>
            <h3 class="headline h-sm">
                <a href="articulo.php?id=<?= $r['id'] ?>"><?= e($r['titulo']) ?></a>
            </h3>
            <p class="byline"><?= fecha($r['publicado_en']) ?></p>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

</div>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>