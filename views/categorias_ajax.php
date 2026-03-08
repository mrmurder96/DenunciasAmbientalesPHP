<?php
session_start();

// Verificar autorización
if (!isset($_SESSION['usuario'])) {
    http_response_code(403);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

require_once __DIR__ . '/../controllers/CategoriasDenunciasController.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

if (!isset($_POST['action'])) {
    echo json_encode(['error' => 'Acción no especificada']);
    exit;
}

$controller = new CategoriasDenunciasController();

try {
    switch ($_POST['action']) {
        case 'crear':
            $data = [
                'nombreCategoria' => trim($_POST['nombreCategoria'] ?? ''),
                'idEntidadEncargada' => $_POST['idEntidadEncargada'] ?? null,
                'estado' => $_POST['estado'] ?? 'A'
            ];
            
            $resultado = $controller->crear($data);
            echo json_encode($resultado);
            break;
            
        case 'editar':
            if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                echo json_encode(['error' => 'ID inválido']);
                exit;
            }
            
            $data = [
                'nombreCategoria' => trim($_POST['nombreCategoria'] ?? ''),
                'idEntidadEncargada' => $_POST['idEntidadEncargada'] ?? null,
                'estado' => $_POST['estado'] ?? null
            ];
            
            // Remover campos vacíos
            $data = array_filter($data, function($value) {
                return $value !== null && $value !== '';
            });
            
            $resultado = $controller->editar(intval($_POST['id']), $data);
            echo json_encode($resultado);
            break;
            
        case 'eliminar':
            if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                echo json_encode(['error' => 'ID inválido']);
                exit;
            }
            
            $resultado = $controller->eliminar(intval($_POST['id']));
            echo json_encode($resultado);
            break;
            
        case 'activar':
            if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                echo json_encode(['error' => 'ID inválido']);
                exit;
            }
            
            $resultado = $controller->activar(intval($_POST['id']));
            echo json_encode($resultado);
            break;
            
        case 'desactivar':
            if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                echo json_encode(['error' => 'ID inválido']);
                exit;
            }
            
            $resultado = $controller->desactivar(intval($_POST['id']));
            echo json_encode($resultado);
            break;
            
        case 'obtener':
            if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                echo json_encode(['error' => 'ID inválido']);
                exit;
            }
            
            $categoria = $controller->show(intval($_POST['id']));
            if ($categoria) {
                echo json_encode(['success' => true, 'categoria' => $categoria]);
            } else {
                echo json_encode(['error' => 'Categoría no encontrada']);
            }
            break;
            
        case 'listar':
            $categorias = $controller->index();
            echo json_encode(['success' => true, 'categorias' => $categorias]);
            break;
            
        default:
            echo json_encode(['error' => 'Acción no válida']);
    }
    
} catch (Exception $e) {
    echo json_encode(['error' => 'Error interno: ' . $e->getMessage()]);
}
?>
