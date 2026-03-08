<?php
// Endpoint AJAX para crear, editar, eliminar denunciantes con autenticación
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../controllers/DenunciantesController.php';

// Verificar autenticación
if (!isset($_SESSION['usuario'])) {
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
    exit;
}

$controller = new DenunciantesController();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'crear':
            $data = [
                'nombreCompleto' => trim($_POST['nombreCompleto'] ?? ''),
                'cedula' => trim($_POST['cedula'] ?? ''),
                'correo' => trim($_POST['correo'] ?? ''),
                'numeroCelular' => trim($_POST['numeroCelular'] ?? ''),
                'direccion' => trim($_POST['direccion'] ?? '')
            ];
            $id = $controller->crear($data);
            if ($id) {
                echo json_encode(['success' => true, 'id' => $id, 'message' => 'Denunciante creado correctamente']);
            } else {
                echo json_encode(['success' => false, 'message' => $_SESSION['error_message'] ?? 'Error al crear denunciante']);
            }
            break;
        case 'editar':
            $id = intval($_POST['editar_id'] ?? 0);
            $data = [
                'nombreCompleto' => trim($_POST['editar_nombreCompleto'] ?? ''),
                'cedula' => trim($_POST['editar_cedula'] ?? ''),
                'correo' => trim($_POST['editar_correo'] ?? ''),
                'numeroCelular' => trim($_POST['editar_numeroCelular'] ?? ''),
                'direccion' => trim($_POST['editar_direccion'] ?? '')
            ];
            $result = $controller->actualizar($id, $data);
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Denunciante actualizado correctamente']);
            } else {
                echo json_encode(['success' => false, 'message' => $_SESSION['error_message'] ?? 'Error al actualizar denunciante']);
            }
            break;
        case 'eliminar':
            $id = intval($_POST['delete_id'] ?? 0);
            $result = $controller->eliminar($id);
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Denunciante eliminado correctamente']);
            } else {
                echo json_encode(['success' => false, 'message' => $_SESSION['error_message'] ?? 'Error al eliminar denunciante']);
            }
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Petición inválida']);
exit;
