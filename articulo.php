<?php
require_once __DIR__ . '/config.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { 
    header('Location: ' . base_url() . '/index.php'); 
    exit; 
}

$stmt = db()->prepare(
    "SELECT a.id, a.titulo, a.contenido, a.categoria, a.publicado_en,
            a.foto, u.nombre AS autor, u.foto AS autor_foto
     FROM articulos a
     JOIN usuarios u ON a.autor_id = u.id
     WHERE a.id = ? AND a.estado = 'publicado'"
);
$stmt->execute([$id]);
$art = $stmt->fetch();

if (!$art) {
    header('HTTP/1.0 404 Not Found');
    $titulo_pagina = 'Artículo no encontrado';
    $base = base_url();
    include __DIR__ . '/partials/header.php';
    echo '<div class="container" style="padding:3rem 0">
            <div class="empty-state">
                <p>Este artículo no existe o no está publicado.</p>
                <small><a href="' . base_url() . '/index.php">← Volver a la portada</a></small>
            </div>
          </div>';
    include __DIR__ . '/partials/footer.php';
    exit;
}

$titulo_pagina    = $art['titulo'];
$categoria_activa = $art['categoria'];
$base             = base_url();

include __DIR__ . '/partials/header.php';
?>

<main class="page-main">
<div class="container">

    <div style="margin-bottom:1.2rem">
        <a href="<?= $base ?>/index.php" class="btn btn-ghost btn-sm">← Volver a la portada</a>
        &nbsp;
        <a href="<?= $base ?>/index.php?cat=<?= urlencode($art['categoria']) ?>" class="btn btn-ghost btn-sm">
            Ver más en <?= e($art['categoria']) ?>
        </a>
    </div>

    <div class="container-sm" style="padding:0">

        <!-- Cabecera -->
        <div class="article-header">
            <span class="tag tag-red"><?= e($art['categoria']) ?></span>
            <h1 class="headline h-xl" style="margin-top:.8rem;line-height:1.2">
                <?= e($art['titulo']) ?>
            </h1>
            <p class="byline" style="margin-top:.6rem;font-size:.8rem;display:flex;align-items:center;justify-content:center;gap:.6rem">
                <?php if (!empty($art['autor_foto'])): ?>
                    <img src="<?= $base ?>/uploads/periodistas/<?= e($art['autor_foto']) ?>"
                         style="width:28px;height:28px;border-radius:50%;object-fit:cover">
                <?php else: ?>
                    <div class="avatar" style="width:28px;height:28px;font-size:.65rem">
                        <?php
                        $partes = explode(' ', $art['autor']);
                        echo strtoupper(mb_substr($partes[0],0,1).(isset($partes[1])?mb_substr($partes[1],0,1):''));
                        ?>
                    </div>
                <?php endif; ?>
                Por <strong><?= e($art['autor']) ?></strong>
                &nbsp;·&nbsp;
                <?= fecha($art['publicado_en']) ?>
            </p>
        </div>

        <!-- Foto de portada -->
        <?php if ($art['foto']): ?>
            <img src="<?= $base ?>/uploads/articulos/<?= e($art['foto']) ?>"
                 alt="<?= e($art['titulo']) ?>"
                 style="width:100%;height:320px;object-fit:cover;display:block;margin-bottom:1.6rem;border-radius:2px">
        <?php else: ?>
            <div class="img-placeholder xl">Fotografía del artículo</div>
        <?php endif; ?>

        <!-- Cuerpo del artículo -->
        <div class="article-body" style="margin-top:1.6rem">
            <?php
            $parrafos = explode("\n", trim($art['contenido']));
            foreach ($parrafos as $p):
                $p = trim($p);
                if ($p !== ''): ?>
                    <p><?= e($p) ?></p>
                <?php endif;
            endforeach;
            ?>
        </div>

    </div>
</div>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>
                        }
                    }
                }

                $pdo->prepare("UPDATE usuarios SET nombre = ?, email = ?, foto = ? WHERE id = ?")
                    ->execute([$nombre, $email, $foto, $usuario['id']]);

                // Actualizar sesión
                $_SESSION['usuario']['nombre'] = $nombre;
                $mensaje = 'Perfil actualizado correctamente.';

                // Recargar datos
                $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
                $stmt->execute([$usuario['id']]);
                $perfil = $stmt->fetch();
            }
        }
    }

    // Cambiar contraseña
    if ($accion === 'cambiar_password') {
        $actual   = $_POST['password_actual']  ?? '';
        $nueva    = $_POST['password_nueva']   ?? '';
        $confirmar = $_POST['password_confirmar'] ?? '';

        if (!$actual || !$nueva || !$confirmar) {
            $error = 'Todos los campos de contraseña son obligatorios.';
        } elseif (!password_verify($actual, $perfil['password'])) {
            $error = 'La contraseña actual no es correcta.';
        } elseif (strlen($nueva) < 6) {
            $error = 'La nueva contraseña debe tener al menos 6 caracteres.';
        } elseif ($nueva !== $confirmar) {
            $error = 'Las contraseñas nuevas no coinciden.';
        } else {
            $hash = password_hash($nueva, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE usuarios SET password = ? WHERE id = ?")
                ->execute([$hash, $usuario['id']]);
            $mensaje = 'Contraseña cambiada correctamente.';
        }
    }
}

