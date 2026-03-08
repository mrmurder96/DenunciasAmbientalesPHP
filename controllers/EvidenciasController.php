<?php
require_once __DIR__ . '/../models/Evidencias.php';
require_once __DIR__ . '/../utils/db.php';

// Manejar peticiones AJAX
if (isset($_GET['action'])) {
    $controller = new EvidenciasController();
    
    switch ($_GET['action']) {
        case 'getByDenuncia':
            $denunciaId = intval($_GET['denuncia_id'] ?? 0);
            $result = $controller->getEvidenciasByDenuncia($denunciaId);
            break;
        case 'getLog':
            $result = $controller->getLog();
            break;
        case 'getLogDetails':
            $id = intval($_GET['id'] ?? 0);
            $result = $controller->getLogDetails($id);
            break;
        case 'clearLog':
            $result = $controller->clearLog();
            break;
        case 'download':
            $id = intval($_GET['id'] ?? 0);
            $controller->downloadEvidencia($id);
            exit;
        default:
            $result = ['success' => false, 'message' => 'Acción no válida'];
    }
    
    header('Content-Type: application/json');
    echo json_encode($result);
    exit;
}

// Manejar eliminación
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    parse_str(file_get_contents("php://input"), $delete_vars);
    $controller = new EvidenciasController();
    $id = intval($_GET['id'] ?? 0);
    $result = $controller->eliminarEvidencia($id);
    
    header('Content-Type: application/json');
    echo json_encode($result);
    exit;
}

class EvidenciasController {
    private $model;
    private $db;
    
    public function __construct() { 
        $this->model = new Evidencias();
        global $db;
        $this->db = $db;
    }
    
    public function index() { 
        return $this->model->getAll(); 
    }
    
    public function show($id) { 
        return $this->model->getById($id); 
    }
    
    public function store($data) { 
        return $this->model->create($data); 
    }
    
    public function update($id, $data) { 
        return $this->model->update($id, $data); 
    }
    
    public function destroy($id) { 
        return $this->model->delete($id); 
    }
    
    public function asignarEvidencias($idDenuncia, $evidenciasIds) {
        try {
            $asignadas = 0;
            $errores = [];
            
            foreach ($evidenciasIds as $evidenciaId) {
                // Verificar que la evidencia existe
                $evidencia = $this->model->getById($evidenciaId);
                
                if (!$evidencia) {
                    $errores[] = "Evidencia con ID $evidenciaId no encontrada";
                    continue;
                }
                
                // Actualizar la evidencia para asignarla a la denuncia
                $resultado = $this->model->update($evidenciaId, [
                    'idDenuncia' => $idDenuncia,
                    'fechaCarga' => date('Y-m-d H:i:s') // Actualizar fecha de asignación
                ]);
                
                if ($resultado) {
                    $asignadas++;
                    
                    // Registrar en log
                    $this->registrarLog(
                        'ASSIGN', 
                        'Evidencia asignada a denuncia ' . $idDenuncia, 
                        $idDenuncia, 
                        $evidencia['rutaArchivo']
                    );
                } else {
                    $errores[] = "Error al asignar evidencia con ID $evidenciaId";
                }
            }
            
            return [
                'success' => true,
                'asignadas' => $asignadas,
                'errores' => $errores,
                'mensaje' => "$asignadas evidencia(s) asignada(s) exitosamente" . 
                           (!empty($errores) ? ", " . count($errores) . " error(es)" : "")
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error al asignar evidencias: ' . $e->getMessage()
            ];
        }
    }
    
    public function eliminarEvidencia($id) {
        try {
            // Obtener información del archivo antes de eliminarlo
            $evidencia = $this->db->get('evidencias', ['nombreArchivo', 'rutaArchivo'], ['id' => $id]);
            
            if (!$evidencia) {
                return ['success' => false, 'message' => 'Evidencia no encontrada'];
            }
            
            // Eliminar archivo físico
            $rutaCompleta = __DIR__ . '/../' . $evidencia['rutaArchivo'];
            if (file_exists($rutaCompleta)) {
                unlink($rutaCompleta);
            }
            
            // Eliminar registro de la base de datos
            $resultado = $this->db->delete('evidencias', ['id' => $id]);
            
            if ($resultado->rowCount() > 0) {
                // Registrar en log
                $this->registrarLog('DELETE', 'Evidencia eliminada: ' . $evidencia['nombreArchivo']);
                
                return ['success' => true, 'message' => 'Evidencia eliminada correctamente'];
            } else {
                return ['success' => false, 'message' => 'No se pudo eliminar la evidencia'];
            }
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error al eliminar evidencia: ' . $e->getMessage()];
        }
    }
    
