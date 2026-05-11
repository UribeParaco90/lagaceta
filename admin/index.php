<?php
require_once __DIR__ . '/../config.php';
requerir_admin();

$base = base_url();
$pdo  = db();

$mensaje = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    // Registrar nuevo periodista
  if ($accion === 'crear_periodista') {
        $nombre   = trim($_POST['nombre']   ?? '');
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email']    ?? '');
        $password = trim($_POST['password'] ?? '');

        if (!$nombre || !$username || !$password) {
            $error = 'Nombre, usuario y contraseña son obligatorios.';
        } elseif (strlen($password) < 6) {
            $error = 'La contraseña debe tener al menos 6 caracteres.';
        } else {
            $check = $pdo->prepare("SELECT id FROM usuarios WHERE username = ?");
            $check->execute([$username]);
            if ($check->fetch()) {
                $error = 'El nombre de usuario "' . e($username) . '" ya existe.';
            } else {
                // Procesar foto de perfil
                $foto = null;
                if (!empty($_FILES['foto']['name'])) {
                    $ext      = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                    $permitidos = ['jpg','jpeg','png','webp'];
                    if (!in_array($ext, $permitidos)) {
                        $error = 'La foto debe ser JPG, PNG o WEBP.';
                    } elseif ($_FILES['foto']['size'] > 2 * 1024 * 1024) {
                        $error = 'La foto no puede pesar más de 2MB.';
                    } else {
                        $nombre_archivo = 'periodista_' . time() . '_' . uniqid() . '.' . $ext;
                        $ruta           = __DIR__ . '/../uploads/periodistas/' . $nombre_archivo;
                        move_uploaded_file($_FILES['foto']['tmp_name'], $ruta);
                        $foto = $nombre_archivo;
                    }
                }

                if (!$error) {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $pdo->prepare(
                        "INSERT INTO usuarios (nombre, username, password, email, foto, rol)
                         VALUES (?, ?, ?, ?, ?, 'periodista')"
                    )->execute([$nombre, $username, $hash, $email, $foto]);
                    $mensaje = 'Periodista "' . e($nombre) . '" registrado exitosamente.';
                }
            }
        }
    }

    // Activar / desactivar periodista
    if ($accion === 'toggle_activo') {
        $uid = intval($_POST['uid']);
        $pdo->prepare("UPDATE usuarios SET activo = NOT activo WHERE id = ? AND rol = 'periodista'")->execute([$uid]);
        $mensaje = 'Estado del periodista actualizado.';
    }

    // Eliminar periodista
    if ($accion === 'eliminar') {
        $uid = intval($_POST['uid']);
        $pdo->prepare("DELETE FROM usuarios WHERE id = ? AND rol = 'periodista'")->execute([$uid]);
        $mensaje = 'Periodista eliminado.';
    }

    // Publicar / despublicar artículo
    if ($accion === 'toggle_articulo') {
        $aid = intval($_POST['aid']);
        $pdo->prepare(
            "UPDATE articulos SET
                estado = IF(estado='publicado','borrador','publicado'),
                publicado_en = IF(estado='borrador', NOW(), publicado_en)
             WHERE id = ?"
        )->execute([$aid]);
        $mensaje = 'Estado del artículo actualizado.';
    }

    // Eliminar artículo
    if ($accion === 'eliminar_articulo') {
        $aid = intval($_POST['aid']);
        $pdo->prepare("DELETE FROM articulos WHERE id = ?")->execute([$aid]);
        $mensaje = 'Artículo eliminado.';
    }
}

// Cargar datos
$periodistas = $pdo->query(
    "SELECT u.*, COUNT(a.id) AS total_articulos
     FROM usuarios u
     LEFT JOIN articulos a ON a.autor_id = u.id
     WHERE u.rol = 'periodista'
     GROUP BY u.id
     ORDER BY u.creado_en DESC"
)->fetchAll();

$articulos = $pdo->query(
    "SELECT a.*, u.nombre AS autor
     FROM articulos a
     JOIN usuarios u ON a.autor_id = u.id
     ORDER BY a.creado_en DESC"
)->fetchAll();

$total_publicados = count(array_filter($articulos, fn($a) => $a['estado'] === 'publicado'));
$total_borradores = count(array_filter($articulos, fn($a) => $a['estado'] === 'borrador'));
$tab = $_GET['tab'] ?? 'periodistas';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin — <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= $base ?>/assets/style.css">
</head>
<body style="background:#f0ebe0">

