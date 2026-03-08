<?php
session_start();
require_once __DIR__ . '/../utils/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller = new RegistrarEvidenciasController();
    $result = $controller->subirEvidencias();
    
    header('Content-Type: application/json');
    echo json_encode($result);
    exit;
}

class RegistrarEvidenciasController {
    private $db;
    private $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'application/pdf' => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'video/mp4' => 'mp4',
        'video/avi' => 'avi'
    ];
    private $maxFileSize = 10485760; // 10MB
    
    public function __construct() {
        global $db;
        $this->db = $db;
    }
    
    public function subirEvidencias() {
        try {
            // Verificar autenticación
            if (!isset($_SESSION['usuario_id'])) {
                return ['success' => false, 'message' => 'Usuario no autenticado'];
            }
            
            // Validar datos
            $denunciaId = intval($_POST['denuncia_id'] ?? 0);
            $descripcion = trim($_POST['descripcion'] ?? '');
            
            if ($denunciaId <= 0) {
                return ['success' => false, 'message' => 'ID de denuncia inválido'];
            }
            
            // Verificar que la denuncia existe
            $denuncia = $this->db->get('denuncias', 'id', ['id' => $denunciaId]);
            if (!$denuncia) {
                return ['success' => false, 'message' => 'Denuncia no encontrada'];
            }
            
            // Verificar archivos
            if (!isset($_FILES['evidencias']) || empty($_FILES['evidencias']['name'][0])) {
                return ['success' => false, 'message' => 'No se seleccionaron archivos'];
            }
            
            $files = $_FILES['evidencias'];
            $uploadedFiles = [];
            $errors = [];
            
            // Crear directorio si no existe
            $uploadDir = __DIR__ . '/../public/IMG/evidencias/';
            if (!is_dir($uploadDir)) {
                if (!mkdir($uploadDir, 0755, true)) {
                    return ['success' => false, 'message' => 'No se pudo crear el directorio de evidencias'];
                }
            }
            
            // Procesar cada archivo
            for ($i = 0; $i < count($files['name']); $i++) {
                if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                    $errors[] = "Error en archivo {$files['name'][$i]}: " . $this->getUploadError($files['error'][$i]);
                    continue;
                }
                
                $fileName = $files['name'][$i];
                $fileType = $files['type'][$i];
                $fileSize = $files['size'][$i];
                $fileTmpName = $files['tmp_name'][$i];
                
                // Validaciones
                if (!isset($this->allowedTypes[$fileType])) {
                    $errors[] = "Tipo de archivo no permitido: {$fileName}";
                    continue;
                }
                
                if ($fileSize > $this->maxFileSize) {
                    $errors[] = "Archivo demasiado grande: {$fileName}";
                    continue;
                }
                
                // Generar nombre único
                $extension = $this->allowedTypes[$fileType];
                $uniqueName = uniqid() . '_' . time() . '.' . $extension;
                $uploadPath = $uploadDir . $uniqueName;
                $relativePath = 'public/IMG/evidencias/' . $uniqueName;
                
                // Mover archivo
                if (move_uploaded_file($fileTmpName, $uploadPath)) {
                    // Guardar en base de datos
                    try {
                        $this->db->insert('evidencias', [
                            'denuncia_id' => $denunciaId,
                            'nombreArchivo' => $fileName,
                            'rutaArchivo' => $relativePath,
                            'tipoArchivo' => $fileType,
                            'tamanoArchivo' => $fileSize,
                            'fechaSubida' => date('Y-m-d H:i:s'),
                            'descripcion' => $descripcion,
                            'usuario_id' => $_SESSION['usuario_id']
                        ]);
                        
                        $uploadedFiles[] = $fileName;
                        
                        // Registrar en log
                        $this->registrarLog('UPLOAD', "Evidencia subida: {$fileName}", $denunciaId, $fileName);
                        
                    } catch (Exception $e) {
                        // Si falla la inserción en BD, eliminar archivo
                        if (file_exists($uploadPath)) {
                            unlink($uploadPath);
                        }
                        $errors[] = "Error al guardar {$fileName} en base de datos: " . $e->getMessage();
                    }
                } else {
                    $errors[] = "Error al subir archivo: {$fileName}";
                }
            }
            
            // Preparar respuesta
            if (empty($uploadedFiles) && !empty($errors)) {
                return [
                    'success' => false,
                    'message' => 'No se pudo subir ningún archivo',
                    'errors' => $errors
                ];
            } elseif (!empty($errors)) {
                return [
                    'success' => true,
                    'message' => 'Algunos archivos se subieron correctamente',
                    'uploaded' => $uploadedFiles,
                    'errors' => $errors
                ];
            } else {
                return [
                    'success' => true,
                    'message' => 'Todas las evidencias se subieron correctamente',
                    'uploaded' => $uploadedFiles
                ];
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error del servidor: ' . $e->getMessage()
            ];
        }
    }
    
    private function getUploadError($code) {
        switch ($code) {
            case UPLOAD_ERR_INI_SIZE:
                return 'El archivo excede el tamaño máximo permitido por el servidor';
            case UPLOAD_ERR_FORM_SIZE:
                return 'El archivo excede el tamaño máximo permitido por el formulario';
            case UPLOAD_ERR_PARTIAL:
                return 'El archivo se subió parcialmente';
            case UPLOAD_ERR_NO_FILE:
                return 'No se subió ningún archivo';
            case UPLOAD_ERR_NO_TMP_DIR:
                return 'Falta el directorio temporal';
            case UPLOAD_ERR_CANT_WRITE:
                return 'Error al escribir el archivo en disco';
            case UPLOAD_ERR_EXTENSION:
                return 'Una extensión PHP detuvo la subida del archivo';
            default:
                return 'Error desconocido';
        }
    }
    
    private function registrarLog($accion, $detalles, $denunciaId = null, $archivo = null) {
        try {
            $this->db->insert('evidencias_log', [
                'fecha' => date('Y-m-d H:i:s'),
                'accion' => $accion,
                'usuario' => $_SESSION['usuario']['nombre'] ?? 'Usuario',
                'ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                'denunciaId' => $denunciaId,
                'archivo' => $archivo,
                'detalles' => $detalles
            ]);
        } catch (Exception $e) {
            error_log('Error al registrar log de evidencias: ' . $e->getMessage());
        }
    }
}