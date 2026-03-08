<?php
session_start();
require_once __DIR__ . '/../controllers/ExportPDFController.php';

// Verificar autenticación
if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit;
}

$usuario = $_SESSION['usuario'];

if (!isset($_GET['type'])) {
    die('Tipo de exportación no especificado');
}

$type = $_GET['type'];
$exportController = new ExportPDFController($usuario);

try {
    switch ($type) {
        case 'denuncias':
            $filtros = [];
            
            // Aplicar filtros desde GET
            if (isset($_GET['categoria']) && !empty($_GET['categoria'])) {
                $filtros['categoriasdenuncias.idCategoria'] = $_GET['categoria'];
            }
            if (isset($_GET['estado']) && !empty($_GET['estado'])) {
                $filtros['denuncias.estadoDenuncia'] = $_GET['estado'];
            }
            if (isset($_GET['fecha_desde']) && !empty($_GET['fecha_desde'])) {
                $filtros['denuncias.fechaPresentacion[>=]'] = $_GET['fecha_desde'];
            }
            if (isset($_GET['fecha_hasta']) && !empty($_GET['fecha_hasta'])) {
                $filtros['denuncias.fechaPresentacion[<=]'] = $_GET['fecha_hasta'];
            }
            
            $exportController->exportarDenunciasPDF($filtros);
            break;
            
        case 'usuarios':
            // Solo administradores
            if ($usuario['idRol'] != 1) {
                throw new Exception('No tiene permisos para exportar usuarios');
            }
            $exportController->exportarUsuariosPDF();
            break;
            
        case 'seguimientos':
            $idDenuncia = isset($_GET['id_denuncia']) ? $_GET['id_denuncia'] : null;
            $exportController->exportarSeguimientosPDF($idDenuncia);
            break;
            
        case 'categorias':
            // Solo administradores
            if ($usuario['idRol'] != 1) {
                throw new Exception('No tiene permisos para exportar categorías');
            }
            $exportController->exportarCategoriasPDF();
            break;
            
        default:
            throw new Exception('Tipo de exportación no válido');
    }
    
} catch (Exception $e) {
    echo '<script>
        alert("Error al generar PDF: ' . addslashes($e->getMessage()) . '");
        window.history.back();
    </script>';
}
?>
