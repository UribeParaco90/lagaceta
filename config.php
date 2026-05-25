<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'lagaceta');
define('DB_USER', 'root');   // Usuario por defecto de XAMPP
define('DB_PASS', '');       // XAMPP no tiene contraseña por defecto

define('SITE_NAME',   'La Gaceta');
define('SITE_SLOGAN', 'El diario de confianza');

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die('<div style="font-family:monospace;color:red;padding:2rem">
                 <strong>Error de conexión:</strong><br>'
                 . htmlspecialchars($e->getMessage()) .
                 '</div>');
        }
    }
    return $pdo;
}

session_start();

function usuario_actual(): ?array {
    return $_SESSION['usuario'] ?? null;
}

function es_admin(): bool {
    return ($_SESSION['usuario']['rol'] ?? '') === 'admin';
}

function es_periodista(): bool {
    return ($_SESSION['usuario']['rol'] ?? '') === 'periodista';
}

function requerir_admin(): void {
    if (!es_admin()) {
        header('Location: ' . base_url() . '/login.php');
        exit;
    }
}

function requerir_periodista(): void {
    if (!es_periodista() && !es_admin()) {
        header('Location: ' . base_url() . '/login.php');
        exit;
    }
}

function base_url(): string {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script   = $_SERVER['SCRIPT_NAME'] ?? '';
    
    // Extrae solo la parte del directorio (sin el archivo)
    $script_dir = dirname($script);
    $path_parts = array_filter(explode('/', $script_dir));
    
    $base_dir = '';
    foreach ($path_parts as $part) {
        if (!in_array($part, ['admin', 'journalist'], true)) {
            $base_dir .= '/' . $part;
        }
    }
    
    return $protocol . '://' . $host . $base_dir;
}

function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function fecha(string $dt): string {
    $meses = ['enero','febrero','marzo','abril','mayo','junio',
              'julio','agosto','septiembre','octubre','noviembre','diciembre'];
    $ts = strtotime($dt);
    return intval(date('j', $ts)) . ' de ' . $meses[intval(date('n', $ts)) - 1] . ' de ' . date('Y', $ts);
}

function extracto(string $texto, int $chars = 180): string {
    $texto = strip_tags($texto);
    return mb_strlen($texto) > $chars ? mb_substr($texto, 0, $chars) . '…' : $texto;
}

const CATEGORIAS = ['Nacional','Internacional','Economía','Deportes','Cultura','Tecnología','Opinión'];