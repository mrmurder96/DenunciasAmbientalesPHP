<?php
require_once __DIR__ . '/../models/Usuarios.php';

if (isset($_GET['action']) && $_GET['action'] === 'listarEntidades') {
    require_once __DIR__ . '/../models/Usuarios.php';
    $model = new Usuarios();
    header('Content-Type: application/json');
    echo json_encode($model->listarEntidadesEncargadas());
    exit;
}

class UsuariosController {
    public $model; // Cambiado a public para acceso desde vistas
    
    public function __construct() { 
        $this->model = new Usuarios(); 
    }
    
    public function index() { 
        return $this->model->getAll(); 
    }
    
    /**
     * Obtiene usuarios paginados
     */
    public function getPaginated($limit = 10, $offset = 0, $search = null) {
        return $this->model->getAllPaginated($limit, $offset, $search);
    }
    
    /**
     * Obtiene el total de usuarios
     */
    public function getTotalCount($search = null) {
        return $this->model->getTotalCount($search);
    }
    
    public function show($id) { 
        if (empty($id) || !is_numeric($id)) {
            return false;
        }
        return $this->model->getById($id); 
    }
    
    public function store($data) { 
        // Validaciones básicas
        $required = ['nombreUsuario', 'contrasena', 'nombres', 'apellidos', 'correo', 'idRol'];
        
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return ['error' => "El campo $field es requerido"];
            }
        }
        
        // Validar formato de correo
        if (!filter_var($data['correo'], FILTER_VALIDATE_EMAIL)) {
            return ['error' => 'Formato de correo inválido'];
        }
        
        // Validar que el usuario no exista
        if ($this->model->getByUsername($data['nombreUsuario'])) {
            return ['error' => 'El nombre de usuario ya existe'];
        }
        
        // Hashear contraseña
        $data['contrasena'] = password_hash($data['contrasena'], PASSWORD_BCRYPT);
        
        // Filtrar solo los campos válidos para la base de datos
        $validFields = [
            'nombreUsuario', 'contrasena', 'googleId', 'idRol', 'cedula', 'nombres', 'apellidos', 
            'correo', 'telefonoCelular', 'telefonoFijo', 'direccion', 'provincia', 'canton', 
            'parroquia', 'genero', 'fechaNacimiento', 'estadoCivil', 'nacionalidad', 'cargo', 
            'institucion', 'fechaCreacion', 'primerInicioSesion', 'ultimoAcceso', 'estado', 
            'fotoPerfil', 'codigoQR'
        ];
        
        // Mapear campos del formulario a campos de base de datos
        $fieldMapping = [
            'telefono' => 'telefonoCelular',
            'ciudad' => 'provincia',
            'departamento' => 'canton',
            'codigoPostal' => 'parroquia'
        ];
        
        // Aplicar mapeo
        foreach ($fieldMapping as $formField => $dbField) {
            if (isset($data[$formField])) {
                $data[$dbField] = $data[$formField];
                unset($data[$formField]);
            }
        }
        
        $filteredData = array_filter($data, function($key) use ($validFields) {
            return in_array($key, $validFields);
        }, ARRAY_FILTER_USE_KEY);
        
        // Valores por defecto requeridos
        $filteredData['estado'] = $filteredData['estado'] ?? 'A';
        $filteredData['primerInicioSesion'] = $filteredData['primerInicioSesion'] ?? 1;
        $filteredData['nacionalidad'] = $filteredData['nacionalidad'] ?? 'Ecuatoriana';
        $filteredData['estadoCivil'] = $filteredData['estadoCivil'] ?? 'Soltero';
        $filteredData['cargo'] = $filteredData['cargo'] ?? 'No especificado';
        $filteredData['institucion'] = $filteredData['institucion'] ?? 'No especificada';
        
        $result = $this->model->create($filteredData);
        // Obtener el ID insertado correctamente
        $userId = false;
        if ($result) {
            // Medoo returns PDOStatement, get last insert id
            $userId = $this->model->db->id();
        }
        // Si el usuario se creó exitosamente, generar código QR y guardar en DB
        if ($userId) {
            $qrResult = $this->generateQRCodeForUser($userId);
            if ($qrResult) {
                return ['success' => true, 'id' => $userId, 'qr' => $qrResult];
            } else {
                return ['success' => true, 'id' => $userId, 'qr' => null, 'warning' => 'Usuario creado pero no se generó el QR'];
            }
        }
        return ['error' => 'Error al crear usuario'];
    }
    
    public function update($id, $data) { 
        if (empty($id) || !is_numeric($id)) {
            return ['error' => 'ID inválido'];
        }
        
        // Verificar que el usuario existe
        $usuario = $this->model->getById($id);
        if (!$usuario) {
            return ['error' => 'Usuario no encontrado'];
        }
        
        // Validar correo si se proporciona
        if (!empty($data['correo']) && !filter_var($data['correo'], FILTER_VALIDATE_EMAIL)) {
            return ['error' => 'Formato de correo inválido'];
        }
        
        // Filtrar solo los campos válidos para la base de datos
        $validFields = [
            'nombreUsuario', 'contrasena', 'googleId', 'idRol', 'cedula', 'nombres', 'apellidos', 
            'correo', 'telefonoCelular', 'telefonoFijo', 'direccion', 'provincia', 'canton', 
            'parroquia', 'genero', 'fechaNacimiento', 'estadoCivil', 'nacionalidad', 'cargo', 
            'institucion', 'primerInicioSesion', 'ultimoAcceso', 'estado', 'fotoPerfil', 'codigoQR'
        ];
        
        // Mapear campos del formulario a campos de base de datos
        $fieldMapping = [
            'telefono' => 'telefonoCelular',
            'ciudad' => 'provincia',
            'departamento' => 'canton',
            'codigoPostal' => 'parroquia'
        ];
        
        // Aplicar mapeo
        foreach ($fieldMapping as $formField => $dbField) {
            if (isset($data[$formField])) {
                $data[$dbField] = $data[$formField];
                unset($data[$formField]);
            }
        }
        
        $filteredData = array_filter($data, function($key) use ($validFields) {
            return in_array($key, $validFields);
        }, ARRAY_FILTER_USE_KEY);
        
        // Si se cambia la contraseña, hashearla
        if (!empty($filteredData['contrasena'])) {
            $filteredData['contrasena'] = password_hash($filteredData['contrasena'], PASSWORD_BCRYPT);
        }
        
        $result = $this->model->update($id, $filteredData);
        return $result ? ['success' => true] : ['error' => 'Error al actualizar usuario'];
    }
    
    public function destroy($id) { 
        if (empty($id) || !is_numeric($id)) {
            return ['error' => 'ID inválido'];
        }
        
        // Verificar que el usuario existe
        $usuario = $this->model->getById($id);
        if (!$usuario) {
            return ['error' => 'Usuario no encontrado'];
        }
        
        // En lugar de eliminar, inactivar usuario
        $result = $this->model->update($id, ['estado' => 'I']);
        return $result ? ['success' => true] : ['error' => 'Error al inactivar usuario'];
    }
    
    public function crear($data) {
        return $this->store($data);
    }
    
    public function editar($id, $data) {
        return $this->update($id, $data);
    }
    
    public function eliminar($id) {
        return $this->destroy($id);
    }
    
    public function activar($id) {
        if (empty($id) || !is_numeric($id)) {
            return ['error' => 'ID inválido'];
        }
        
        $result = $this->model->update($id, ['estado' => 'A']);
        return $result ? ['success' => true] : ['error' => 'Error al activar usuario'];
    }
    
    public function desactivar($id) {
        if (empty($id) || !is_numeric($id)) {
            return ['error' => 'ID inválido'];
        }
        
        $result = $this->model->update($id, ['estado' => 'I']);
        return $result ? ['success' => true] : ['error' => 'Error al desactivar usuario'];
    }
    
    public function obtenerUsuarioPorId($id) {
        return $this->show($id);
    }
    
    public function editarUsuario($id, $data) {
        return $this->update($id, $data);
    }
    
    public function cambiarContrasena($id, $contrasenaActual, $contrasenaNueva) {
        if (empty($id) || !is_numeric($id)) {
            return ['error' => 'ID inválido'];
        }
        
        $usuario = $this->model->getById($id);
        if (!$usuario) {
            return ['error' => 'Usuario no encontrado'];
        }
        
        // Verificar contraseña actual
        if (!password_verify($contrasenaActual, $usuario['contrasena'])) {
            return ['error' => 'La contraseña actual es incorrecta'];
        }
        
        // Validar nueva contraseña
        if (strlen($contrasenaNueva) < 6) {
            return ['error' => 'La nueva contraseña debe tener al menos 6 caracteres'];
        }
        
        // Actualizar contraseña
        $data = [
            'contrasena' => password_hash($contrasenaNueva, PASSWORD_BCRYPT),
            'primerInicioSesion' => 0
        ];
        
        $result = $this->model->update($id, $data);
        return $result ? ['success' => true] : ['error' => 'Error al cambiar contraseña'];
    }
    
    public function validarCredenciales($usuario, $contrasena) {
        if (empty($usuario) || empty($contrasena)) {
            return ['error' => 'Usuario y contraseña son requeridos'];
        }
        
        $user = $this->model->getByUsername($usuario);
        if (!$user) {
            return ['error' => 'Usuario no encontrado'];
        }
        
        if (!password_verify($contrasena, $user['contrasena'])) {
            return ['error' => 'Contraseña incorrecta'];
        }
        
        if ($user['estado'] !== 'A') {
            return ['error' => 'Usuario inactivo'];
        }
        
        return ['success' => true, 'usuario' => $user];
    }
    
    // Método para procesar peticiones AJAX
    public function handleAjaxRequest() {
        header('Content-Type: application/json; charset=utf-8');
        if (!isset($_POST['action'])) {
            echo json_encode(['error' => 'Acción no especificada']);
            exit;
        }
        switch ($_POST['action']) {
            case 'crear':
                $result = $this->crear($_POST);
                echo json_encode($result);
                exit;
            case 'editar':
                if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                    echo json_encode(['error' => 'ID inválido']);
                    exit;
                }
                $result = $this->editar($_POST['id'], $_POST);
                echo json_encode($result);
                exit;
            case 'eliminar':
                if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                    echo json_encode(['error' => 'ID inválido']);
                    exit;
                }
                $result = $this->eliminar($_POST['id']);
                echo json_encode($result);
                exit;
            case 'activar':
                if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                    echo json_encode(['error' => 'ID inválido']);
                    exit;
                }
                $result = $this->activar($_POST['id']);
                echo json_encode($result);
                exit;
            case 'desactivar':
                if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                    echo json_encode(['error' => 'ID inválido']);
                    exit;
                }
                $result = $this->desactivar($_POST['id']);
                echo json_encode($result);
                exit;
            case 'cambiar_contrasena':
                if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                    echo json_encode(['error' => 'ID inválido']);
                    exit;
                }
                $result = $this->cambiarContrasena($_POST['id'], $_POST['contrasenaActual'], $_POST['contrasenaNueva']);
                echo json_encode($result);
                exit;
            default:
                echo json_encode(['error' => 'Acción no válida']);
                exit;
        }
    }
    
    /**
     * Genera un código QR para un usuario
     */
    private function generateQRCodeForUser($userId) {
        require_once __DIR__ . '/CodigosQRController.php';
        $qrController = new CodigosQRController();
        $codigo = 'USR' . str_pad($userId, 6, '0', STR_PAD_LEFT) . '_' . date('YmdHis') . '_' . mt_rand(1000, 9999);
        $qrData = [
            'codigo' => $codigo,
            'idUsuario' => $userId,
            'fechaGeneracion' => date('Y-m-d H:i:s'),
            'fechaExpiracion' => date('Y-m-d H:i:s', strtotime('+1 year')),
            'estado' => 'A'
        ];
        try {
            $result = $qrController->store($qrData);
            if (!$result) {
                $this->logQRError('No se pudo crear el QR en la base de datos', $qrData);
            }
            return $result;
        } catch (Exception $e) {
            $this->logQRError($e->getMessage(), $qrData);
            return false;
        }
    }

    private function logQRError($message, $data = []) {
        $logDir = __DIR__ . '/../logs';
        $logFile = $logDir . '/qr_error.log';
        $entry = '[' . date('Y-m-d H:i:s') . "] QR ERROR: $message\n";
        if (!empty($data)) {
            $entry .= 'Data: ' . print_r($data, true) . "\n";
        }
        try {
            if (!is_dir($logDir)) {
                mkdir($logDir, 0777, true);
            }
            file_put_contents($logFile, $entry, FILE_APPEND);
        } catch (\Throwable $e) {
            // If logging fails, try to log to a fallback file in the project root
            $fallbackFile = __DIR__ . '/../qr_error_fallback.log';
            $fallbackEntry = '[' . date('Y-m-d H:i:s') . "] QR LOGGING FAILURE: " . $e->getMessage() . "\nOriginal: $entry\n";
            @file_put_contents($fallbackFile, $fallbackEntry, FILE_APPEND);
        }
    }
}

// Procesar solicitudes tanto GET como POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $controller = new UsuariosController();
    $controller->handleAjaxRequest();
    exit;
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action'])) {
    $controller = new UsuariosController();
    header('Content-Type: application/json; charset=utf-8');
    switch ($_GET['action']) {
        case 'crear':
            $result = $controller->crear($_POST);
            echo json_encode($result);
            exit;
        case 'editar':
            if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                echo json_encode(['error' => 'ID inválido']);
                exit;
            }
            $result = $controller->editar($_POST['id'], $_POST);
            echo json_encode($result);
            exit;
        case 'eliminar':
            if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                echo json_encode(['error' => 'ID inválido']);
                exit;
            }
            $result = $controller->eliminar($_POST['id']);
            echo json_encode($result);
            exit;
        default:
            echo json_encode(['error' => 'Acción no válida']);
            exit;
    }
}
?>