<div class="dash-header">
    <div>
        <div class="dash-subtitle">Panel de administración</div>
        <div class="dash-title"><?= SITE_NAME ?> — Control editorial</div>
    </div>
    <div style="display:flex;gap:.5rem">
        <a href="<?= $base ?>/index.php" class="btn btn-sm"
           style="border-color:#5a4030;color:#c8a97a;background:transparent">← Portada</a>
        <a href="<?= $base ?>/logout.php" class="btn btn-sm"
           style="border-color:#5a4030;color:#a89070;background:transparent">Salir</a>
    </div>
</div>

<div class="container" style="padding-top:1.5rem">

    <?php if ($mensaje): ?>
        <div class="alert alert-success"><?= $mensaje ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <!-- Estadísticas -->
    <div class="stats-row">
        <div class="stat-box">
            <div class="stat-num"><?= count($periodistas) ?></div>
            <div class="stat-label">Periodistas</div>
        </div>
        <div class="stat-box">
            <div class="stat-num"><?= count($articulos) ?></div>
            <div class="stat-label">Artículos totales</div>
        </div>
        <div class="stat-box">
            <div class="stat-num"><?= $total_publicados ?></div>
            <div class="stat-label">Publicados</div>
        </div>
        <div class="stat-box">
            <div class="stat-num"><?= $total_borradores ?></div>
            <div class="stat-label">Borradores</div>
        </div>
    </div>

    <!-- Tabs -->
    <div class="tabs">
        <a href="?tab=periodistas" class="tab-item <?= $tab === 'periodistas' ? 'active' : '' ?>">Periodistas</a>
        <a href="?tab=articulos"   class="tab-item <?= $tab === 'articulos'   ? 'active' : '' ?>">Artículos</a>
        <a href="?tab=nuevo"       class="tab-item <?= $tab === 'nuevo'       ? 'active' : '' ?>">+ Registrar periodista</a>
    </div>

    <!-- TAB: Periodistas -->
    <?php if ($tab === 'periodistas'): ?>
    <div class="card">
        <div class="section-header">
            <div class="section-title-bar">Equipo de redacción</div>
            <a href="?tab=nuevo" class="btn btn-primary btn-sm">+ Registrar periodista</a>
        </div>

        <?php if (empty($periodistas)): ?>
            <div class="empty-state">
                <p>No hay periodistas registrados.</p>
                <small>Usa la pestaña "Registrar periodista" para añadir al equipo.</small>
            </div>
        <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Usuario</th>
                        <th>Email</th>
                        <th>Artículos</th>
                        <th>Estado</th>
                        <th>Registrado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($periodistas as $p): ?>
                    <tr>
                        <td>
                            <div class="user-row">
                                <?php if ($p['foto']): ?>
                                    <img class="avatar-img"
                                         src="<?= $base ?>/uploads/periodistas/<?= e($p['foto']) ?>"
                                         alt="<?= e($p['nombre']) ?>">
                                <?php else: ?>
                                    <div class="avatar">
                                        <?php
                                        $partes = explode(' ', $p['nombre']);
                                        echo strtoupper(mb_substr($partes[0], 0, 1) . (isset($partes[1]) ? mb_substr($partes[1], 0, 1) : ''));
                                        ?>
                                    </div>
                                <?php endif; ?>
                                <strong><?= e($p['nombre']) ?></strong>
                            </div>
                        </td>
                        <td style="font-family:monospace;color:var(--muted)">@<?= e($p['username']) ?></td>
                        <td style="color:var(--muted)"><?= $p['email'] ? e($p['email']) : '—' ?></td>
                        <td style="text-align:center">
                            <span class="badge badge-gray"><?= $p['total_articulos'] ?></span>
                        </td>
                        <td>
                            <span class="badge <?= $p['activo'] ? 'badge-green' : 'badge-red' ?>">
                                <?= $p['activo'] ? 'Activo' : 'Inactivo' ?>
                            </span>
                        </td>
                        <td style="color:var(--muted);font-size:.75rem"><?= fecha($p['creado_en']) ?></td>
                        <td>
                            <div class="actions">
                                <form method="POST">
                                    <input type="hidden" name="accion" value="toggle_activo">
                                    <input type="hidden" name="uid"    value="<?= $p['id'] ?>">
                                    <button class="btn btn-sm btn-secondary" type="submit">
                                        <?= $p['activo'] ? 'Desactivar' : 'Activar' ?>
                                    </button>
                                </form>
                                <form method="POST"
                                      onsubmit="return confirm('¿Eliminar a <?= e($p['nombre']) ?>?')">
                                    <input type="hidden" name="accion" value="eliminar">
                                    <input type="hidden" name="uid"    value="<?= $p['id'] ?>">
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
    <?php endif; ?>

    <!-- TAB: Artículos -->
    <?php if ($tab === 'articulos'): ?>
    <div class="card">
        <div class="section-header">
            <div class="section-title-bar">Todos los artículos</div>
        </div>

        <?php if (empty($articulos)): ?>
            <div class="empty-state"><p>No hay artículos en el sistema.</p></div>
        <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Título</th>
                        <th>Autor</th>
                        <th>Categoría</th>
                        <th>Estado</th>
                        <th>Fecha</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($articulos as $art): ?>
                    <tr>
                        <td style="max-width:260px">
                            <a href="<?= $base ?>/articulo.php?id=<?= $art['id'] ?>"
                               style="color:var(--red);font-size:.82rem;font-weight:600">
                                <?= e($art['titulo']) ?>
                            </a>
                        </td>
                        <td style="color:var(--muted)"><?= e($art['autor']) ?></td>
                        <td><span class="tag" style="font-size:.6rem"><?= e($art['categoria']) ?></span></td>
                        <td>
                            <span class="badge <?= $art['estado'] === 'publicado' ? 'badge-green' : 'badge-yellow' ?>">
                                <?= $art['estado'] === 'publicado' ? 'Publicado' : 'Borrador' ?>
                            </span>
                        </td>
                        <td style="color:var(--muted);font-size:.73rem"><?= fecha($art['creado_en']) ?></td>
                        <td>
                            <div class="actions">
                                <form method="POST">
                                    <input type="hidden" name="accion" value="toggle_articulo">
                                    <input type="hidden" name="aid"    value="<?= $art['id'] ?>">
                                    <button class="btn btn-sm btn-secondary" type="submit">
                                        <?= $art['estado'] === 'publicado' ? 'Despublicar' : 'Publicar' ?>
                                    </button>
                                </form>
                                <form method="POST"
                                      onsubmit="return confirm('¿Eliminar este artículo definitivamente?')">
                                    <input type="hidden" name="accion" value="eliminar_articulo">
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
    <?php endif; ?>

    <!-- TAB: Registrar periodista -->
    <?php if ($tab === 'nuevo'): ?>
    <div class="card" style="max-width:520px">
        <div class="section-title-bar" style="margin-bottom:1.4rem">Registrar nuevo periodista</div>

        <form method="POST" action="?tab=nuevo" enctype="multipart/form-data">
            <input type="hidden" name="accion" value="crear_periodista">

            <div class="form-group">
                <label class="form-label" for="nombre">Nombre completo *</label>
                <input class="form-control" type="text" id="nombre" name="nombre"
                       value="<?= e($_POST['nombre'] ?? '') ?>"
                       placeholder="Ej: María García" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="username_new">Nombre de usuario *</label>
                <input class="form-control" type="text" id="username_new" name="username"
                       value="<?= e($_POST['username'] ?? '') ?>"
                       placeholder="Ej: mgarcia" required>
                <p class="form-hint">Solo letras, números y puntos. Sin espacios.</p>
            </div>

            <div class="form-group">
                <label class="form-label" for="email">Correo electrónico</label>
                <input class="form-control" type="email" id="email" name="email"
                       value="<?= e($_POST['email'] ?? '') ?>"
                       placeholder="correo@lagaceta.co">
            </div>

            <div class="form-group">
                <label class="form-label" for="password_new">Contraseña *</label>
                <input class="form-control" type="password" id="password_new" name="password"
                       placeholder="Mínimo 6 caracteres" required>
            </div>

            <div class="form-group">
                <label class="form-label">Foto de perfil</label>
                <div class="file-input-wrap">
                    <label for="foto_perfil">
                        <span>Seleccionar foto</span> o arrastra aquí
                    </label>
                    <input type="file" id="foto_perfil" name="foto"
                           accept="image/jpg,image/jpeg,image/png,image/webp"
                           onchange="previewFoto(this, 'preview_perfil')">
                    <img id="preview_perfil" class="file-preview" src="" alt="Vista previa">
                </div>
                <p class="form-hint">JPG, PNG o WEBP. Máximo 2MB.</p>
            </div>

            <div style="display:flex;gap:.8rem;justify-content:flex-end;margin-top:1rem">
                <a href="?tab=periodistas" class="btn btn-secondary">Cancelar</a>
                <button class="btn btn-primary" type="submit">Registrar periodista</button>
            </div>
        </form>
    </div>
    <?php endif; ?>

</div>

<footer class="site-footer" style="margin-top:2rem">
    <div class="container">
        <?= SITE_NAME ?> &copy; <?= date('Y') ?> — Panel de administración
    </div>
</footer>
<script>
    
function previewFoto(input, previewId) {
    const preview = document.getElementById(previewId);
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            preview.src = e.target.result;
            preview.classList.add('visible');
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
</body>
</html>