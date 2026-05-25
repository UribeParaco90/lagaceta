<?php
require_once __DIR__ . '/config.php';

$base = base_url();

// Cargar todos los periodistas activos
$periodistas = db()->prepare(
    "SELECT u.id, u.nombre, u.foto, u.email, u.creado_en,
            COUNT(a.id) AS total_articulos
     FROM usuarios u
     LEFT JOIN articulos a ON a.autor_id = u.id AND a.estado = 'publicado'
     WHERE u.rol = 'periodista' AND u.activo = 1
     GROUP BY u.id
     ORDER BY u.nombre ASC"
);
$periodistas->execute();
$periodistas = $periodistas->fetchAll();

// Si se selecciona un periodista, cargar sus artículos
$periodista_sel = null;
$arts_periodista = [];

if (isset($_GET['id'])) {
    $pid = intval($_GET['id']);
    $stmt = db()->prepare(
        "SELECT id, nombre, foto, email, creado_en
         FROM usuarios WHERE id = ? AND rol = 'periodista' AND activo = 1"
    );
    $stmt->execute([$pid]);
    $periodista_sel = $stmt->fetch();

    if ($periodista_sel) {
        $stmt2 = db()->prepare(
            "SELECT id, titulo, categoria, foto, publicado_en
             FROM articulos
             WHERE autor_id = ? AND estado = 'publicado'
             ORDER BY publicado_en DESC"
        );
        $stmt2->execute([$pid]);
        $arts_periodista = $stmt2->fetchAll();
    }
}

$titulo_pagina = $periodista_sel ? e($periodista_sel['nombre']) : 'Nuestros periodistas';
$base = base_url();
include __DIR__ . '/partials/header.php';
?>

