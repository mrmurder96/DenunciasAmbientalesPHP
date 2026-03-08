<?php
require_once __DIR__ . '/../models/Denuncias.php';
require_once __DIR__ . '/../models/Denunciantes.php';
require_once __DIR__ . '/../models/Evidencias.php';
require_once __DIR__ . '/../models/CategoriasDenuncias.php';
require_once __DIR__ . '/../models/SubcategoriasDenuncias.php';

class DenunciasController {
    private $denunciasModel;
    private $denunciantesModel;
    private $evidenciasModel;
    private $categoriasModel;
    private $subcategoriasModel;
    private $correoController;
    private $conn;
    
    public function __construct() {
        $this->denunciasModel = new Denuncias();
        $this->denunciantesModel = new Denunciantes();
        $this->evidenciasModel = new Evidencias();
        $this->categoriasModel = new CategoriasDenuncias();
        $this->subcategoriasModel = new SubcategoriasDenuncias();
        
        // Inicializar correo controller solo cuando sea necesario
        $this->correoController = null;
        
        // Conexión MySQL para evidencias
        $this->conn = new mysqli('localhost', 'root', '', 'basedatosdenunciasambientales');
        if ($this->conn->connect_error) {
            throw new Exception('Error de conexión a la base de datos: ' . $this->conn->connect_error);
        }
    }
    
    public function __destruct() {
        if ($this->conn) {
            $this->conn->close();
        }
    }
    
    public function index() {
        return $this->denunciasModel->getAll();
    }
    
    public function getPaginated($limit = 10, $offset = 0, $search = null) {
        return $this->denunciasModel->getAllPaginated($limit, $offset, $search);
    }
    
    public function getTotalCount($search = null) {
        return $this->denunciasModel->getTotalCount($search);
    }
    
    public function show($id) {
        if (empty($id) || !is_numeric($id)) {
            return ['error' => 'ID inválido'];
        }
        return $this->denunciasModel->getById($id);
    }
    
    public function store($data) {
        try {
            // Validaciones básicas
            $validationResult = $this->validateDenunciaData($data);
            if (!$validationResult['valid']) {
                return ['error' => $validationResult['message']];
            }
            
            // 1. Registrar o obtener denunciante
            $idDenunciante = $this->processDenunciante($data);
            if (!$idDenunciante || !is_numeric($idDenunciante)) {
                return ['error' => 'Error al procesar datos del denunciante'];
            }
            
            // 2. Obtener entidad encargada automáticamente
            $idEntidadEncargada = $this->getEntidadEncargada($data['idSubcategoria']);
            
            // 3. Generar código de seguimiento único
            $trackingCode = $this->generateUniqueTrackingCode();
            
            // 4. Registrar denuncia
            $denunciaData = [
                'idDenunciante' => $idDenunciante,
                'codigoSeguimiento' => $trackingCode,
                'titulo' => trim($data['titulo']),
                'descripcion' => trim($data['descripcion']),
                'idSubcategoria' => intval($data['idSubcategoria']),
                'lugarDescripcion' => trim($data['lugarDescripcion'] ?? ''),
                'latitud' => !empty($data['latitud']) ? floatval($data['latitud']) : null,
                'longitud' => !empty($data['longitud']) ? floatval($data['longitud']) : null,
                'fechaPresentacion' => date('Y-m-d H:i:s'),
                'asignadoA' => $idEntidadEncargada,
                'estadoDenuncia' => 'Pendiente'
            ];
            
            $idDenuncia = $this->denunciasModel->create($denunciaData);
            if (!$idDenuncia) {
                return ['error' => 'Error al crear la denuncia'];
            }
            
            // 4. Procesar evidencias si existen
            $evidenciasResult = $this->processEvidencias($idDenuncia, $_FILES);
            
            // 5. Enviar correo de confirmación al denunciante
            $emailResult = $this->enviarCorreoConfirmacion($data, $trackingCode);
            
            return [
                'success' => true,
                'idDenuncia' => $idDenuncia,
                'codigoSeguimiento' => $trackingCode,
                'evidencias' => $evidenciasResult,
                'emailEnviado' => $emailResult['enviado'],
                'emailError' => $emailResult['error'] ?? null
            ];
            
        } catch (Exception $e) {
            error_log("Error in DenunciasController::store: " . $e->getMessage());
            return ['error' => 'Error interno del servidor'];
        }
    }
    
