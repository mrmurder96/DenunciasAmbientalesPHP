<?php
session_start();

// Log de depuración - archivo de debug personalizado
$debug_file = __DIR__ . '/../logs/roles_ajax_debug.log';
$debug_msg = "\n=================================\n";
$debug_msg .= "ROLES_AJAX DEBUG: " . date('Y-m-d H:i:s') . "\n";
$debug_msg .= "REQUEST_METHOD: " . $_SERVER['REQUEST_METHOD'] . "\n";
$debug_msg .= "REQUEST_URI: " . $_SERVER['REQUEST_URI'] . "\n";
$debug_msg .= "POST data: " . print_r($_POST, true) . "\n";
$debug_msg .= "SESSION data: " . print_r($_SESSION, true) . "\n";

// Asegurar que existe el directorio logs
if (!file_exists(dirname($debug_file))) {
    mkdir(dirname($debug_file), 0777, true);
}
file_put_contents($debug_file, $debug_msg, FILE_APPEND);

// Log de depuración original
error_log("ROLES_AJAX: =================================");
error_log("ROLES_AJAX: Iniciando - " . date('Y-m-d H:i:s'));
error_log("ROLES_AJAX: REQUEST_METHOD: " . $_SERVER['REQUEST_METHOD']);
error_log("ROLES_AJAX: REQUEST_URI: " . $_SERVER['REQUEST_URI']);
error_log("ROLES_AJAX: POST data - " . print_r($_POST, true));
error_log("ROLES_AJAX: SESSION data - " . print_r($_SESSION, true));

// Verificar autorización básica
if (!isset($_SESSION['usuario'])) {
    error_log("ROLES_AJAX: No hay sesión de usuario");
    error_log("ROLES_AJAX: SESSION completa: " . print_r($_SESSION, true));
    http_response_code(403);
    echo json_encode(['error' => 'No hay sesión activa - Por favor inicia sesión']);
    exit;
}

if (!isset($_SESSION['usuario']['idRol']) || $_SESSION['usuario']['idRol'] != 1) {
    error_log("ROLES_AJAX: Usuario no es admin - idRol: " . ($_SESSION['usuario']['idRol'] ?? 'no definido'));
    http_response_code(403);
    echo json_encode(['error' => 'No autorizado - Solo administradores pueden gestionar roles']);
    exit;
}

error_log("ROLES_AJAX: Usuario autorizado - " . $_SESSION['usuario']['nombreUsuario']);

// Debug adicional
$debug_msg .= "Usuario autorizado: " . $_SESSION['usuario']['nombreUsuario'] . "\n";
$debug_msg .= "Intentando cargar controladores...\n";
file_put_contents($debug_file, $debug_msg, FILE_APPEND);

try {
    file_put_contents($debug_file, "Cargando RolesController...\n", FILE_APPEND);
    require_once __DIR__ . '/../controllers/RolesController.php';
    file_put_contents($debug_file, "RolesController cargado OK\n", FILE_APPEND);
    
    file_put_contents($debug_file, "Cargando MenuController...\n", FILE_APPEND);
    require_once __DIR__ . '/../controllers/MenuController.php';
    file_put_contents($debug_file, "MenuController cargado OK\n", FILE_APPEND);
    
    file_put_contents($debug_file, "Cargando PermisosRolMenuController...\n", FILE_APPEND);
    require_once __DIR__ . '/../controllers/PermisosRolMenuController.php';
    file_put_contents($debug_file, "PermisosRolMenuController cargado OK\n", FILE_APPEND);
    
} catch (Exception $e) {
    file_put_contents($debug_file, "ERROR al cargar controladores: " . $e->getMessage() . "\n", FILE_APPEND);
    echo json_encode(['error' => 'Error al cargar controladores: ' . $e->getMessage()]);
    exit;
} catch (ParseError $e) {
    file_put_contents($debug_file, "ERROR de sintaxis en controladores: " . $e->getMessage() . "\n", FILE_APPEND);
    echo json_encode(['error' => 'Error de sintaxis en controladores: ' . $e->getMessage()]);
    exit;
} catch (Error $e) {
    file_put_contents($debug_file, "ERROR fatal en controladores: " . $e->getMessage() . "\n", FILE_APPEND);
    echo json_encode(['error' => 'Error fatal en controladores: ' . $e->getMessage()]);
    exit;
}

// Debug después de cargar controladores
file_put_contents($debug_file, "Controladores cargados exitosamente\n", FILE_APPEND);

header('Content-Type: application/json; charset=utf-8');

// Debug después del header
file_put_contents($debug_file, "Header establecido\n", FILE_APPEND);

// Logging de debug
error_log("ROLES_AJAX: Método: " . $_SERVER['REQUEST_METHOD']);
error_log("ROLES_AJAX: POST: " . print_r($_POST, true));
error_log("ROLES_AJAX: FILES: " . print_r($_FILES, true));

file_put_contents($debug_file, "Debug logging completado\n", FILE_APPEND);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    file_put_contents($debug_file, "ERROR: Método no permitido - " . $_SERVER['REQUEST_METHOD'] . "\n", FILE_APPEND);
    error_log("ROLES_AJAX: Método no permitido - " . $_SERVER['REQUEST_METHOD']);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

file_put_contents($debug_file, "Método POST válido\n", FILE_APPEND);

