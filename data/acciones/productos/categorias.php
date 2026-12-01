<?php
require_once __DIR__ . '/../../config/inicio.php';
requiere_permiso('productos.gestionar');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirigir('modulos/productos/listar.php'); }
verificar_csrf();

$accion = $_POST['accion'] ?? '';
$id_cat = (int)($_POST['id_categoria'] ?? 0);
$nombre = trim($_POST['nombre'] ?? '');

if ($accion === 'crear') {
    if ($nombre === '') { flash('peligro', 'Escribe el nombre de la sección.'); redirigir('modulos/productos/listar.php'); }
    $st = $conn->prepare("INSERT INTO categorias (nombre) VALUES (?)");
    $st->bind_param("s", $nombre);
    $st->execute();
    bitacora('Crear sección', "Sección: $nombre");
    flash('exito', "Sección «$nombre» creada.");
} elseif ($accion === 'editar' && $id_cat > 0 && $nombre !== '') {
    $st = $conn->prepare("UPDATE categorias SET nombre = ? WHERE id_categoria = ?");
    $st->bind_param("si", $nombre, $id_cat);
    $st->execute();
    bitacora('Editar sección', "Sección #$id_cat: $nombre");
    flash('exito', 'Nombre de sección actualizado.');
} elseif ($accion === 'eliminar' && $id_cat > 0) {
    // Desvincula productos de esa sección (quedan en "Sin sección") antes de borrar
    $up = $conn->prepare("UPDATE productos SET id_categoria = NULL WHERE id_categoria = ?");
    $up->bind_param("i", $id_cat);
    $up->execute();

    $del = $conn->prepare("DELETE FROM categorias WHERE id_categoria = ?");
    $del->bind_param("i", $id_cat);
    $del->execute();
    bitacora('Eliminar sección', "Sección #$id_cat eliminada");
    flash('exito', 'Sección eliminada (los productos pasaron a Sin sección).');
}

redirigir('modulos/productos/listar.php');