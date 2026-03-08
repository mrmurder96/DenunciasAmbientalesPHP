<?php
session_start();

// Verificar autorización
if (!isset($_SESSION['usuario'])) {
    http_response_code(403);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

require_once __DIR__ . '/../controllers/SubcategoriasDenunciasController.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

if (!isset($_POST['action'])) {
    echo json_encode(['error' => 'Acción no especificada']);
    exit;
}

$controller = new SubcategoriasDenunciasController();

try {
    switch ($_POST['action']) {
        case 'crear':
            $data = [
                'nombreSubcategoria' => trim($_POST['nombreSubcategoria'] ?? ''),
                'idCategoria' => $_POST['idCategoria'] ?? null,
                'estado' => $_POST['estado'] ?? 'A'
            ];
            
            $resultado = $controller->store($data);
            echo json_encode($resultado);
            break;
            
        case 'editar':
            if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                echo json_encode(['error' => 'ID inválido']);
                exit;
            }
            
            $data = [
                'nombreSubcategoria' => trim($_POST['nombreSubcategoria'] ?? ''),
                'idCategoria' => $_POST['idCategoria'] ?? null,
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
            
            $subcategoria = $controller->show(intval($_POST['id']));
            if ($subcategoria) {
                echo json_encode(['success' => true, 'subcategoria' => $subcategoria]);
            } else {
                echo json_encode(['error' => 'Subcategoría no encontrada']);
            }
            break;
            
        case 'listar':
            $subcategorias = $controller->index();
            echo json_encode(['success' => true, 'subcategorias' => $subcategorias]);
            break;
            
        case 'listar_por_categoria':
            if (!isset($_POST['idCategoria']) || !is_numeric($_POST['idCategoria'])) {
                echo json_encode(['error' => 'ID de categoría inválido']);
                exit;
            }
            
            $subcategorias = $controller->obtenerPorCategoria(intval($_POST['idCategoria']));
            echo json_encode(['success' => true, 'subcategorias' => $subcategorias]);
            break;
            
        default:
            echo json_encode(['error' => 'Acción no válida']);
    }
    
} catch (Exception $e) {
    echo json_encode(['error' => 'Error interno: ' . $e->getMessage()]);
}
?>