    public function update($id, $data) {
        if (empty($id) || !is_numeric($id)) {
            return ['error' => 'ID inválido'];
        }
        
        // Verificar que la denuncia existe
        $denuncia = $this->denunciasModel->getById($id);
        if (!$denuncia) {
            return ['error' => 'Denuncia no encontrada'];
        }
        
        $result = $this->denunciasModel->update($id, $data);
        return $result ? ['success' => true] : ['error' => 'Error al actualizar denuncia'];
    }
    
    public function destroy($id) {
        if (empty($id) || !is_numeric($id)) {
            return false;
        }
        
        // Soft delete - cambiar estado a inactivo en lugar de eliminar
        $result = $this->denunciasModel->update($id, ['estado' => 'I']);
        return $result !== false;
    }
    
    public function eliminar($id) {
        return $this->destroy($id);
    }
    
    private function validateDenunciaData($data) {
        $required = ['nombreCompleto', 'cedula', 'correo', 'titulo', 'descripcion', 'idSubcategoria'];
        
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return ['valid' => false, 'message' => "El campo $field es requerido"];
            }
        }
        
        // Validar correo
        if (!filter_var($data['correo'], FILTER_VALIDATE_EMAIL)) {
            return ['valid' => false, 'message' => 'Formato de correo inválido'];
        }
        
        // Validar cédula (10 dígitos)
        if (!preg_match('/^\d{10}$/', $data['cedula'])) {
            return ['valid' => false, 'message' => 'La cédula debe tener 10 dígitos'];
        }
        
        // Validar teléfono
        if (!empty($data['numeroCelular']) && !preg_match('/^\d{10}$/', $data['numeroCelular'])) {
            return ['valid' => false, 'message' => 'El número celular debe tener 10 dígitos'];
        }
        
        // Validar longitud de campos
        if (strlen($data['titulo']) > 100) {
            return ['valid' => false, 'message' => 'El título no puede exceder 100 caracteres'];
        }
        
        if (strlen($data['descripcion']) > 1000) {
            return ['valid' => false, 'message' => 'La descripción no puede exceder 1000 caracteres'];
        }
        
        return ['valid' => true];
    }
    
    /**
     * Obtener la entidad encargada basada en la subcategoría
     */
    private function getEntidadEncargada($idSubcategoria) {
        try {
            // Obtener la subcategoría con su categoría
            $subcategoria = $this->subcategoriasModel->getById($idSubcategoria);
            if (!$subcategoria || !isset($subcategoria['idCategoria'])) {
                error_log("Subcategoría no encontrada o sin categoría: " . $idSubcategoria);
                return null;
            }
            
            // Obtener la categoría con la entidad encargada
            $categoria = $this->categoriasModel->getById($subcategoria['idCategoria']);
            if (!$categoria || !isset($categoria['idEntidadEncargada'])) {
                error_log("Categoría no encontrada o sin entidad encargada: " . $subcategoria['idCategoria']);
                return null;
            }
            
            $idEntidad = $categoria['idEntidadEncargada'];
            error_log("Entidad encargada encontrada: " . $idEntidad . " para subcategoría: " . $idSubcategoria);
            return $idEntidad;
            
        } catch (Exception $e) {
            error_log("Error obteniendo entidad encargada: " . $e->getMessage());
            return null;
        }
    }
    
    private function processDenunciante($data) {
        $denuncianteData = [
            'nombreCompleto' => trim($data['nombreCompleto']),
            'cedula' => trim($data['cedula']),
            'correo' => trim($data['correo']),
            'numeroCelular' => trim($data['numeroCelular'] ?? ''),
            'direccion' => trim($data['direccion'] ?? '')
        ];
        
        error_log('DEBUG - Datos del denunciante a procesar: ' . json_encode($denuncianteData));
        
        // Verificar si el denunciante ya existe
        $existeDenunciante = $this->denunciantesModel->getByCedula($denuncianteData['cedula']);
        
        if ($existeDenunciante && isset($existeDenunciante['idDenunciante'])) {
            error_log('DEBUG - Denunciante existe con ID: ' . $existeDenunciante['idDenunciante']);
            // Actualizar datos si es necesario
            $this->denunciantesModel->update($existeDenunciante['idDenunciante'], $denuncianteData);
            return $existeDenunciante['idDenunciante'];
        } else {
            error_log('DEBUG - Creando nuevo denunciante');
            // Crear nuevo denunciante
            $idDenunciante = $this->denunciantesModel->create($denuncianteData);
            error_log('DEBUG - ID resultado de crear denunciante: ' . ($idDenunciante ?: 'FALSE'));
            return $idDenunciante ?: $this->denunciantesModel->getLastId();
        }
    }
    
    private function processEvidencias($idDenuncia, $files) {
        $results = [
            'guardadas' => 0,
            'errores' => []
        ];
        
        $evidenciaDir = __DIR__ . '/../public/IMG/evidencias/';
        $maxImageSize = 5 * 1024 * 1024; // 5MB
        $maxVideoSize = 50 * 1024 * 1024; // 50MB
        $allowedImageTypes = ['image/jpeg', 'image/png', 'image/gif'];
        $allowedVideoTypes = ['video/mp4', 'video/avi', 'video/mov'];
        
        // Crear directorio si no existe
        if (!is_dir($evidenciaDir)) {
            if (!mkdir($evidenciaDir, 0777, true)) {
                $results['errores'][] = 'No se pudo crear el directorio de evidencias';
                return $results;
            }
        }
        
            // Procesar imágenes
            if (!empty($files['imageInput']['name'])) {
                $imageCount = is_array($files['imageInput']['name']) ? count($files['imageInput']['name']) : 0;
                for ($i = 0; $i < min($imageCount, 3); $i++) {
                    if (!empty($files['imageInput']['tmp_name'][$i])) {
                        $result = $this->saveEvidence(
                            $idDenuncia,
                            $files['imageInput']['tmp_name'][$i],
                            $files['imageInput']['name'][$i],
                            $files['imageInput']['size'][$i],
                            'imagen',
                            $maxImageSize,
                            $allowedImageTypes,
                            $evidenciaDir
                        );
                        if ($result['success']) {
                            $results['guardadas']++;
                        } else {
                            $results['errores'][] = $result['error'];
                        }
                    }
                }
            }
        
        // Procesar video
        if (!empty($files['videoInput']['name'])) {
            $result = $this->saveEvidence(
                $idDenuncia,
                $files['videoInput']['tmp_name'],
                $files['videoInput']['name'],
                $files['videoInput']['size'],
                'video',
                $maxVideoSize,
                $allowedVideoTypes,
                $evidenciaDir
            );
            
            if ($result['success']) {
                $results['guardadas']++;
            } else {
                $results['errores'][] = $result['error'];
            }
        }
        
        return $results;
    }
    
    private function saveEvidence($idDenuncia, $tmpName, $fileName, $fileSize, $type, $maxSize, $allowedTypes, $evidenciaDir) {
        // Validar tamaño
        if ($fileSize > $maxSize) {
            return ['success' => false, 'error' => "El archivo $fileName supera el tamaño máximo permitido"];
        }
        
        // Validar tipo de archivo
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $tmpName);
        finfo_close($finfo);
        
        if (!in_array($mimeType, $allowedTypes)) {
            return ['success' => false, 'error' => "Tipo de archivo no permitido: $fileName"];
        }
        
        // Generar nombre único
        $extension = pathinfo($fileName, PATHINFO_EXTENSION);
        $newFileName = uniqid($type . '_') . '_' . time() . '.' . $extension;
        $targetPath = $evidenciaDir . $newFileName;
        
        // Mover archivo
        if (!move_uploaded_file($tmpName, $targetPath)) {
            return ['success' => false, 'error' => "Error al guardar el archivo $fileName"];
        }
        
        // Guardar en base de datos
        try {
            $stmt = $this->conn->prepare("INSERT INTO evidencias (idDenuncia, tipoEvidencia, rutaArchivo, fechaCarga, estado) VALUES (?, ?, ?, ?, ?)");
            if (!$stmt) {
                return ['success' => false, 'error' => 'Error en la consulta: ' . $this->conn->error];
            }
            
            $ruta = '/Integrador/public/IMG/evidencias/' . $newFileName;
            $fecha = date('Y-m-d H:i:s');
            $estado = 'A';
            
            $stmt->bind_param("issss", $idDenuncia, $type, $ruta, $fecha, $estado);
            
            if ($stmt->execute()) {
                $stmt->close();
                return ['success' => true, 'fileName' => $newFileName];
            } else {
                $stmt->close();
                // Eliminar archivo si no se pudo guardar en BD
                unlink($targetPath);
                return ['success' => false, 'error' => 'Error al guardar en base de datos'];
            }
            
        } catch (Exception $e) {
            // Eliminar archivo si hubo error
            if (file_exists($targetPath)) {
                unlink($targetPath);
            }
            return ['success' => false, 'error' => 'Error interno: ' . $e->getMessage()];
        }
    }
    
    public function changeStatus($idDenuncia, $nuevoEstado) {
        $estadosValidos = ['Pendiente', 'En Proceso', 'Resuelto', 'Cerrado', 'Rechazado'];
        
        if (!in_array($nuevoEstado, $estadosValidos)) {
            return ['error' => 'Estado no válido'];
        }
        
        $result = $this->denunciasModel->update($idDenuncia, ['estadoDenuncia' => $nuevoEstado]);
        return $result ? ['success' => true] : ['error' => 'Error al cambiar estado'];
    }
    
    public function editar($id, $data) {
        return $this->update($id, $data);
    }
    
    public function crear($data) {
        return $this->store($data);
    }
    
    private function generateUniqueTrackingCode() {
        $attempts = 0;
        $maxAttempts = 10;
        
        do {
            // Generar código con formato: DEN-YYYYMMDDHHMMSS-RAND
            $timestamp = date('YmdHis');
            $random = str_pad(mt_rand(1000, 9999), 4, '0', STR_PAD_LEFT);
            $trackingCode = "DEN-{$timestamp}-{$random}";
            
            // Verificar si ya existe usando MySQLi directamente
            $mysqli = new mysqli('localhost', 'root', '', 'basedatosdenunciasambientales');
            if ($mysqli->connect_error) {
                throw new Exception('Error de conexión: ' . $mysqli->connect_error);
            }
            
            $stmt = $mysqli->prepare("SELECT idDenuncia FROM denuncias WHERE codigoSeguimiento = ?");
            $stmt->bind_param("s", $trackingCode);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $exists = $result->num_rows > 0;
            $stmt->close();
            $mysqli->close();
            
            if (!$exists) {
                return $trackingCode;
            }
            
            $attempts++;
            usleep(10000); // Esperar 10ms para cambiar el timestamp
            
        } while ($attempts < $maxAttempts);
        
        // Fallback con microtimestamp para garantizar unicidad
        return "DEN-" . date('YmdHis') . "-" . substr(microtime(true) * 10000, -4) . "-" . mt_rand(100, 999);
    }
    
    /**
     * Enviar correo de confirmación al denunciante
     */
    private function enviarCorreoConfirmacion($denunciaData, $trackingCode) {
        try {
            // Verificar que hay correo para enviar
            if (empty($denunciaData['correo'])) {
                return ['enviado' => false, 'error' => 'Sin correo proporcionado'];
            }
            
            $correo = trim($denunciaData['correo']);
            $nombre = trim($denunciaData['nombreCompleto']);
            $titulo = trim($denunciaData['titulo']);
            
            // Validar formato de correo
            if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                return ['enviado' => false, 'error' => 'Formato de correo inválido'];
            }
            
            // Inicializar controlador de correo solo cuando sea necesario
            if ($this->correoController === null) {
                require_once __DIR__ . '/CorreoController.php';
                $this->correoController = new CorreoController();
            }
            
            $subject = "Confirmación de Denuncia - Código: $trackingCode";
            $html = $this->getPlantillaConfirmacionDenuncia($nombre, $titulo, $trackingCode);
            
            $emailEnviado = $this->correoController->sendEmail($correo, $subject, $html);
            
            return [
                'enviado' => $emailEnviado,
                'error' => $emailEnviado ? null : 'Error al enviar el correo'
            ];
            
        } catch (Exception $e) {
            error_log("Error enviando correo de confirmación: " . $e->getMessage());
            return ['enviado' => false, 'error' => 'Error interno del servidor'];
        }
    }
    
    /**
     * Plantilla HTML para correo de confirmación de denuncia
     */
    private function getPlantillaConfirmacionDenuncia($nombre, $titulo, $trackingCode) {
        $sistema = 'SIGMAEC';
        $anio = date('Y');
        $fecha = date('d/m/Y H:i');
        
        return <<<HTML
        <div style="background:#f8f9fa;padding:0;margin:0;font-family:Segoe UI,Tahoma,Geneva,Verdana,sans-serif;">
          <table style="max-width:600px;margin:40px auto;background:#fff;border-radius:12px;box-shadow:0 4px 16px rgba(0,33,0,0.11);overflow:hidden;">
            <tr>
              <td style="background:#427a35;padding:24px;text-align:center;">
                <h2 style="color:#fff;margin:0;font-size:1.5em;">$sistema</h2>
                <p style="color:#e8f5e8;margin:8px 0 0 0;">Sistema de Gestión de Denuncias Ambientales</p>
              </td>
            </tr>
            <tr>
              <td style="padding:32px 24px 24px 24px;">
                <h3 style="color:#316428;margin-top:0;">¡Denuncia Registrada Exitosamente!</h3>
                <div style="font-size:1em;color:#214e1b;line-height:1.6;">
                  <p>Estimado/a <b>$nombre</b>,</p>
                  <p>Su denuncia ambiental ha sido registrada correctamente en nuestro sistema. A continuación los detalles:</p>
                  
                  <div style="background:#f8f9fa;padding:20px;border-radius:8px;margin:24px 0;">
                    <p style="margin:0 0 12px 0;"><b>Código de Seguimiento:</b></p>
                    <p style="font-size:1.2em;color:#427a35;font-weight:bold;margin:0 0 16px 0;font-family:monospace;">$trackingCode</p>
                    <p style="margin:0 0 8px 0;"><b>Título:</b> $titulo</p>
                    <p style="margin:0;"><b>Fecha de Registro:</b> $fecha</p>
                  </div>
                  
                  <p><b>¿Qué sigue ahora?</b></p>
                  <ul style="padding-left:20px;">
                    <li>Su denuncia será revisada por nuestro equipo técnico</li>
                    <li>Será asignada a la entidad competente para su seguimiento</li>
                    <li>Recibirá notificaciones sobre el progreso de su caso</li>
                    <li>Puede consultar el estado usando su código de seguimiento</li>
                  </ul>
                  
                  <p style="margin-top:24px;"><b>Importante:</b> Guarde este código de seguimiento para futuras consultas. Le permitirá verificar el estado y progreso de su denuncia en cualquier momento.</p>
                </div>
              </td>
            </tr>
            <tr>
              <td style="background:#f8f9fa;color:#888;font-size:0.9em;padding:16px;text-align:center;">
                SIGMAEC - Sistema de Gestión Ambiental &copy; $anio<br>
                <small>Este es un mensaje automático, no responda a este correo.</small>
              </td>
            </tr>
          </table>
        </div>
        HTML;
    }
}

