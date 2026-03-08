<?php
// Integrador/ajax/subcategorias.php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/../models/SubcategoriasDenuncias.php';
$catId = isset($_GET['catId']) ? intval($_GET['catId']) : null;
if (!$catId) {
    echo '<option value="">catId no proporcionado</option>';
    exit;
}
$model = new SubcategoriasDenuncias();
$subs = $model->listarPorCategoria($catId);
if (!empty($subs) && !isset($subs['error'])) {
    foreach ($subs as $sub) {
        echo '<option value="' . htmlspecialchars($sub['idSubcategoria']) . '">' . htmlspecialchars($sub['nombreSubcategoria']) . '</option>';
    }
} else {
    echo '<option value="">Sin resultados</option>';
}
exit;