    public function downloadEvidencia($id) {
        try {
            $evidencia = $this->db->get('evidencias', ['nombreArchivo', 'rutaArchivo', 'tipoArchivo'], ['id' => $id]);
            
            if (!$evidencia) {
                header('HTTP/1.0 404 Not Found');
                echo 'Archivo no encontrado';
                return;
            }
            
            $rutaCompleta = __DIR__ . '/../' . $evidencia['rutaArchivo'];
            
            if (!file_exists($rutaCompleta)) {
                header('HTTP/1.0 404 Not Found');
                echo 'Archivo no encontrado en el servidor';
                return;
            }
            
            // Registrar en log
            $this->registrarLog('VIEW', 'Descarga de evidencia: ' . $evidencia['nombreArchivo']);
            
            // Configurar headers para descarga
            header('Content-Description: File Transfer');
            header('Content-Type: ' . $evidencia['tipoArchivo']);
            header('Content-Disposition: attachment; filename="' . $evidencia['nombreArchivo'] . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($rutaCompleta));
            
            // Leer y enviar archivo
            readfile($rutaCompleta);
            
        } catch (Exception $e) {
            header('HTTP/1.0 500 Internal Server Error');
            echo 'Error al descargar archivo: ' . $e->getMessage();
        }
    }
    
    public function getLog() {
        try {
            $page = intval($_GET['page'] ?? 1);
            $perPage = 20;
            $offset = ($page - 1) * $perPage;
            
            // Aplicar filtros
            $where = [];
            if (!empty($_GET['fechaDesde'])) {
                $where['fecha[>=]'] = $_GET['fechaDesde'] . ' 00:00:00';
            }
            if (!empty($_GET['fechaHasta'])) {
                $where['fecha[<=]'] = $_GET['fechaHasta'] . ' 23:59:59';
            }
            if (!empty($_GET['tipoAccion'])) {
                $where['accion'] = $_GET['tipoAccion'];
            }
            
            // Contar total de registros
            $total = $this->db->count('evidencias_log', $where);
            
            // Obtener registros paginados
            $where['ORDER'] = ['fecha' => 'DESC'];
            $where['LIMIT'] = [$offset, $perPage];
            
            $entries = $this->db->select('evidencias_log', [
                'id',
                'fecha',
                'accion',
                'usuario',
                'ip',
                'denunciaId',
                'archivo',
                'detalles'
            ], $where);
            
            $totalPages = ceil($total / $perPage);
            
            return [
                'success' => true,
                'entries' => $entries,
                'pagination' => [
                    'current_page' => $page,
                    'total_pages' => $totalPages,
                    'per_page' => $perPage,
                    'total' => $total,
                    'from' => $offset + 1,
                    'to' => min($offset + $perPage, $total)
                ]
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error al obtener log: ' . $e->getMessage()];
        }
    }
    
    public function getLogDetails($id) {
        try {
            $details = $this->db->get('evidencias_log', '*', ['id' => $id]);
            
            if ($details) {
                return ['success' => true, 'details' => $details];
            } else {
                return ['success' => false, 'message' => 'Entrada de log no encontrada'];
            }
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error al obtener detalles: ' . $e->getMessage()];
        }
    }
    
    public function clearLog() {
        try {
            $resultado = $this->db->delete('evidencias_log', []);
            
            if ($resultado->rowCount() >= 0) {
                return ['success' => true, 'message' => 'Log limpiado correctamente'];
            } else {
                return ['success' => false, 'message' => 'No se pudo limpiar el log'];
            }
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error al limpiar log: ' . $e->getMessage()];
        }
    }
    
    private function registrarLog($accion, $detalles, $denunciaId = null, $archivo = null) {
        try {
            $this->db->insert('evidencias_log', [
                'fecha' => date('Y-m-d H:i:s'),
                'accion' => $accion,
                'usuario' => $_SESSION['usuario']['nombre'] ?? 'Sistema',
                'ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                'denunciaId' => $denunciaId,
                'archivo' => $archivo,
                'detalles' => $detalles
            ]);
        } catch (Exception $e) {
            // Log error but don't throw to avoid breaking main functionality
            error_log('Error al registrar log de evidencias: ' . $e->getMessage());
        }
    }
}