// Mis estadísticas
$stats = $pdo->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(estado = 'publicado') AS publicados,
        SUM(estado = 'borrador')  AS borradores
     FROM articulos WHERE autor_id = ?"
);
$stats->execute([$usuario['id']]);
$stats = $stats->fetch();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil — <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= $base ?>/assets/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css">
</head>
<body style="background:#f0ebe0">

<div class="dash-header">
    <div>
        <div class="dash-subtitle">Sala de redacción</div>
        <div class="dash-title">Mi Perfil</div>
    </div>
    <div style="display:flex;gap:.5rem">
        <a href="index.php" class="btn btn-sm"
           style="border-color:#5a4030;color:#c8a97a;background:transparent">← Mi panel</a>
        <a href="<?= $base ?>/logout.php" class="btn btn-sm"
           style="border-color:#5a4030;color:#a89070;background:transparent">Salir</a>
    </div>
</div>

<div class="container" style="padding-top:1.5rem;padding-bottom:3rem">

    <?php if ($mensaje): ?>
        <div class="alert alert-success"><?= e($mensaje) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 2fr;gap:1.5rem;align-items:start">

        <!-- Columna izquierda: foto y stats -->
        <div>
            <div class="card" style="text-align:center">
                <!-- Foto de perfil -->
                <?php if (!empty($perfil['foto'])): ?>
                    <img src="<?= $base ?>/uploads/periodistas/<?= e($perfil['foto']) ?>"
                         style="width:110px;height:110px;border-radius:50%;object-fit:cover;border:4px solid var(--border);margin:0 auto 1rem">
                <?php else: ?>
                    <div class="avatar"
                         style="width:110px;height:110px;font-size:2rem;margin:0 auto 1rem">
                        <?php
                        $partes = explode(' ', $perfil['nombre']);
                        echo strtoupper(mb_substr($partes[0],0,1).(isset($partes[1])?mb_substr($partes[1],0,1):''));
                        ?>
                    </div>
                <?php endif; ?>

                <h3 style="font-family:'Playfair Display',serif;font-size:1.1rem">
                    <?= e($perfil['nombre']) ?>
                </h3>
                <p style="font-size:.75rem;color:var(--muted);margin-top:.3rem">
                    @<?= e($perfil['username']) ?>
                </p>
                <p style="font-size:.72rem;color:var(--muted);margin-top:.2rem">
                    <?= e($perfil['email']) ?>
                </p>
                <p style="font-size:.7rem;letter-spacing:2px;text-transform:uppercase;
                           color:var(--red);margin-top:.5rem">Periodista</p>

                <hr class="rule">

                <!-- Estadísticas -->
                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:.5rem;margin-top:.5rem">
                    <div>
                        <div style="font-family:'Playfair Display',serif;font-size:1.5rem;
                                    font-weight:700;color:var(--red)"><?= $stats['total'] ?></div>
                        <div style="font-size:.62rem;letter-spacing:1.5px;text-transform:uppercase;
                                    color:var(--muted)">Total</div>
                    </div>
                    <div>
                        <div style="font-family:'Playfair Display',serif;font-size:1.5rem;
                                    font-weight:700;color:var(--red)"><?= $stats['publicados'] ?></div>
                        <div style="font-size:.62rem;letter-spacing:1.5px;text-transform:uppercase;
                                    color:var(--muted)">Publicados</div>
                    </div>
                    <div>
                        <div style="font-family:'Playfair Display',serif;font-size:1.5rem;
                                    font-weight:700;color:var(--red)"><?= $stats['borradores'] ?></div>
                        <div style="font-size:.62rem;letter-spacing:1.5px;text-transform:uppercase;
                                    color:var(--muted)">Borradores</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Columna derecha: formularios -->
        <div>
            <!-- Información personal -->
            <div class="card">
                <div class="section-title-bar" style="margin-bottom:1.3rem">
                    Información personal
                </div>

                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="accion" value="actualizar_info">

                    <div class="form-group">
                        <label class="form-label">Nombre completo</label>
                        <input class="form-control" type="text" name="nombre"
                               value="<?= e($perfil['nombre']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Correo electrónico</label>
                        <input class="form-control" type="email" name="email"
                               value="<?= e($perfil['email'] ?? '') ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Foto de perfil</label>
                        <div class="file-input-wrap">
                            <label for="foto_perfil">
                                <span>Seleccionar foto</span> o arrastra aquí
                            </label>
                            <input type="file" id="foto_perfil"
                                   accept="image/jpeg,image/png,image/webp">
                        </div>
                        <p class="form-hint">JPG, PNG o WEBP · Máx 2MB · Proporción 1:1</p>

                        <!-- Recortador -->
                        <div id="crop_wrap" style="display:none;margin-top:1rem">
                            <p class="form-label" style="margin-bottom:.5rem">Ajusta el recorte</p>
                            <div style="max-height:350px;overflow:hidden;background:#1a1008;border-radius:2px">
                                <img id="crop_img" style="max-width:100%;display:block">
                            </div>
                            <div style="display:flex;gap:.8rem;margin-top:.8rem">
                                <button type="button" class="btn btn-primary"
                                        id="btn_confirmar">✓ Confirmar</button>
                                <button type="button" class="btn btn-secondary"
                                        id="btn_cancelar">Cancelar</button>
                            </div>
                        </div>

                        <!-- Vista previa -->
                        <div id="preview_wrap" style="display:none;margin-top:1rem">
                            <p class="form-label" style="margin-bottom:.5rem">
                                Vista previa <span style="color:#27ae60">✓ Listo</span>
                            </p>
                            <img id="preview_img"
                                 style="width:80px;height:80px;border-radius:50%;object-fit:cover;
                                        border:3px solid var(--border)">
                            <button type="button" class="btn btn-ghost btn-sm"
                                    style="display:block;margin-top:.5rem"
                                    id="btn_cambiar">Cambiar foto</button>
                        </div>

                        <input type="hidden" name="foto_crop" id="foto_crop_input">
                    </div>

                    <div style="text-align:right">
                        <button class="btn btn-primary" type="submit">
                            Guardar cambios
                        </button>
                    </div>
                </form>
            </div>

            <!-- Cambiar contraseña -->
            <div class="card" style="margin-top:1.2rem">
                <div class="section-title-bar" style="margin-bottom:1.3rem">
                    Cambiar contraseña
                </div>

                <form method="POST">
                    <input type="hidden" name="accion" value="cambiar_password">

                    <div class="form-group">
                        <label class="form-label">Contraseña actual</label>
                        <input class="form-control" type="password"
                               name="password_actual" placeholder="••••••••" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Nueva contraseña</label>
                        <input class="form-control" type="password"
                               name="password_nueva"
                               placeholder="Mínimo 6 caracteres" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Confirmar nueva contraseña</label>
                        <input class="form-control" type="password"
                               name="password_confirmar"
                               placeholder="Repite la nueva contraseña" required>
                    </div>

                    <div style="text-align:right">
                        <button class="btn btn-primary" type="submit">
                            Cambiar contraseña
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

