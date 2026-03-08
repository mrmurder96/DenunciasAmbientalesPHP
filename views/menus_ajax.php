<?php
session_start();

// Verificar autorización
if (!isset($_SESSION['usuario'])) {
    http_response_code(403);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

require_once __DIR__ . '/../controllers/MenuController.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

if (!isset($_POST['action'])) {
    echo json_encode(['error' => 'Acción no especificada']);
    exit;
}

$controller = new MenuController();

try {
    switch ($_POST['action']) {
        case 'crear':
            $data = [
                'nombreMenu' => trim($_POST['nombreMenu'] ?? ''),
                'idMenuPadre' => $_POST['idMenuPadre'] !== '' ? intval($_POST['idMenuPadre']) : null,
                'ordenVisualizacion' => intval($_POST['ordenVisualizacion'] ?? 1),
                'estado' => $_POST['estado'] ?? 'A'
            ];
            
            if (empty($data['nombreMenu'])) {
                echo json_encode(['error' => 'El nombre del menú es requerido']);
                exit;
            }
            
            $resultado = $controller->crear($data);
            if ($resultado) {
                echo json_encode(['success' => true, 'id' => $resultado]);
            } else {
                echo json_encode(['error' => 'Error al crear el menú']);
            }
            break;
            
        case 'editar':
            if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                echo json_encode(['error' => 'ID inválido']);
                exit;
            }
            
            $data = [
                'nombreMenu' => trim($_POST['nombreMenu'] ?? ''),
                'idMenuPadre' => $_POST['idMenuPadre'] !== '' ? intval($_POST['idMenuPadre']) : null,
                'ordenVisualizacion' => intval($_POST['ordenVisualizacion'] ?? 1),
                'estado' => $_POST['estado'] ?? null
            ];
            
            // Remover campos vacíos
            $data = array_filter($data, function($value) {
                return $value !== null && $value !== '';
            });
            
            if (empty($data['nombreMenu'])) {
                echo json_encode(['error' => 'El nombre del menú es requerido']);
                exit;
            }
            
            $resultado = $controller->editar(intval($_POST['id']), $data);
            if ($resultado) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['error' => 'Error al actualizar el menú']);
            }
            break;
            
        case 'eliminar':
            if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                echo json_encode(['error' => 'ID inválido']);
                exit;
            }
            
            $resultado = $controller->eliminar(intval($_POST['id']));
            if ($resultado) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['error' => 'Error al eliminar el menú']);
            }
            break;
            
        case 'obtener':
            if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                echo json_encode(['error' => 'ID inválido']);
                exit;
            }
            
            $menu = $controller->show(intval($_POST['id']));
            if ($menu) {
                echo json_encode(['success' => true, 'menu' => $menu]);
            } else {
                echo json_encode(['error' => 'Menú no encontrado']);
            }
            break;
            
        case 'listar':
            $menus = $controller->index();
            echo json_encode(['success' => true, 'menus' => $menus]);
            break;
            
        case 'listar_padres':
            $menusPadre = $controller->obtenerMenusPadre();
            echo json_encode(['success' => true, 'menus' => $menusPadre]);
            break;
            
        case 'obtener_estructura':
            $estructura = $controller->obtenerEstructuraMenu();
            echo json_encode(['success' => true, 'estructura' => $estructura]);
            break;
            
        default:
            echo json_encode(['error' => 'Acción no válida']);
    }
    
} catch (Exception $e) {
    echo json_encode(['error' => 'Error interno: ' . $e->getMessage()]);
}
?>
