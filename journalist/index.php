<?php
require_once __DIR__ . '/../config.php';
requerir_periodista();

$base    = base_url();
$usuario = usuario_actual();
$pdo     = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'eliminar') {
    $aid = intval($_POST['aid']);
    $pdo->prepare("DELETE FROM articulos WHERE id = ? AND autor_id = ?")->execute([$aid, $usuario['id']]);
    header('Location: index.php?eliminado=1');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM articulos WHERE autor_id = ? ORDER BY creado_en DESC");
$stmt->execute([$usuario['id']]);
$articulos = $stmt->fetchAll();

$publicados = count(array_filter($articulos, fn($a) => $a['estado'] === 'publicado'));
$borradores = count(array_filter($articulos, fn($a) => $a['estado'] === 'borrador'));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi panel — <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= $base ?>/assets/style.css">
</head>
<body style="background:#f0ebe0">

<?php
$stmt_foto = $pdo->prepare("SELECT foto FROM usuarios WHERE id = ?");
$stmt_foto->execute([$usuario['id']]);
$datos_periodista = $stmt_foto->fetch();
?>
<div class="dash-header">
    <div style="display:flex;align-items:center;gap:1rem">
        <?php if (!empty($datos_periodista['foto'])): ?>
            <img class="avatar-img lg"
                 src="<?= $base ?>/uploads/periodistas/<?= e($datos_periodista['foto']) ?>"
                 alt="<?= e($usuario['nombre']) ?>">
        <?php else: ?>
            <div class="avatar" style="width:56px;height:56px;font-size:1.1rem">
                <?php
                $partes = explode(' ', $usuario['nombre']);
                echo strtoupper(mb_substr($partes[0], 0, 1) . (isset($partes[1]) ? mb_substr($partes[1], 0, 1) : ''));
                ?>
            </div>
        <?php endif; ?>
        <div>
            <div class="dash-subtitle">Sala de redacción</div>
            <div class="dash-title">Bienvenido, <?= e($usuario['nombre']) ?></div>
        </div>
    </div>
    <div style="display:flex;gap:.5rem">
        <a href="editor.php" class="btn btn-primary btn-sm">+ Nuevo artículo</a>
        <a href="perfil.php" class="btn btn-sm"
           style="border-color:#5a4030;color:#c8a97a;background:transparent">Mi Perfil</a>
        <a href="<?= $base ?>/index.php" class="btn btn-sm"
           style="border-color:#5a4030;color:#c8a97a;background:transparent">← Portada</a>
        <a href="<?= $base ?>/logout.php" class="btn btn-sm"
           style="border-color:#5a4030;color:#a89070;background:transparent">Salir</a>
    </div>
</div>

<div class="container" style="padding-top:1.5rem">

    <?php if (isset($_GET['guardado'])): ?>
        <div class="alert alert-success">Borrador guardado correctamente.</div>
    <?php elseif (isset($_GET['publicado'])): ?>
        <div class="alert alert-success">¡Artículo publicado exitosamente!</div>
    <?php elseif (isset($_GET['eliminado'])): ?>
        <div class="alert alert-info">Artículo eliminado.</div>
    <?php endif; ?>

    <!-- Estadísticas -->
    <div class="stats-row" style="grid-template-columns:repeat(3,1fr)">
        <div class="stat-box">
            <div class="stat-num"><?= count($articulos) ?></div>
            <div class="stat-label">Mis artículos</div>
        </div>
        <div class="stat-box">
            <div class="stat-num"><?= $publicados ?></div>
            <div class="stat-label">Publicados</div>
        </div>
        <div class="stat-box">
            <div class="stat-num"><?= $borradores ?></div>
            <div class="stat-label">Borradores</div>
        </div>
    </div>

    <!-- Lista de artículos -->
    <div class="card">
        <div class="section-header">
            <div class="section-title-bar">Mis publicaciones</div>
            <a href="editor.php" class="btn btn-primary btn-sm">+ Escribir nuevo</a>
        </div>

        <?php if (empty($articulos)): ?>
            <div class="empty-state">
                <p>Aún no has escrito ningún artículo.</p>
                <small>¡Empieza a escribir tu primera nota!</small>
                <br><br>
                <a href="editor.php" class="btn btn-primary">Escribir primer artículo →</a>
            </div>
        <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Título</th>
                        <th>Categoría</th>
                        <th>Estado</th>
                        <th>Palabras</th>
                        <th>Fecha</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($articulos as $art): ?>
                    <tr>
                        <td style="max-width:280px">
                            <?php if ($art['estado'] === 'publicado'): ?>
                                <a href="<?= $base ?>/articulo.php?id=<?= $art['id'] ?>"
                                   style="color:var(--red);font-size:.82rem;font-weight:600">
                                    <?= e($art['titulo']) ?>
                                </a>
                            <?php else: ?>
                                <strong style="font-size:.82rem"><?= e($art['titulo']) ?></strong>
                            <?php endif; ?>
                        </td>
                        <td><span class="tag" style="font-size:.6rem"><?= e($art['categoria']) ?></span></td>
                        <td>
                            <span class="badge <?= $art['estado'] === 'publicado' ? 'badge-green' : 'badge-yellow' ?>">
                                <?= $art['estado'] === 'publicado' ? 'Publicado' : 'Borrador' ?>
                            </span>
                        </td>
                        <td style="text-align:center;color:var(--muted)">
                            <?= str_word_count(strip_tags($art['contenido'])) ?>
                        </td>
                        <td style="color:var(--muted);font-size:.73rem"><?= fecha($art['creado_en']) ?></td>
                        <td>
                            <div class="actions">
                                <a href="editor.php?id=<?= $art['id'] ?>" class="btn btn-sm btn-secondary">
                                    Editar
                                </a>
                                <form method="POST"
                                      onsubmit="return confirm('¿Eliminar este artículo?')">
                                    <input type="hidden" name="accion" value="eliminar">
                                    <input type="hidden" name="aid"    value="<?= $art['id'] ?>">
                                    <button class="btn btn-sm btn-danger" type="submit">Eliminar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

</div>

<footer class="site-footer" style="margin-top:2rem">
    <div class="container">
        <?= SITE_NAME ?> &copy; <?= date('Y') ?> — Sala de redacción de <?= e($usuario['nombre']) ?>
    </div>
</footer>
</body>
</html>