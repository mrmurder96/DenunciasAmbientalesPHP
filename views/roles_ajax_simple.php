<?php
session_start();

// Log básico de debug
error_log("ROLES_AJAX_SIMPLE: Iniciando - " . date('Y-m-d H:i:s'));
error_log("ROLES_AJAX_SIMPLE: REQUEST_METHOD: " . $_SERVER['REQUEST_METHOD']);
error_log("ROLES_AJAX_SIMPLE: POST data: " . print_r($_POST, true));
error_log("ROLES_AJAX_SIMPLE: SESSION usuario: " . (isset($_SESSION['usuario']) ? 'SI' : 'NO'));

// Verificar autorización básica
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['idRol'] != 1) {
    error_log("ROLES_AJAX_SIMPLE: No autorizado");
    http_response_code(403);
    echo json_encode(['error' => 'No autorizado - Solo administradores']);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['action'])) {
    error_log("ROLES_AJAX_SIMPLE: Método o acción no válida - Method: " . $_SERVER['REQUEST_METHOD'] . ", Action: " . ($_POST['action'] ?? 'NO DEFINIDA'));
    echo json_encode(['error' => 'Método o acción no válida']);
    exit;
}

$action = $_POST['action'];
error_log("ROLES_AJAX_SIMPLE: Acción recibida: '$action'");

