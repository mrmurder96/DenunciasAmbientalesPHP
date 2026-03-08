<?php
require_once __DIR__ . '/../models/Roles.php';
require_once __DIR__ . '/../models/PermisosRolMenu.php';

class RolesController {
    public $model; // Cambiado a public para acceso desde vistas
    private $permisosModel;
    
    public function __construct() { 
        $this->model = new Roles(); 
        $this->permisosModel = new PermisosRolMenu();
    }
    
    public function index() { 
        return $this->model->getAll(); 
    }
    
    /**
     * Obtiene roles paginados
     */
    public function getPaginated($limit = 10, $offset = 0, $search = null) {
        return $this->model->getAllPaginated($limit, $offset, $search);
    }
    
    /**
     * Obtiene el total de roles
     */
    public function getTotalCount($search = null) {
        return $this->model->getTotalCount($search);
    }
    
    public function show($id) { 
        if (empty($id) || !is_numeric($id)) {
            return ['error' => 'ID inválido'];
        }
        return $this->model->getById($id); 
    }
    
    public function store($data) { 
        // Validaciones básicas
        if (empty($data['nombreRol'])) {
            return ['error' => 'El nombre del rol es requerido'];
        }
        
        if (strlen($data['nombreRol']) > 50) {
            return ['error' => 'El nombre no puede exceder 50 caracteres'];
        }
        
        // Verificar que no exista rol con el mismo nombre
        $existing = $this->model->getByName($data['nombreRol']);
        if ($existing) {
            return ['error' => 'Ya existe un rol con ese nombre'];
        }
        
        // Filtrar solo los campos válidos para la base de datos
        $filteredData = [
            'nombreRol' => $data['nombreRol'],
            'estado' => $data['estado'] ?? 'A'
        ];
        
        $result = $this->model->create($filteredData);
        return $result ? ['success' => true, 'id' => $result] : ['error' => 'Error al crear rol'];
    }
    
    public function crear($data) {
        return $this->store($data);
    }
    
    public function update($id, $data) { 
        if (empty($id) || !is_numeric($id)) {
            return ['error' => 'ID inválido'];
        }
        
        // Verificar que el rol existe
        $rol = $this->model->getById($id);
        if (!$rol) {
            return ['error' => 'Rol no encontrado'];
        }
        
        // Validar nombre si se proporciona
        if (!empty($data['nombreRol'])) {
            if (strlen($data['nombreRol']) > 50) {
                return ['error' => 'El nombre no puede exceder 50 caracteres'];
            }
            
            // Verificar duplicados (excluyendo el rol actual)
            $existing = $this->model->getByName($data['nombreRol']);
            if ($existing && $existing['idRol'] != $id) {
                return ['error' => 'Ya existe otro rol con ese nombre'];
            }
        }
        
        // Filtrar solo los campos válidos para la base de datos
        $filteredData = array_filter([
            'nombreRol' => $data['nombreRol'] ?? null,
            'estado' => $data['estado'] ?? null
        ], function($value) { return $value !== null; });
        
        $result = $this->model->update($id, $filteredData);
        return $result ? ['success' => true] : ['error' => 'Error al actualizar rol'];
    }
    
    public function editar($id, $data) {
        return $this->update($id, $data);
    }
    
    public function destroy($id) { 
        if (empty($id) || !is_numeric($id)) {
            return ['error' => 'ID inválido'];
        }
        
        // Verificar que el rol existe
        $rol = $this->model->getById($id);
        if (!$rol) {
            return ['error' => 'Rol no encontrado'];
        }
        
        // Verificar si tiene usuarios asociados
        $usuarios = $this->model->getUsuarios($id);
        if (!empty($usuarios)) {
            // Soft delete en lugar de eliminación física
            $result = $this->model->update($id, ['estado' => 'I']);
            return $result ? ['success' => true, 'message' => 'Rol desactivado'] : ['error' => 'Error al desactivar rol'];
        }
        
        // Eliminar permisos asociados primero
        $this->permisosModel->deleteByRol($id);
        
        $result = $this->model->delete($id);
        return $result ? ['success' => true] : ['error' => 'Error al eliminar rol'];
    }
    
    public function eliminar($id) {
        return $this->destroy($id);
    }
    
