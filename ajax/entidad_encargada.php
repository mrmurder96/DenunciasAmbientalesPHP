<?php
// Integrador/ajax/entidad_encargada.php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: text/plain; charset=utf-8');
require_once __DIR__ . '/../models/CategoriasDenuncias.php';
require_once __DIR__ . '/../models/Usuarios.php';
$catId = isset($_GET['catId']) ? intval($_GET['catId']) : null;
if (!$catId) {
    echo '';
    exit;
}

$modelCat = new CategoriasDenuncias();
$categoria = $modelCat->getById($catId);
if ($categoria && isset($categoria['idEntidadEncargada'])) {
    $idUsuario = $categoria['idEntidadEncargada'];
    $modelUser = new Usuarios();
    $usuario = $modelUser->getById($idUsuario);
    if ($usuario && isset($usuario['institucion'])) {
        echo $idUsuario . '|' . $usuario['institucion'];
        exit;
    }
    echo $idUsuario;
    exit;
}
echo '';
exit;
