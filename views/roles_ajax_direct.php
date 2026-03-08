<?php
// Configurar manejo de errores y buffer de salida
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ob_start();

session_start();

// Log básico de debug
error_log("ROLES_AJAX_DIRECT: Iniciando - " . date('Y-m-d H:i:s'));

// Verificar autorización básica
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['idRol'] != 1) {
    ob_clean(); // Limpiar cualquier salida previa
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'No autorizado - Solo administradores']);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['accion'])) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Método o acción no válida']);
    exit;
}

$accion = $_POST['accion'];

// Función helper para respuestas JSON limpias
function jsonResponse($data) {
    ob_clean();
    echo json_encode($data);
    exit;
}

try {
    // Conexión directa a la base de datos
    require_once __DIR__ . '/../utils/db.php';
    
    error_log("ROLES_AJAX_DIRECT: Intentando conectar a la base de datos");
    $db = getDB();
    
    if (!$db) {
        error_log("ROLES_AJAX_DIRECT: Error - No se pudo obtener conexión a la base de datos");
        jsonResponse(['success' => false, 'message' => 'Error de conexión a la base de datos']);
    }
    
    error_log("ROLES_AJAX_DIRECT: Conexión exitosa, procesando acción: " . $accion);
    
    switch ($accion) {
        case 'obtener_rol':
            if (!isset($_POST['idRol']) || !is_numeric($_POST['idRol'])) {
                jsonResponse(['success' => false, 'message' => 'ID de rol inválido']);
            }
            
            $idRol = intval($_POST['idRol']);
            
            // Obtener información del rol directamente
            $rol = $db->select('roles', '*', ['idRol' => $idRol]);
            if (empty($rol)) {
                jsonResponse(['success' => false, 'message' => 'Rol no encontrado']);
            }
            $rol = $rol[0];
            
            // Obtener todos los menús
            $menus = $db->select('menu', '*', ['ORDER' => 'nombreMenu']);
            
            // Obtener permisos actuales del rol con información detallada
            $permisos = $db->select('permisosrolmenu', [
                'idMenu',
                'puedeCrear',
                'puedeLeer', 
                'puedeActualizar',
                'puedeEliminar'
            ], [
                'AND' => [
                    'idRol' => $idRol,
                    'estado' => 'A'
                ]
            ]);
            
            // Estructurar permisos por menú con tipos de permiso
            $permisosEstructurados = [];
            foreach ($permisos as $permiso) {
                $permisosEstructurados[$permiso['idMenu']] = [
                    'crear' => $permiso['puedeCrear'] == 1,
                    'leer' => $permiso['puedeLeer'] == 1,
                    'actualizar' => $permiso['puedeActualizar'] == 1,
                    'eliminar' => $permiso['puedeEliminar'] == 1
                ];
            }
            
            jsonResponse([
                'success' => true,
                'rol' => $rol,
                'menus' => $menus,
                'permisos' => $permisosEstructurados
            ]);
            break;
            
        case 'crear':
            error_log("ROLES_AJAX_DIRECT: === INICIANDO CREACIÓN DE ROL ===");
            error_log("ROLES_AJAX_DIRECT: POST data: " . print_r($_POST, true));
            
            try {
                if (empty($_POST['nombreRol'])) {
                    error_log("ROLES_AJAX_DIRECT: Error - Nombre de rol vacío");
                    jsonResponse(['success' => false, 'message' => 'El nombre del rol es requerido']);
                }
                
                // Verificar que no exista rol con el mismo nombre
                error_log("ROLES_AJAX_DIRECT: Verificando rol existente");
                $existing = $db->select('roles', '*', ['nombreRol' => trim($_POST['nombreRol'])]);
                error_log("ROLES_AJAX_DIRECT: Roles existentes encontrados: " . count($existing));
                
                if (!empty($existing)) {
                    error_log("ROLES_AJAX_DIRECT: Error - Rol ya existe");
                    jsonResponse(['success' => false, 'message' => 'Ya existe un rol con ese nombre']);
                }
                
                // Crear el rol
                $dataRol = [
                    'nombreRol' => trim($_POST['nombreRol']),
                    'estado' => 'A'
                ];
                
                error_log("ROLES_AJAX_DIRECT: Insertando rol: " . print_r($dataRol, true));
                $insertResult = $db->insert('roles', $dataRol);
                $idRol = $db->id(); // Obtener el último ID insertado
                error_log("ROLES_AJAX_DIRECT: Resultado inserción rol: " . ($idRol ? $idRol : 'FALSE'));
                
                if (!$idRol) {
                    $dbError = $db->error();
                    error_log("ROLES_AJAX_DIRECT: Error DB en crear rol: " . print_r($dbError, true));
                    jsonResponse(['success' => false, 'message' => 'Error al crear el rol: ' . (is_array($dbError) ? implode(', ', $dbError) : $dbError)]);
                }
                
                // Crear permisos si se proporcionaron
                $permisosCreados = 0;
                if (isset($_POST['permisos']) && is_array($_POST['permisos'])) {
                    error_log("ROLES_AJAX_DIRECT: === PROCESANDO PERMISOS ===");
                    error_log("ROLES_AJAX_DIRECT: Permisos recibidos: " . print_r($_POST['permisos'], true));
                    
                    $erroresPermisos = [];
                    
                    foreach ($_POST['permisos'] as $idMenu => $tiposPermiso) {
                        error_log("ROLES_AJAX_DIRECT: Procesando menú $idMenu");
                        
                        if (!is_numeric($idMenu)) {
                            error_log("ROLES_AJAX_DIRECT: ID de menú no numérico: $idMenu");
                            continue;
                        }
                        
                        // Verificar que tiposPermiso sea un array
                        if (!is_array($tiposPermiso)) {
                            error_log("ROLES_AJAX_DIRECT: tiposPermiso no es array para menú $idMenu");
                            continue;
                        }
                        
                        // Solo crear permiso si al menos uno está marcado
                        $tienePermisos = isset($tiposPermiso['crear']) || 
                                       isset($tiposPermiso['leer']) || 
                                       isset($tiposPermiso['actualizar']) || 
                                       isset($tiposPermiso['eliminar']);
                        
                        if ($tienePermisos) {
                            $dataPermiso = [
                                'idRol' => $idRol,
                                'idMenu' => intval($idMenu),
                                'puedeCrear' => isset($tiposPermiso['crear']) ? 1 : 0,
                                'puedeLeer' => isset($tiposPermiso['leer']) ? 1 : 0,
                                'puedeActualizar' => isset($tiposPermiso['actualizar']) ? 1 : 0,
                                'puedeEliminar' => isset($tiposPermiso['eliminar']) ? 1 : 0,
                                'estado' => 'A'
                            ];
                            
                            error_log("ROLES_AJAX_DIRECT: Insertando permiso: " . print_r($dataPermiso, true));
                            $insertPermiso = $db->insert('permisosrolmenu', $dataPermiso);
                            $resultadoPermiso = $insertPermiso !== false; // Verificar que la inserción fue exitosa
                            
                            if ($resultadoPermiso) {
                                $permisosCreados++;
                                error_log("ROLES_AJAX_DIRECT: Permiso creado exitosamente para menú $idMenu");
                            } else {
                                $errorInfo = $db->error();
                                error_log("ROLES_AJAX_DIRECT: Error creando permiso para menú $idMenu: " . print_r($errorInfo, true));
                                $erroresPermisos[] = "Error al asignar permiso para menú $idMenu";
                            }
                        }
                    }
                    
                    error_log("ROLES_AJAX_DIRECT: Total permisos creados: $permisosCreados");
                    
                    if (!empty($erroresPermisos)) {
                        jsonResponse([
                            'success' => true, 
                            'message' => 'Rol creado pero algunos permisos no pudieron asignarse: ' . implode(', ', $erroresPermisos)
                        ]);
                    }
                } else {
                    error_log("ROLES_AJAX_DIRECT: No se enviaron permisos");
                }
                
                error_log("ROLES_AJAX_DIRECT: === CREACIÓN EXITOSA ===");
                jsonResponse([
                    'success' => true, 
                    'message' => "Rol creado correctamente con $permisosCreados permisos asignados"
                ]);
                
            } catch (Exception $e) {
                error_log("ROLES_AJAX_DIRECT: Excepción en crear: " . $e->getMessage());
                error_log("ROLES_AJAX_DIRECT: Stack trace: " . $e->getTraceAsString());
                jsonResponse(['success' => false, 'message' => 'Error interno al crear rol: ' . $e->getMessage()]);
            }
            break;
            
        case 'editar':
            error_log("ROLES_AJAX_DIRECT: Editando rol");
            error_log("ROLES_AJAX_DIRECT: POST data: " . print_r($_POST, true));
            
            if (!isset($_POST['idRol']) || !is_numeric($_POST['idRol'])) {
                jsonResponse(['success' => false, 'message' => 'ID de rol inválido']);
            }
            
            if (empty($_POST['nombreRol'])) {
                jsonResponse(['success' => false, 'message' => 'El nombre del rol es requerido']);
            }
            
            $idRol = intval($_POST['idRol']);
            
            // Verificar que el rol existe
            $rol = $db->select('roles', '*', ['idRol' => $idRol]);
            if (empty($rol)) {
                jsonResponse(['success' => false, 'message' => 'Rol no encontrado']);
            }
            
            // Verificar que no exista otro rol con el mismo nombre
            $existing = $db->select('roles', '*', [
                'nombreRol' => trim($_POST['nombreRol']),
                'idRol[!]' => $idRol
            ]);
            if (!empty($existing)) {
                jsonResponse(['success' => false, 'message' => 'Ya existe otro rol con ese nombre']);
            }
            
            // Actualizar el rol
            $dataRol = [
                'nombreRol' => trim($_POST['nombreRol'])
            ];
            
            $resultado = $db->update('roles', $dataRol, ['idRol' => $idRol]);
            
            if (!$resultado) {
                jsonResponse(['success' => false, 'message' => 'Error al actualizar el rol']);
            }
            
            // Eliminar permisos existentes
            $db->delete('permisosrolmenu', ['idRol' => $idRol]);
            
            // Crear nuevos permisos
            $permisosCreados = 0;
            if (isset($_POST['permisos']) && is_array($_POST['permisos'])) {
                error_log("ROLES_AJAX_DIRECT: Procesando permisos para edición: " . print_r($_POST['permisos'], true));
                $errores = [];
                
                foreach ($_POST['permisos'] as $idMenu => $tiposPermiso) {
                    if (!is_numeric($idMenu)) continue;
                    
                    // Solo crear permiso si al menos uno está marcado
                    $tienePermisos = isset($tiposPermiso['crear']) || 
                                   isset($tiposPermiso['leer']) || 
                                   isset($tiposPermiso['actualizar']) || 
                                   isset($tiposPermiso['eliminar']);
                    
                    if ($tienePermisos) {
                        $dataPermiso = [
                            'idRol' => $idRol,
                            'idMenu' => intval($idMenu),
                            'puedeCrear' => isset($tiposPermiso['crear']) ? 1 : 0,
                            'puedeLeer' => isset($tiposPermiso['leer']) ? 1 : 0,
                            'puedeActualizar' => isset($tiposPermiso['actualizar']) ? 1 : 0,
                            'puedeEliminar' => isset($tiposPermiso['eliminar']) ? 1 : 0,
                            'estado' => 'A'
                        ];
                        
                        $insertPermiso = $db->insert('permisosrolmenu', $dataPermiso);
                        $resultado = $insertPermiso !== false;
                        if ($resultado) {
                            $permisosCreados++;
                        } else {
                            $errores[] = "Error al asignar permiso para menú $idMenu";
                        }
                    }
                }
                
                if (!empty($errores)) {
                    jsonResponse([
                        'success' => true, 
                        'message' => 'Rol actualizado pero algunos permisos no pudieron asignarse: ' . implode(', ', $errores)
                    ]);
                }
            }
            
            jsonResponse(['success' => true, 'message' => 'Rol actualizado correctamente con ' . $permisosCreados . ' permisos']);
            break;
            
        case 'eliminar':
            if (!isset($_POST['idRol']) || !is_numeric($_POST['idRol'])) {
                jsonResponse(['success' => false, 'message' => 'ID inválido']);
            }
            
            $idRol = intval($_POST['idRol']);
            
            // Verificar el nombre del rol
            $rol = $db->select('roles', 'nombreRol', ['idRol' => $idRol]);
            if (!empty($rol) && strtolower($rol[0]) === 'administrador') {
                jsonResponse(['success' => false, 'message' => 'No se puede eliminar el rol de administrador']);
            }
            
            // Eliminar primero los permisos asociados
            $db->delete('permisosrolmenu', ['idRol' => $idRol]);
            
            // Eliminar el rol
            $resultado = $db->delete('roles', ['idRol' => $idRol]);
            
            if ($resultado) {
                jsonResponse(['success' => true, 'message' => 'Rol eliminado correctamente']);
            } else {
                jsonResponse(['success' => false, 'message' => 'Error al eliminar el rol']);
            }
            break;
            
        case 'activar':
            if (!isset($_POST['idRol']) || !is_numeric($_POST['idRol'])) {
                jsonResponse(['success' => false, 'message' => 'ID inválido']);
            }
            
            $idRol = intval($_POST['idRol']);
            $resultado = $db->update('roles', ['estado' => 'A'], ['idRol' => $idRol]);
            
            if ($resultado) {
                jsonResponse(['success' => true, 'message' => 'Rol activado correctamente']);
            } else {
                jsonResponse(['success' => false, 'message' => 'Error al activar el rol']);
            }
            break;
            
        case 'desactivar':
            if (!isset($_POST['idRol']) || !is_numeric($_POST['idRol'])) {
                jsonResponse(['success' => false, 'message' => 'ID inválido']);
            }
            
            $idRol = intval($_POST['idRol']);
            
            // Verificar si es el rol de administrador
            $rol = $db->select('roles', 'nombreRol', ['idRol' => $idRol]);
            if (!empty($rol) && strtolower($rol[0]) === 'administrador') {
                jsonResponse(['success' => false, 'message' => 'No se puede desactivar el rol de administrador']);
            }
            
            $resultado = $db->update('roles', ['estado' => 'I'], ['idRol' => $idRol]);
            
            if ($resultado) {
                jsonResponse(['success' => true, 'message' => 'Rol desactivado correctamente']);
            } else {
                jsonResponse(['success' => false, 'message' => 'Error al desactivar el rol']);
            }
            break;
            
        default:
            jsonResponse(['success' => false, 'message' => 'Acción no válida: ' . $accion]);
    }
    
} catch (Exception $e) {
    error_log("ROLES_AJAX_DIRECT: Error: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Error interno: ' . $e->getMessage()]);
}
?>