if (!isset($_POST['action'])) {
    file_put_contents($debug_file, "ERROR: Acción no especificada - POST keys: " . implode(', ', array_keys($_POST)) . "\n", FILE_APPEND);
    error_log("ROLES_AJAX: Acción no especificada - POST keys: " . implode(', ', array_keys($_POST)));
    echo json_encode(['error' => 'Acción no especificada']);
    exit;
}

file_put_contents($debug_file, "Acción encontrada en POST\n", FILE_APPEND);

$action = $_POST['action'];
error_log("ROLES_AJAX: Acción recibida: '$action'");

// Debug adicional para el archivo de log personalizado
$debug_msg .= "ACTION RECEIVED: '$action'\n";
$debug_msg .= "Verificando switch statement...\n";
file_put_contents($debug_file, $debug_msg, FILE_APPEND);

$rolesController = new RolesController();
$menuController = new MenuController();
$permisosController = new PermisosRolMenuController();

try {
    switch ($action) {
        case 'crear_rol_con_permisos':
            file_put_contents($debug_file, "SWITCH: Entrando a crear_rol_con_permisos\n", FILE_APPEND);
            error_log("ROLES_AJAX: Procesando crear_rol_con_permisos");
            
            if (empty($_POST['nombre'])) {
                error_log("ROLES_AJAX: Nombre vacío");
                echo json_encode(['error' => 'El nombre del rol es requerido']);
                exit;
            }
            
            // Crear el rol usando el controlador
            $dataRol = [
                'nombreRol' => trim($_POST['nombre']),
                'descripcion' => trim($_POST['descripcion'] ?? ''),
                'estado' => 'A'
            ];
            
            error_log("ROLES_AJAX: Data del rol - " . print_r($dataRol, true));
            
            $resultadoRol = $rolesController->crear($dataRol);
            
            error_log("ROLES_AJAX: Resultado crear rol - " . print_r($resultadoRol, true));
            
            if (!$resultadoRol['success']) {
                echo json_encode($resultadoRol);
                exit;
            }
            
            $idRol = $resultadoRol['id'];
            error_log("ROLES_AJAX: Rol creado con ID: $idRol");
            
            // Crear permisos si se proporcionaron
            if (isset($_POST['permisos']) && is_array($_POST['permisos'])) {
                error_log("ROLES_AJAX: Procesando permisos - " . print_r($_POST['permisos'], true));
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
            
        case 'obtener_permisos':
            file_put_contents($debug_file, "SWITCH: Entrando a obtener_permisos\n", FILE_APPEND);
            if (!isset($_POST['idRol']) || !is_numeric($_POST['idRol'])) {
                echo json_encode(['error' => 'ID de rol inválido']);
                exit;
            }
            
            $idRol = intval($_POST['idRol']);
            
            // Obtener información del rol
            $rol = $rolesController->show($idRol);
            if (!$rol) {
                echo json_encode(['error' => 'Rol no encontrado']);
                exit;
            }
            
            // Obtener todos los menús
            $menus = $menuController->index();
            
            // Obtener permisos actuales del rol
            $permisos = $permisosController->getByRol($idRol);
            
            echo json_encode([
                'success' => true,
                'rol' => $rol,
                'menus' => $menus,
                'permisos' => $permisos
            ]);
            break;
            
        case 'guardar_permisos':
            file_put_contents($debug_file, "SWITCH: Entrando a guardar_permisos\n", FILE_APPEND);
            if (!isset($_POST['idRol']) || !is_numeric($_POST['idRol'])) {
                echo json_encode(['error' => 'ID de rol inválido']);
                exit;
            }
            
            $idRol = intval($_POST['idRol']);
            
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
            
        case 'eliminar':
            if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                echo json_encode(['error' => 'ID inválido']);
                exit;
            }
            
            $resultado = $rolesController->eliminar(intval($_POST['id']));
            echo json_encode($resultado);
            break;
            
        case 'activar':
            if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                echo json_encode(['error' => 'ID inválido']);
                exit;
            }
            
            $resultado = $rolesController->activar(intval($_POST['id']));
            echo json_encode($resultado);
            break;
            
        case 'desactivar':
            if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                echo json_encode(['error' => 'ID inválido']);
                exit;
            }
            
            $resultado = $rolesController->desactivar(intval($_POST['id']));
            echo json_encode($resultado);
            break;
            
        default:
            file_put_contents($debug_file, "SWITCH: Llegando a DEFAULT - acción '$action' no reconocida\n", FILE_APPEND);
            error_log("ROLES_AJAX: Acción no reconocida: '$action'");
            error_log("ROLES_AJAX: Acciones disponibles: crear_rol_con_permisos, obtener_permisos, guardar_permisos, eliminar, activar, desactivar");
            error_log("ROLES_AJAX: POST completo: " . print_r($_POST, true));
            echo json_encode(['error' => 'Acción no válida: ' . $action . '. Acciones disponibles: crear_rol_con_permisos, obtener_permisos, guardar_permisos, eliminar, activar, desactivar']);
    }
    
} catch (Exception $e) {
    error_log("ROLES_AJAX: Excepción: " . $e->getMessage());
    echo json_encode(['error' => 'Error interno: ' . $e->getMessage()]);
}
?>