try {
    error_log("ROLES_AJAX_SIMPLE: Entrando al switch con acción: '$action'");
    
    switch ($action) {
        case 'obtener_permisos':
            error_log("ROLES_AJAX_SIMPLE: Procesando obtener_permisos");
            
            if (!isset($_POST['idRol']) || !is_numeric($_POST['idRol'])) {
                error_log("ROLES_AJAX_SIMPLE: ID de rol inválido");
                echo json_encode(['error' => 'ID de rol inválido']);
                exit;
            }
            
            $idRol = intval($_POST['idRol']);
            error_log("ROLES_AJAX_SIMPLE: ID de rol válido: $idRol");
            
            // Cargar controladores solo cuando los necesitemos
            error_log("ROLES_AJAX_SIMPLE: Cargando controladores...");
            
            // Cargar con verificación de existencia de clases
            if (!class_exists('RolesController')) {
                require_once __DIR__ . '/../controllers/RolesController.php';
                error_log("ROLES_AJAX_SIMPLE: RolesController cargado");
            }
            if (!class_exists('MenuController')) {
                require_once __DIR__ . '/../controllers/MenuController.php';
                error_log("ROLES_AJAX_SIMPLE: MenuController cargado");
            }
            if (!class_exists('PermisosRolMenuController')) {
                require_once __DIR__ . '/../controllers/PermisosRolMenuController.php';
                error_log("ROLES_AJAX_SIMPLE: PermisosRolMenuController cargado");
            }
            
            error_log("ROLES_AJAX_SIMPLE: Controladores cargados OK");
            
            $rolesController = new RolesController();
            $menuController = new MenuController();
            $permisosController = new PermisosRolMenuController();
            error_log("ROLES_AJAX_SIMPLE: Controladores instanciados OK");
            
            // Obtener información del rol
            $rol = $rolesController->show($idRol);
            if (!$rol) {
                error_log("ROLES_AJAX_SIMPLE: Rol no encontrado");
                echo json_encode(['error' => 'Rol no encontrado']);
                exit;
            }
            error_log("ROLES_AJAX_SIMPLE: Rol encontrado: " . print_r($rol, true));
            
            // Obtener todos los menús
            $menus = $menuController->index();
            error_log("ROLES_AJAX_SIMPLE: Menús obtenidos: " . count($menus) . " elementos");
            
            // Obtener permisos actuales del rol
            $permisos = $permisosController->getByRol($idRol);
            error_log("ROLES_AJAX_SIMPLE: Permisos obtenidos: " . count($permisos) . " elementos");
            
            $response = [
                'success' => true,
                'rol' => $rol,
                'menus' => $menus,
                'permisos' => $permisos
            ];
            
            error_log("ROLES_AJAX_SIMPLE: Enviando respuesta exitosa");
            echo json_encode($response);
            break;
            
        case 'crear_rol_con_permisos':
            if (empty($_POST['nombre'])) {
                echo json_encode(['error' => 'El nombre del rol es requerido']);
                exit;
            }
            
            // Cargar controladores
            require_once __DIR__ . '/../controllers/RolesController.php';
            require_once __DIR__ . '/../controllers/PermisosRolMenuController.php';
            
            $rolesController = new RolesController();
            $permisosController = new PermisosRolMenuController();
            
            // Crear el rol
            $dataRol = [
                'nombreRol' => trim($_POST['nombre']),
                'descripcion' => trim($_POST['descripcion'] ?? ''),
                'estado' => 'A'
            ];
            
            $resultadoRol = $rolesController->crear($dataRol);
            
            if (!$resultadoRol['success']) {
                echo json_encode($resultadoRol);
                exit;
            }
            
            $idRol = $resultadoRol['id'];
            
            // Crear permisos si se proporcionaron
            if (isset($_POST['permisos']) && is_array($_POST['permisos'])) {
                $erroresPermisos = [];
                
                foreach ($_POST['permisos'] as $idMenu => $tiposPermiso) {
                    if (!is_numeric($idMenu)) continue;
                    
                    $dataPermiso = [
                        'idRol' => $idRol,
                        'idMenu' => intval($idMenu),
                        'puedeCrear' => isset($tiposPermiso['crear']) ? 1 : 0,
                        'puedeLeer' => isset($tiposPermiso['leer']) ? 1 : 0,
                        'puedeActualizar' => isset($tiposPermiso['actualizar']) ? 1 : 0,
                        'puedeEliminar' => isset($tiposPermiso['eliminar']) ? 1 : 0,
                        'estado' => 'A'
                    ];
                    
                    $resultadoPermiso = $permisosController->crear($dataPermiso);
                    if (!$resultadoPermiso) {
                        $erroresPermisos[] = "Error al asignar permiso para menú $idMenu";
                    }
                }
                
                if (!empty($erroresPermisos)) {
                    echo json_encode([
                        'success' => true, 
                        'warning' => 'Rol creado pero algunos permisos no pudieron asignarse: ' . implode(', ', $erroresPermisos)
                    ]);
                    exit;
                }
            }
            
            echo json_encode(['success' => true, 'message' => 'Rol creado correctamente']);
            break;
            
        case 'guardar_permisos':
            if (!isset($_POST['idRol']) || !is_numeric($_POST['idRol'])) {
                echo json_encode(['error' => 'ID de rol inválido']);
                exit;
            }
            
            $idRol = intval($_POST['idRol']);
            
            // Cargar controladores
            require_once __DIR__ . '/../controllers/RolesController.php';
            require_once __DIR__ . '/../controllers/PermisosRolMenuController.php';
            
            $rolesController = new RolesController();
            $permisosController = new PermisosRolMenuController();
            
            // Verificar que el rol existe
            $rol = $rolesController->show($idRol);
            if (!$rol) {
                echo json_encode(['error' => 'Rol no encontrado']);
                exit;
            }
            
            // Eliminar permisos existentes
            $permisosController->deleteByRol($idRol);
            
            // Crear nuevos permisos
            if (isset($_POST['permisos']) && is_array($_POST['permisos'])) {
                $errores = [];
                
                foreach ($_POST['permisos'] as $idMenu => $tiposPermiso) {
                    if (!is_numeric($idMenu)) continue;
                    
                    $dataPermiso = [
                        'idRol' => $idRol,
                        'idMenu' => intval($idMenu),
                        'puedeCrear' => isset($tiposPermiso['crear']) ? 1 : 0,
                        'puedeLeer' => isset($tiposPermiso['leer']) ? 1 : 0,
                        'puedeActualizar' => isset($tiposPermiso['actualizar']) ? 1 : 0,
                        'puedeEliminar' => isset($tiposPermiso['eliminar']) ? 1 : 0,
                        'estado' => 'A'
                    ];
                    
                    $resultado = $permisosController->crear($dataPermiso);
                    if (!$resultado) {
                        $errores[] = "Error al asignar permiso para menú $idMenu";
                    }
                }
                
                if (!empty($errores)) {
                    echo json_encode(['error' => 'Algunos permisos no pudieron guardarse: ' . implode(', ', $errores)]);
                    exit;
                }
            }
            
            echo json_encode(['success' => true, 'message' => 'Permisos actualizados correctamente']);
            break;
            
        default:
            error_log("ROLES_AJAX_SIMPLE: Acción no válida: '$action'");
            echo json_encode(['error' => 'Acción no válida: ' . $action . '. Disponibles: obtener_permisos, crear_rol_con_permisos, guardar_permisos']);
    }
    
} catch (Exception $e) {
    error_log("ROLES_AJAX_SIMPLE: Excepción capturada: " . $e->getMessage());
    error_log("ROLES_AJAX_SIMPLE: Stack trace: " . $e->getTraceAsString());
    echo json_encode(['error' => 'Error interno: ' . $e->getMessage()]);
}
?>