    public function activar($id) {
        if (empty($id) || !is_numeric($id)) {
            return ['error' => 'ID inválido'];
        }
        
        $result = $this->model->update($id, ['estado' => 'A']);
        return $result ? ['success' => true] : ['error' => 'Error al activar rol'];
    }
    
    public function desactivar($id) {
        if (empty($id) || !is_numeric($id)) {
            return ['error' => 'ID inválido'];
        }
        
        $result = $this->model->update($id, ['estado' => 'I']);
        return $result ? ['success' => true] : ['error' => 'Error al desactivar rol'];
    }
    
    public function obtenerConPermisos($id) {
        if (empty($id) || !is_numeric($id)) {
            return ['error' => 'ID inválido'];
        }
        
        $rol = $this->model->getById($id);
        if (!$rol) {
            return ['error' => 'Rol no encontrado'];
        }
        
        $permisos = $this->permisosModel->getByRol($id);
        $rol['permisos'] = $permisos;
        
        return $rol;
    }
    
    public function asignarPermisos($idRol, $permisos) {
        if (empty($idRol) || !is_numeric($idRol)) {
            return ['error' => 'ID de rol inválido'];
        }
        
        if (!is_array($permisos)) {
            return ['error' => 'Los permisos deben ser un array'];
        }
        
        // Verificar que el rol existe
        $rol = $this->model->getById($idRol);
        if (!$rol) {
            return ['error' => 'Rol no encontrado'];
        }
        
        // Eliminar permisos existentes
        $this->permisosModel->deleteByRol($idRol);
        
        // Asignar nuevos permisos
        $errores = [];
        foreach ($permisos as $idMenu) {
            if (is_numeric($idMenu)) {
                $result = $this->permisosModel->create([
                    'idRol' => $idRol,
                    'idMenu' => $idMenu,
                    'permisoLectura' => 1,
                    'permisoEscritura' => 1,
                    'permisoEliminacion' => 1
                ]);
                if (!$result) {
                    $errores[] = "Error al asignar permiso para menú $idMenu";
                }
            }
        }
        
        if (empty($errores)) {
            return ['success' => true, 'message' => 'Permisos asignados correctamente'];
        } else {
            return ['error' => 'Algunos permisos no pudieron ser asignados: ' . implode(', ', $errores)];
        }
    }
    
    public function obtenerEstadisticas() {
        return $this->model->getStats();
    }
    
    // Método para procesar peticiones AJAX
    public function handleAjaxRequest() {
        header('Content-Type: application/json; charset=utf-8');
        
        if (!isset($_POST['action'])) {
            echo json_encode(['error' => 'Acción no especificada']);
            return;
        }
        
        switch ($_POST['action']) {
            case 'crear':
                $result = $this->crear($_POST);
                echo json_encode($result);
                break;
                
            case 'editar':
                if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                    echo json_encode(['error' => 'ID inválido']);
                    return;
                }
                $result = $this->editar($_POST['id'], $_POST);
                echo json_encode($result);
                break;
                
            case 'eliminar':
                if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                    echo json_encode(['error' => 'ID inválido']);
                    return;
                }
                $result = $this->eliminar($_POST['id']);
                echo json_encode($result);
                break;
                
            case 'activar':
                if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                    echo json_encode(['error' => 'ID inválido']);
                    return;
                }
                $result = $this->activar($_POST['id']);
                echo json_encode($result);
                break;
                
            case 'desactivar':
                if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                    echo json_encode(['error' => 'ID inválido']);
                    return;
                }
                $result = $this->desactivar($_POST['id']);
                echo json_encode($result);
                break;
                
            case 'obtener_con_permisos':
                if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                    echo json_encode(['error' => 'ID inválido']);
                    return;
                }
                $result = $this->obtenerConPermisos($_POST['id']);
                echo json_encode($result);
                break;
                
            case 'asignar_permisos':
                if (!isset($_POST['idRol']) || !is_numeric($_POST['idRol'])) {
                    echo json_encode(['error' => 'ID de rol inválido']);
                    return;
                }
                $permisos = isset($_POST['permisos']) ? $_POST['permisos'] : [];
                $result = $this->asignarPermisos($_POST['idRol'], $permisos);
                echo json_encode($result);
                break;
                
            default:
                echo json_encode(['error' => 'Acción no válida']);
        }
    }
}

// Procesar solicitudes AJAX si se reciben
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $controller = new RolesController();
    $controller->handleAjaxRequest();
    exit;
}
?>
