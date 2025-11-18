<?php
const DB_HOST = 'localhost';
const DB_NAME = 'crud';
const DB_USER = 'postgres'; 
const DB_PASS = 'mi_contraseña';
const DB_PORT = 5432;

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

try {
    $dsn = "pgsql:host=".DB_HOST.";port=".DB_PORT.";dbname=".DB_NAME;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

$pdo->exec("
    CREATE TABLE IF NOT EXISTS contactos (
        clave      VARCHAR(20) PRIMARY KEY,
        nombre     TEXT NOT NULL,
        telefono   TEXT NOT NULL,
        direccion  TEXT NOT NULL
    );
");

$action = $_GET['action'] ?? 'home';
$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'guardar') {
        $clave = trim($_POST['clave'] ?? '');
        $nombre = trim($_POST['nombre'] ?? '');
        $telefono = trim($_POST['telefono'] ?? '');
        $direccion = trim($_POST['direccion'] ?? '');
        if ($clave === '' || $nombre === '' || $telefono === '' || $direccion === '') {
            $mensaje = 'Todos los campos son obligatorios.';
        } else {
            $existe = $pdo->prepare("SELECT 1 FROM contactos WHERE clave = :c");
            $existe->execute([':c' => $clave]);
            if ($existe->fetch()) {
                $mensaje = 'La clave ya existe.';
            } else {
                $ins = $pdo->prepare("INSERT INTO contactos (clave, nombre, telefono, direccion)
                                      VALUES (:c,:n,:t,:d)");
                $ins->execute([':c'=>$clave,':n'=>$nombre,':t'=>$telefono,':d'=>$direccion]);
                $mensaje = 'Registro guardado.';
            }
        }
    }

    if ($action === 'modificar') {
        $clave = trim($_POST['clave'] ?? '');
        $nombre = trim($_POST['nombre'] ?? '');
        $telefono = trim($_POST['telefono'] ?? '');
        $direccion = trim($_POST['direccion'] ?? '');
        if ($clave === '' || $nombre === '' || $telefono === '' || $direccion === '') {
            $mensaje = 'Todos los campos son obligatorios.';
        } else {
            $upd = $pdo->prepare("UPDATE contactos SET nombre=:n, telefono=:t, direccion=:d WHERE clave=:c");
            $upd->execute([':n'=>$nombre,':t'=>$telefono,':d'=>$direccion,':c'=>$clave]);
            $mensaje = $upd->rowCount() ? 'Registro actualizado.' : 'La clave no existe.';
        }
    }

    if ($action === 'eliminar') {
        $clave = trim($_POST['clave'] ?? '');
        if ($clave === '') {
            $mensaje = 'Ingresa una clave.';
        } else {
            $del = $pdo->prepare("DELETE FROM contactos WHERE clave=:c");
            $del->execute([':c'=>$clave]);
            $mensaje = $del->rowCount() ? 'Registro eliminado.' : 'La clave no existe.';
        }
    }
}

function head($title='CRUD') {
    echo <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8" />
<title>{$title}</title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<style>
body{font-family:system-ui,Arial,sans-serif;margin:24px}
h1{margin:0 0 12px} .nav{display:flex;gap:8px;margin:12px 0}
button, input[type=submit]{padding:8px 12px;cursor:pointer}
table{border-collapse:collapse;width:100%;max-width:900px}
th,td{border:1px solid #e1e1e1;padding:8px;text-align:left}
th{background:#f5f5f7}
.notice{background:#f0fff4;border:1px solid #b7f0c0;padding:8px;display:inline-block;margin:8px 0}
.err{background:#fff5f5;border:1px solid #f5b7b7;padding:8px;display:inline-block;margin:8px 0}
form .row{margin:8px 0}
a.btn{display:inline-block;padding:8px 12px;border:1px solid #ddd;text-decoration:none}
</style>
</head>
<body>
HTML;
}
function nav() {
    $url = htmlspecialchars($_SERVER['PHP_SELF']);
    echo <<<HTML
<div class="nav">
  <form action="{$url}" method="get"><input type="hidden" name="action" value="guardar"><button type="submit">Guardar</button></form>
  <form action="{$url}" method="get"><input type="hidden" name="action" value="consultar"><button type="submit">Consultar</button></form>
  <form action="{$url}" method="get"><input type="hidden" name="action" value="modificar"><button type="submit">Modificar</button></form>
  <form action="{$url}" method="get"><input type="hidden" name="action" value="eliminar"><button type="submit">Eliminar</button></form>
  <a class="btn" href="{$url}">Principal</a>
</div>
HTML;
}
function foot() { echo "</body></html>"; }

head('CRUD PHP + PostgreSQL (Monolítico)');

if ($action === 'home') {
    $total = (int)$GLOBALS['pdo']->query("SELECT COUNT(*) FROM contactos")->fetchColumn();
    echo "<h1>Menú principal (registros: {$total})</h1>";
    nav();
    echo "<p>Usa los botones para realizar cada operación.</p>";
    foot(); exit;
}

if ($action === 'guardar') {
    echo "<h1>Guardar (crear) registro</h1>";
    nav();
    if ($mensaje) echo '<div class="'.(str_contains($mensaje,'obligatorios')||str_contains($mensaje,'existe')?'err':'notice').'">'.htmlspecialchars($mensaje).'</div>';
    $self = htmlspecialchars($_SERVER['PHP_SELF']).'?action=guardar';
    echo <<<HTML
<form method="post" action="{$self}" autocomplete="off">
  <div class="row"><label>Clave: <input type="text" name="clave" required></label></div>
  <div class="row"><label>Nombre: <input type="text" name="nombre" required></label></div>
  <div class="row"><label>Teléfono: <input type="text" name="telefono" required></label></div>
  <div class="row"><label>Dirección: <input type="text" name="direccion" required></label></div>
  <input type="submit" value="Guardar">
</form>
HTML;
    foot(); exit;
}

if ($action === 'consultar') {
    echo "<h1>Consultar registros</h1>";
    nav();
    $buscada = trim($_GET['clave'] ?? '');
    $self = htmlspecialchars($_SERVER['PHP_SELF']);
    echo <<<HTML
<form method="get" action="{$self}" style="margin-bottom:10px;">
  <input type="hidden" name="action" value="consultar">
  <label>Buscar por clave: <input type="text" name="clave" value="{$buscada}"></label>
  <button type="submit">Buscar</button>
  <a class="btn" href="{$self}?action=consultar">Ver todos</a>
</form>
HTML;

    if ($buscada !== '') {
        $stmt = $pdo->prepare("SELECT * FROM contactos WHERE clave=:c ORDER BY clave");
        $stmt->execute([':c'=>$buscada]);
        $filas = $stmt->fetchAll();
    } else {
        $filas = $pdo->query("SELECT * FROM contactos ORDER BY clave")->fetchAll();
    }

    if (!$filas) {
        echo "<p>No hay registros para mostrar.</p>";
    } else {
        echo "<table><tr><th>Clave</th><th>Nombre</th><th>Teléfono</th><th>Dirección</th></tr>";
        foreach ($filas as $r) {
            echo "<tr>";
            echo "<td>".htmlspecialchars($r['clave'])."</td>";
            echo "<td>".htmlspecialchars($r['nombre'])."</td>";
            echo "<td>".htmlspecialchars($r['telefono'])."</td>";
            echo "<td>".htmlspecialchars($r['direccion'])."</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    foot(); exit;
}

if ($action === 'modificar') {
    echo "<h1>Modificar registro</h1>";
    nav();

    $claveGET = trim($_GET['clave'] ?? '');

    if ($mensaje) echo '<div class="'.(str_contains($mensaje,'obligatorios')||str_contains($mensaje,'existe')||str_contains($mensaje,'no existe')?'err':'notice').'">'.htmlspecialchars($mensaje).'</div>';

    if ($claveGET === '' && ($_POST['clave'] ?? '') === '' || ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nombre']) === false)) {
        $self = htmlspecialchars($_SERVER['PHP_SELF']);
        echo <<<HTML
<form method="get" action="{$self}">
  <input type="hidden" name="action" value="modificar">
  <div class="row"><label>Clave a modificar: <input type="text" name="clave" required></label></div>
  <button type="submit">Buscar</button>
</form>
HTML;
        foot(); exit;
    }

    $clave = $claveGET !== '' ? $claveGET : trim($_POST['clave']);
    $stmt = $pdo->prepare("SELECT * FROM contactos WHERE clave=:c");
    $stmt->execute([':c'=>$clave]);
    $row = $stmt->fetch();

    if (!$row) {
        echo '<div class="err">No se encontró la clave.</div>';
        foot(); exit;
    }

    $self = htmlspecialchars($_SERVER['PHP_SELF']).'?action=modificar';
    echo <<<HTML
<form method="post" action="{$self}" autocomplete="off">
  <div class="row"><label>Clave (no editable): <input type="text" name="clave" value="{$row['clave']}" readonly></label></div>
  <div class="row"><label>Nombre: <input type="text" name="nombre" value="{$row['nombre']}" required></label></div>
  <div class="row"><label>Teléfono: <input type="text" name="telefono" value="{$row['telefono']}" required></label></div>
  <div class="row"><label>Dirección: <input type="text" name="direccion" value="{$row['direccion']}" required></label></div>
  <input type="submit" value="Guardar cambios">
</form>
HTML;
    foot(); exit;
}

if ($action === 'eliminar') {
    echo "<h1>Eliminar registro</h1>";
    nav();
    if ($mensaje) echo '<div class="'.(str_contains($mensaje,'Ingresa')||str_contains($mensaje,'no existe')?'err':'notice').'">'.htmlspecialchars($mensaje).'</div>';
    $self = htmlspecialchars($_SERVER['PHP_SELF']).'?action=eliminar';
    echo <<<HTML
<form method="post" action="{$self}" autocomplete="off">
  <div class="row"><label>Clave a eliminar: <input type="text" name="clave" required></label></div>
  <input type="submit" value="Eliminar">
</form>
HTML;
    foot(); exit;
}

echo "<h1>Página no encontrada</h1>";
nav();
foot();