<main class="page-main">
<div class="container">

    <?php if ($periodista_sel): ?>

        <!-- Vista de un periodista específico -->
        <div style="margin-bottom:1.2rem">
            <a href="periodistas.php" class="btn btn-ghost btn-sm">← Todos los periodistas</a>
        </div>

        <div style="display:grid;grid-template-columns:280px 1fr;gap:2rem;align-items:start">

            <!-- Tarjeta del periodista -->
            <div class="card" style="text-align:center;position:sticky;top:1rem">
                <?php if (!empty($periodista_sel['foto'])): ?>
                    <img src="<?= $base ?>/uploads/periodistas/<?= e($periodista_sel['foto']) ?>"
                         style="width:120px;height:120px;border-radius:50%;object-fit:cover;
                                border:4px solid var(--border);margin:0 auto 1rem">
                <?php else: ?>
                    <div class="avatar"
                         style="width:120px;height:120px;font-size:2.2rem;margin:0 auto 1rem">
                        <?php
                        $partes = explode(' ', $periodista_sel['nombre']);
                        echo strtoupper(mb_substr($partes[0],0,1).(isset($partes[1])?mb_substr($partes[1],0,1):''));
                        ?>
                    </div>
                <?php endif; ?>

                <h2 style="font-family:'Playfair Display',serif;font-size:1.3rem;font-weight:700">
                    <?= e($periodista_sel['nombre']) ?>
                </h2>
                <p style="font-size:.72rem;letter-spacing:2px;text-transform:uppercase;
                           color:var(--red);margin-top:.4rem">Periodista</p>

                <?php if (!empty($periodista_sel['email'])): ?>
                    <p style="font-size:.78rem;color:var(--muted);margin-top:.5rem">
                        <?= e($periodista_sel['email']) ?>
                    </p>
                <?php endif; ?>

                <hr class="rule">

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem">
                    <div>
                        <div style="font-family:'Playfair Display',serif;font-size:1.8rem;
                                    font-weight:700;color:var(--red)">
                            <?= count($arts_periodista) ?>
                        </div>
                        <div style="font-size:.62rem;letter-spacing:1.5px;
                                    text-transform:uppercase;color:var(--muted)">Artículos</div>
                    </div>
                    <div>
                        <div style="font-family:'Playfair Display',serif;font-size:1.8rem;
                                    font-weight:700;color:var(--red)">
                            <?= date('Y', strtotime($periodista_sel['creado_en'])) ?>
                        </div>
                        <div style="font-size:.62rem;letter-spacing:1.5px;
                                    text-transform:uppercase;color:var(--muted)">Desde</div>
                    </div>
                </div>
            </div>

            <!-- Artículos del periodista -->
            <div>
                <div class="section-title-bar" style="margin-bottom:1.2rem">
                    Artículos de <?= e($periodista_sel['nombre']) ?>
                </div>

                <?php if (empty($arts_periodista)): ?>
                    <div class="empty-state">
                        <p>Este periodista aún no tiene artículos publicados.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($arts_periodista as $art): ?>
                    <div style="display:flex;gap:1rem;margin-bottom:1.2rem;
                                padding-bottom:1.2rem;border-bottom:1px solid var(--border)">
                        <?php if (!empty($art['foto'])): ?>
                            <img src="<?= $base ?>/uploads/articulos/<?= e($art['foto']) ?>"
                                 style="width:120px;height:80px;object-fit:cover;
                                        border-radius:2px;flex-shrink:0">
                        <?php else: ?>
                            <div class="img-placeholder"
                                 style="width:120px;height:80px;flex-shrink:0;margin:0">
                                Foto
                            </div>
                        <?php endif; ?>
                        <div>
                            <span class="section-label"><?= e($art['categoria']) ?></span>
                            <h3 class="headline h-sm" style="margin-top:.2rem">
                                <a href="articulo.php?id=<?= $art['id'] ?>">
                                    <?= e($art['titulo']) ?>
                                </a>
                            </h3>
                            <p class="byline"><?= fecha($art['publicado_en']) ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

        </div>

    <?php else: ?>

        <!-- Vista de todos los periodistas -->
        <div class="section-title-bar" style="margin-bottom:1.5rem">
            Nuestro equipo de periodistas
        </div>

        <?php if (empty($periodistas)): ?>
            <div class="empty-state">
                <p>No hay periodistas registrados aún.</p>
            </div>
        <?php else: ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:1.2rem">
            <?php foreach ($periodistas as $p): ?>
            <a href="periodistas.php?id=<?= $p['id'] ?>"
               style="text-decoration:none;color:inherit">
                <div class="card" style="text-align:center;transition:box-shadow .2s;cursor:pointer"
                     onmouseover="this.style.boxShadow='0 4px 20px rgba(26,16,8,.12)'"
                     onmouseout="this.style.boxShadow='none'">

                    <?php if (!empty($p['foto'])): ?>
                        <img src="<?= $base ?>/uploads/periodistas/<?= e($p['foto']) ?>"
                             style="width:90px;height:90px;border-radius:50%;object-fit:cover;
                                    border:3px solid var(--border);margin:0 auto .8rem">
                    <?php else: ?>
                        <div class="avatar"
                             style="width:90px;height:90px;font-size:1.6rem;margin:0 auto .8rem">
                            <?php
                            $partes = explode(' ', $p['nombre']);
                            echo strtoupper(mb_substr($partes[0],0,1).(isset($partes[1])?mb_substr($partes[1],0,1):''));
                            ?>
                        </div>
                    <?php endif; ?>

                    <h3 style="font-family:'Playfair Display',serif;font-size:1rem;font-weight:700">
                        <?= e($p['nombre']) ?>
                    </h3>
                    <p style="font-size:.68rem;letter-spacing:2px;text-transform:uppercase;
                               color:var(--red);margin-top:.3rem">Periodista</p>

                    <hr class="rule">

                    <p style="font-size:.78rem;color:var(--muted)">
                        <strong style="color:var(--ink);font-size:1rem">
                            <?= $p['total_articulos'] ?>
                        </strong>
                        <?= $p['total_articulos'] == 1 ? 'artículo publicado' : 'artículos publicados' ?>
                    </p>

                    <p style="font-size:.7rem;color:var(--muted);margin-top:.3rem">
                        Desde <?= date('Y', strtotime($p['creado_en'])) ?>
                    </p>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    <?php endif; ?>

</div>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>