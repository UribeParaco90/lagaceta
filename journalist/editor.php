<?php
require_once __DIR__ . '/../config.php';
requerir_periodista();

$base    = base_url();
$usuario = usuario_actual();
$pdo     = db();

$error  = '';
$art_id = intval($_GET['id'] ?? 0);
$art    = null;

// Cargar artículo existente (solo el propio)
if ($art_id) {
    $stmt = $pdo->prepare("SELECT * FROM articulos WHERE id = ? AND autor_id = ?");
    $stmt->execute([$art_id, $usuario['id']]);
    $art = $stmt->fetch();
    if (!$art) {
        header('Location: index.php');
        exit;
    }
}

// Guardar o publicar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo    = trim($_POST['titulo']    ?? '');
    $contenido = trim($_POST['contenido'] ?? '');
    $categoria = $_POST['categoria']      ?? CATEGORIAS[0];
    $estado    = in_array($_POST['estado'] ?? '', ['borrador','publicado'])
                 ? $_POST['estado'] : 'borrador';

    if (!$titulo || !$contenido) {
        $error = 'El título y el contenido son obligatorios.';
    } elseif (!in_array($categoria, CATEGORIAS)) {
        $error = 'Categoría inválida.';
    } else {
        // Procesar foto del artículo
        $foto = $art['foto'] ?? null;
        if (!empty($_FILES['foto']['name'])) {
            $ext        = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            $permitidos = ['jpg','jpeg','png','webp'];
            if (!in_array($ext, $permitidos)) {
                $error = 'La foto debe ser JPG, PNG o WEBP.';
            } elseif ($_FILES['foto']['size'] > 4 * 1024 * 1024) {
                $error = 'La foto no puede pesar más de 4MB.';
            } else {
                // Eliminar foto anterior si existe
                if ($foto) {
                    $ruta_anterior = __DIR__ . '/../uploads/articulos/' . $foto;
                    if (file_exists($ruta_anterior)) unlink($ruta_anterior);
                }
                $nombre_archivo = 'articulo_' . time() . '_' . uniqid() . '.' . $ext;
                $ruta           = __DIR__ . '/../uploads/articulos/' . $nombre_archivo;
                move_uploaded_file($_FILES['foto']['tmp_name'], $ruta);
                $foto = $nombre_archivo;
            }
        }

        if (!$error) {
            if ($art_id && $art) {
                // Actualizar artículo existente
                $pdo->prepare(
                    "UPDATE articulos
                     SET titulo = ?, contenido = ?, categoria = ?, estado = ?, foto = ?,
                         publicado_en = IF(? = 'publicado' AND publicado_en IS NULL, NOW(), publicado_en)
                     WHERE id = ? AND autor_id = ?"
                )->execute([$titulo, $contenido, $categoria, $estado, $foto, $estado, $art_id, $usuario['id']]);
            } else {
                // Insertar nuevo artículo
                $pdo->prepare(
                    "INSERT INTO articulos (titulo, contenido, categoria, estado, foto, autor_id, publicado_en)
                     VALUES (?, ?, ?, ?, ?, ?, IF(? = 'publicado', NOW(), NULL))"
                )->execute([$titulo, $contenido, $categoria, $estado, $foto, $usuario['id'], $estado]);
            }

            $redirect = $estado === 'publicado' ? 'index.php?publicado=1' : 'index.php?guardado=1';
            header('Location: ' . $redirect);
            exit;
        }
    }
}

// Valores del formulario
$f_titulo    = $_POST['titulo']    ?? ($art['titulo']    ?? '');
$f_contenido = $_POST['contenido'] ?? ($art['contenido'] ?? '');
$f_categoria = $_POST['categoria'] ?? ($art['categoria'] ?? CATEGORIAS[0]);
$es_edicion  = ($art !== null);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $es_edicion ? 'Editar artículo' : 'Nuevo artículo' ?> — <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= $base ?>/assets/style.css">
</head>
<body style="background:#f0ebe0">

<div class="dash-header">
    <div>
        <div class="dash-subtitle">Sala de redacción — <?= e($usuario['nombre']) ?></div>
        <div class="dash-title"><?= $es_edicion ? 'Editar artículo' : 'Nuevo artículo' ?></div>
    </div>
    <div style="display:flex;gap:.5rem">
        <a href="index.php" class="btn btn-sm"
           style="border-color:#5a4030;color:#c8a97a;background:transparent">← Mis artículos</a>
    </div>
