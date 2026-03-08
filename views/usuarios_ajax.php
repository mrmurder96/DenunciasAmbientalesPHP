<?php
session_start();

// Verificar autorización
if (!isset($_SESSION['usuario'])) {
    http_response_code(403);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

require_once __DIR__ . '/../controllers/UsuariosController.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

if (!isset($_POST['action'])) {
    echo json_encode(['error' => 'Acción no especificada']);
    exit;
}

$controller = new UsuariosController();

try {
    switch ($_POST['action']) {
        case 'crear':
            $data = [
                'nombreUsuario' => trim($_POST['nombreUsuario'] ?? ''),
                'contrasena' => $_POST['contrasena'] ?? '',
                'nombres' => trim($_POST['nombres'] ?? ''),
                'apellidos' => trim($_POST['apellidos'] ?? ''),
                'correo' => trim($_POST['correo'] ?? ''),
                'idRol' => $_POST['idRol'] ?? null,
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
                'nombreUsuario' => trim($_POST['nombreUsuario'] ?? ''),
                'nombres' => trim($_POST['nombres'] ?? ''),
                'apellidos' => trim($_POST['apellidos'] ?? ''),
                'correo' => trim($_POST['correo'] ?? ''),
                'idRol' => $_POST['idRol'] ?? null,
                'estado' => $_POST['estado'] ?? null
            ];
            
            // Si se proporciona nueva contraseña
            if (!empty($_POST['contrasena'])) {
                $data['contrasena'] = $_POST['contrasena'];
            }
            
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
            
        case 'cambiar_contrasena':
            if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                echo json_encode(['error' => 'ID inválido']);
                exit;
            }
            
            if (empty($_POST['contrasenaActual']) || empty($_POST['contrasenaNueva'])) {
                echo json_encode(['error' => 'Contraseñas requeridas']);
                exit;
            }
            
            $resultado = $controller->cambiarContrasena(
                intval($_POST['id']), 
                $_POST['contrasenaActual'], 
                $_POST['contrasenaNueva']
            );
            echo json_encode($resultado);
            break;
            
        case 'obtener':
            if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                echo json_encode(['error' => 'ID inválido']);
                exit;
            }
            
            $usuario = $controller->show(intval($_POST['id']));
            if ($usuario) {
                // No enviar la contraseña
                unset($usuario['contrasena']);
                echo json_encode(['success' => true, 'usuario' => $usuario]);
            } else {
                echo json_encode(['error' => 'Usuario no encontrado']);
            }
            break;
            
        case 'listar':
            $usuarios = $controller->index();
            // Remover contraseñas de la lista
            foreach ($usuarios as &$usuario) {
                unset($usuario['contrasena']);
            }
            echo json_encode(['success' => true, 'usuarios' => $usuarios]);
            break;
            
        case 'validar_usuario':
            if (empty($_POST['nombreUsuario'])) {
                echo json_encode(['error' => 'Nombre de usuario requerido']);
                exit;
            }
            
            // Verificar si el usuario ya existe
            $existente = $controller->model->getByUsername($_POST['nombreUsuario']);
            echo json_encode(['disponible' => !$existente]);
            break;
            
        default:
            echo json_encode(['error' => 'Acción no válida']);
    }
    
} catch (Exception $e) {
    echo json_encode(['error' => 'Error interno: ' . $e->getMessage()]);
}
?>