// Procesar solicitudes directas de ambas vistas de registro
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST) && 
    (strpos($_SERVER['HTTP_REFERER'] ?? '', 'registrar_denuncias.php') !== false || 
     strpos($_SERVER['HTTP_REFERER'] ?? '', 'denuncia_main.php') !== false ||
     strpos($_SERVER['REQUEST_URI'] ?? '', 'registrar_denuncias.php') !== false ||
     strpos($_SERVER['REQUEST_URI'] ?? '', 'denuncia_main.php') !== false)) {
    try {
        $controller = new DenunciasController();
        $result = $controller->store($_POST);
        
        // Determinar a qué vista redirigir basado en el referer
        $redirectView = 'registrar_denuncias.php';
        if (strpos($_SERVER['HTTP_REFERER'] ?? '', 'denuncia_main.php') !== false) {
            $redirectView = 'denuncia_main.php';
        }
        
        $params = http_build_query([
            'success' => isset($result['success']) ? 1 : 0,
            'codigo' => $result['codigoSeguimiento'] ?? '',
            'error' => $result['error'] ?? ''
        ]);
        
        header('Location: /Integrador/views/' . $redirectView . '?' . $params);
        exit;
        
    } catch (Exception $e) {
        error_log("Error in direct processing: " . $e->getMessage());
        header('Location: /Integrador/views/registrar_denuncias.php?error=' . urlencode('Error interno del servidor'));
        exit;
    }
}