</div>

<div class="container" style="padding-top:1.8rem;padding-bottom:3rem">
<div class="editor-wrap">

    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($es_edicion && $art['estado'] === 'publicado'): ?>
        <div class="alert alert-info">
            Este artículo ya está publicado. &nbsp;
            <a href="<?= $base ?>/articulo.php?id=<?= $art['id'] ?>" target="_blank">
                Ver en el periódico →
            </a>
        </div>
    <?php endif; ?>

    <form method="POST" id="editor-form" enctype="multipart/form-data">

        <div class="card">

            <!-- Título -->
            <div class="form-group">
                <label class="form-label" for="titulo">Titular *</label>
                <input class="form-control title-input" type="text" id="titulo" name="titulo"
                       value="<?= e($f_titulo) ?>"
                       placeholder="El titular que captará la atención del lector…"
                       required>
            </div>

            <!-- Categoría -->
            <div class="form-group">
                <label class="form-label" for="categoria">Sección / Categoría</label>
                <select class="form-control" id="categoria" name="categoria">
                    <?php foreach (CATEGORIAS as $c): ?>
                        <option value="<?= e($c) ?>" <?= $f_categoria === $c ? 'selected' : '' ?>>
                            <?= e($c) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Foto del artículo</label>
                <div class="file-input-wrap">
                    <label for="foto_articulo">
                        <span>Seleccionar foto</span> o arrastra aquí
                    </label>
                    <input type="file" id="foto_articulo" name="foto"
                           accept="image/jpg,image/jpeg,image/png,image/webp"
                           onchange="previewFoto(this, 'preview_articulo')">
                    <?php if (!empty($art['foto'])): ?>
                        <img id="preview_articulo" class="file-preview visible"
                             src="<?= $base ?>/uploads/articulos/<?= e($art['foto']) ?>"
                             alt="Foto actual">
                    <?php else: ?>
                        <img id="preview_articulo" class="file-preview" src="" alt="Vista previa">
                    <?php endif; ?>
                </div>
                <p class="form-hint">JPG, PNG o WEBP. Máximo 4MB. Se mostrará recortada en proporción 16:9.</p>
            </div>

            <hr class="rule">

            <!-- Contenido -->
            <div class="form-group">
                <label class="form-label" for="contenido">Cuerpo del artículo *</label>
                <textarea class="form-control" id="contenido" name="contenido"
                          placeholder="Desarrolla tu nota aquí. Separa los párrafos con una línea en blanco…"
                          required><?= e($f_contenido) ?></textarea>
                <p class="word-count" id="word-count">0 palabras</p>
                <p class="form-hint">
                    Tip: La primera letra del primer párrafo tendrá formato capitular en la versión publicada.
                </p>
            </div>

        </div>

        <!-- Botones de acción -->
        <div class="editor-actions" style="margin-top:1rem">
            <a href="index.php" class="btn btn-ghost">Cancelar</a>
            <button type="submit" name="estado" value="borrador" class="btn btn-secondary">
                Guardar como borrador
            </button>
            <button type="submit" name="estado" value="publicado" class="btn btn-primary"
                    onclick="return confirm('¿Publicar este artículo en el periódico?')">
                Publicar ahora
            </button>
        </div>

    </form>

</div>
</div>

<footer class="site-footer" style="margin-top:2rem">
    <div class="container">
        <?= SITE_NAME ?> &copy; <?= date('Y') ?> — Sala de redacción
    </div>
</footer>

<script>
// Contador de palabras en tiempo real
const textarea = document.getElementById('contenido');
const counter  = document.getElementById('word-count');

function contarPalabras() {
    const texto    = textarea.value.trim();
    const palabras = texto === '' ? 0 : texto.split(/\s+/).length;
    counter.textContent = palabras + (palabras === 1 ? ' palabra' : ' palabras');
}

textarea.addEventListener('input', contarPalabras);
contarPalabras();

// Aviso antes de salir sin guardar
let modificado = false;
document.querySelectorAll('#editor-form input, #editor-form textarea, #editor-form select')
    .forEach(el => el.addEventListener('input', () => modificado = true));
document.querySelectorAll('#editor-form button[type="submit"]')
    .forEach(btn => btn.addEventListener('click', () => modificado = false));
window.addEventListener('beforeunload', e => {
    if (modificado) { e.preventDefault(); e.returnValue = ''; }
});
</script>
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