<footer class="site-footer" style="margin-top:2rem">
    <div class="container">
        <?= SITE_NAME ?> &copy; <?= date('Y') ?> — Mi Perfil
    </div>
</footer>

<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
<script>
let cropper = null;

const inputFoto   = document.getElementById('foto_perfil');
const cropWrap    = document.getElementById('crop_wrap');
const cropImg     = document.getElementById('crop_img');
const previewWrap = document.getElementById('preview_wrap');
const previewImg  = document.getElementById('preview_img');
const cropInput   = document.getElementById('foto_crop_input');

inputFoto.addEventListener('change', function() {
    const file = this.files[0];
    if (!file) return;
    if (file.size > 2 * 1024 * 1024) {
        alert('La foto no puede pesar más de 2MB.');
        this.value = '';
        return;
    }
    const reader = new FileReader();
    reader.onload = function(e) {
        cropImg.src = e.target.result;
        cropWrap.style.display    = 'block';
        previewWrap.style.display = 'none';
        if (cropper) { cropper.destroy(); cropper = null; }
        cropper = new Cropper(cropImg, {
            aspectRatio:  1,
            viewMode:     2,
            autoCropArea: 0.9,
            movable:      true,
            zoomable:     true,
            rotatable:    false,
        });
    };
    reader.readAsDataURL(file);
});

document.getElementById('btn_confirmar').addEventListener('click', function() {
    if (!cropper) return;
    const canvas = cropper.getCroppedCanvas({ width: 400, height: 400 });
    const base64 = canvas.toDataURL('image/jpeg', 0.88);
    cropInput.value           = base64;
    previewImg.src            = base64;
    previewWrap.style.display = 'block';
    cropWrap.style.display    = 'none';
    cropper.destroy(); cropper = null;
});

document.getElementById('btn_cancelar').addEventListener('click', function() {
    cropWrap.style.display = 'none';
    inputFoto.value        = '';
    cropInput.value        = '';
    if (cropper) { cropper.destroy(); cropper = null; }
});

document.getElementById('btn_cambiar').addEventListener('click', function() {
    previewWrap.style.display = 'none';
    cropInput.value           = '';
    inputFoto.value           = '';
    inputFoto.click();
});
</script>
</body>
</html>