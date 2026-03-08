<?php
require_once __DIR__ . '/../models/Denunciantes.php';

class DenunciantesController {
    public $model; // Cambiado a public para acceso desde vistas
    
    public function __construct() {
        $this->model = new Denunciantes();
    }
    
    public function index() {
        return $this->model->getAll();
    }
    
    /**
     * Obtiene denunciantes paginados
     */
    public function getPaginated($limit = 10, $offset = 0, $search = null) {
        return $this->model->getAllPaginated($limit, $offset, $search);
    }
    
    /**
     * Obtiene el total de denunciantes
     */
    public function getTotalCount($search = null) {
        return $this->model->getTotalCount($search);
    }
    
    public function get($cedula = null) {
        if ($cedula) {
            $denunciante = $this->model->getByCedula($cedula);
            return $denunciante;
        }
        return $this->model->getAll();
    }
    
    public function show($cedula) {
        $denunciante = $this->model->getByCedula($cedula);
        if (!$denunciante) {
            $error = "Denunciante no encontrado";
            include __DIR__ . '/../views/error.php';
            return;
        }
        include __DIR__ . '/../views/denunciante_detalle.php';
    }
    
    public function crear($data) {
        try {
            // Validaciones
            if (empty($data['cedula']) || empty($data['nombreCompleto'])) {
                throw new Exception("Cédula y nombre son requeridos");
            }
            
            // Verificar si ya existe
            if ($this->model->getByCedula($data['cedula'])) {
                throw new Exception("Ya existe un denunciante con esta cédula");
            }
            
            $id = $this->model->create($data);
            if ($id) {
                if (session_status() == PHP_SESSION_NONE) session_start();
                $_SESSION['success_message'] = "Denunciante registrado exitosamente";
                return $id;
            } else {
                throw new Exception("Error al registrar el denunciante");
            }
        } catch (Exception $e) {
            if (session_status() == PHP_SESSION_NONE) session_start();
            $_SESSION['error_message'] = $e->getMessage();
            return false;
        }
    }
    
    public function create($data) {
        return $this->crear($data);
    }
    
    public function actualizar($id, $data) {
        try {
            $result = $this->model->update($id, $data);
            if ($result) {
                if (session_status() == PHP_SESSION_NONE) session_start();
                $_SESSION['success_message'] = "Denunciante actualizado exitosamente";
                return true;
            } else {
                throw new Exception("Error al actualizar el denunciante");
            }
        } catch (Exception $e) {
            if (session_status() == PHP_SESSION_NONE) session_start();
            $_SESSION['error_message'] = $e->getMessage();
            return false;
        }
    }
    
    public function eliminar($id) {
        try {
            $result = $this->model->delete($id);
            if ($result) {
                if (session_status() == PHP_SESSION_NONE) session_start();
                $_SESSION['success_message'] = "Denunciante eliminado exitosamente";
                return true;
            } else {
                throw new Exception("Error al eliminar el denunciante");
            }
        } catch (Exception $e) {
            if (session_status() == PHP_SESSION_NONE) session_start();
            $_SESSION['error_message'] = $e->getMessage();
            return false;
        }
    }
    
    public function update($cedula, $data) {
        try {
            // Verificar que existe
            $denunciante = $this->model->getByCedula($cedula);
            if (!$denunciante) {
                throw new Exception("Denunciante no encontrado");
            }
            
            $result = $this->model->update($denunciante['idDenunciante'], $data);
            if ($result) {
                if (session_status() == PHP_SESSION_NONE) session_start();
                $_SESSION['success_message'] = "Denunciante actualizado exitosamente";
                return true;
            } else {
                throw new Exception("Error al actualizar el denunciante");
            }
        } catch (Exception $e) {
            if (session_status() == PHP_SESSION_NONE) session_start();
            $_SESSION['error_message'] = $e->getMessage();
            return false;
        }
    }
    
    public function delete($cedula) {
        try {
            // Verificar que existe
            $denunciante = $this->model->getByCedula($cedula);
            if (!$denunciante) {
                throw new Exception("Denunciante no encontrado");
            }
            
            $result = $this->model->delete($denunciante['idDenunciante']);
            if ($result) {
                if (session_status() == PHP_SESSION_NONE) session_start();
                $_SESSION['success_message'] = "Denunciante eliminado exitosamente";
                return true;
            } else {
                throw new Exception("Error al eliminar el denunciante");
            }
        } catch (Exception $e) {
            if (session_status() == PHP_SESSION_NONE) session_start();
            $_SESSION['error_message'] = $e->getMessage();
            return false;
        }
    }
    
    public function buscar($termino) {
        return $this->model->buscar($termino);
    }
    
    public function cambiarEstado($cedula, $estado) {
        try {
            if (!in_array($estado, ['A', 'I'])) {
                throw new Exception("Estado inválido");
            }
            
            $denunciante = $this->model->getByCedula($cedula);
            if (!$denunciante) {
                throw new Exception("Denunciante no encontrado");
            }
            
            $result = $this->model->update($denunciante['idDenunciante'], ['estado' => $estado]);
            if ($result) {
                $mensaje = $estado == 'A' ? 'activado' : 'inactivado';
                if (session_status() == PHP_SESSION_NONE) session_start();
                $_SESSION['success_message'] = "Denunciante $mensaje exitosamente";
                return true;
            } else {
                throw new Exception("Error al cambiar el estado del denunciante");
            }
        } catch (Exception $e) {
            if (session_status() == PHP_SESSION_NONE) session_start();
            $_SESSION['error_message'] = $e->getMessage();
            return false;
        }
    }
    
    // Método para obtener denunciantes activos
    public function getActivos() {
        return $this->model->getActivos();
    }
    
    // Método para validar cédula ecuatoriana
    public function validarCedula($cedula) {
        if (strlen($cedula) != 10) {
            return false;
        }
        
        $digitos = str_split($cedula);
        $provincia = intval(substr($cedula, 0, 2));
        
        if ($provincia < 1 || $provincia > 24) {
            return false;
        }
        
        $tercerDigito = intval($digitos[2]);
        if ($tercerDigito > 5) {
            return false;
        }
        
        // Algoritmo de validación
        $coeficientes = [2, 1, 2, 1, 2, 1, 2, 1, 2];
        $suma = 0;
        
        for ($i = 0; $i < 9; $i++) {
            $valor = intval($digitos[$i]) * $coeficientes[$i];
            if ($valor > 9) {
                $valor -= 9;
            }
            $suma += $valor;
        }
        
        $verificador = $suma % 10;
        if ($verificador != 0) {
            $verificador = 10 - $verificador;
        }
        
        return $verificador == intval($digitos[9]);
    }
    
    // Método para procesar peticiones AJAX
    public function handleAjaxRequest() {
        // Verificar sesión
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['usuario'])) {
            echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
            return;
        }
        
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'crear':
                    echo json_encode(['success' => $this->create($_POST)]);
                    break;
                case 'editar':
                    echo json_encode(['success' => $this->update($_POST['cedula'], $_POST)]);
                    break;
                case 'eliminar':
                    echo json_encode(['success' => $this->delete($_POST['cedula'])]);
                    break;
                case 'cambiar_estado':
                    echo json_encode(['success' => $this->cambiarEstado($_POST['cedula'], $_POST['estado'])]);
                    break;
                case 'buscar':
                    echo json_encode($this->buscar($_POST['termino']));
                    break;
                case 'validar_cedula':
                    echo json_encode(['valida' => $this->validarCedula($_POST['cedula'])]);
                    break;
                default:
                    echo json_encode(['error' => 'Acción no válida']);
            }
        }
    }

    /**
     * Exporta la lista de denunciantes a PDF
     */
    public function exportarPDF($filtro = null) {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }

        // Verificar autenticación
        if (!isset($_SESSION['usuario'])) {
            http_response_code(401);
            echo json_encode(['error' => 'No autenticado']);
            return;
        }

        // Verificar permisos
        require_once __DIR__ . '/../utils/PermissionsHelper.php';
        if (!PermissionsHelper::can('reportes', 'leer')) {
            http_response_code(403);
            echo json_encode(['error' => 'Sin permisos para exportar reportes']);
            return;
        }

        // Obtener denunciantes
        $denunciantes = $filtro ? $this->model->buscarPorTermino($filtro) : $this->model->getAll();

        // Configurar Dompdf
        require_once __DIR__ . '/../vendor/autoload.php';
        
        $options = new \Dompdf\Options();
        $options->set('defaultFont', 'Arial');
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('tempDir', sys_get_temp_dir());

        $dompdf = new \Dompdf\Dompdf($options);

        // Generar HTML del PDF
        $html = $this->generarHTMLDenunciantes($denunciantes, $filtro);
        
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        // Nombre del archivo
        $nombreArchivo = 'lista_denunciantes_' . date('Y-m-d_H-i-s') . '.pdf';
        
        // Enviar PDF como descarga
        $dompdf->stream($nombreArchivo, [
            'Attachment' => 1,
            'compress' => 1
        ]);
        exit;
    }

    /**
     * Genera el HTML para el PDF de denunciantes
     */
    private function generarHTMLDenunciantes($denunciantes, $filtro = null) {
        ob_start();
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <style>
                body {
                    font-family: Arial, sans-serif;
                    font-size: 12px;
                    line-height: 1.4;
                    color: #333;
                    margin: 20px;
                }
                
                .header {
                    text-align: center;
                    margin-bottom: 30px;
                    border-bottom: 2px solid #2c5530;
                    padding-bottom: 15px;
                }
                
                .header h1 {
                    color: #2c5530;
                    font-size: 22px;
                    margin: 0 0 5px 0;
                    font-weight: bold;
                }
                
                .header h2 {
                    color: #666;
                    font-size: 16px;
                    margin: 0;
                    font-weight: normal;
                }
                
                .info-section {
                    background-color: #f8f9fa;
                    padding: 15px;
                    border-radius: 8px;
                    margin-bottom: 20px;
                    border-left: 4px solid #2c5530;
                }
                
                .info-row {
                    display: inline-block;
                    width: 48%;
                    margin-bottom: 5px;
                }
                
                .info-label {
                    font-weight: bold;
                    color: #2c5530;
                }
                
                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-top: 10px;
                    font-size: 11px;
                }
                
                th {
                    background-color: #2c5530;
                    color: white;
                    padding: 12px 8px;
                    text-align: left;
                    font-weight: bold;
                    border: 1px solid #ddd;
                }
                
                td {
                    padding: 10px 8px;
                    border: 1px solid #ddd;
                    vertical-align: top;
                }
                
                tr:nth-child(even) {
                    background-color: #f8f9fa;
                }
                
                tr:hover {
                    background-color: #e8f5e8;
                }
                
                .cedula {
                    font-weight: bold;
                    color: #2c5530;
                }
                
                .estado-activo {
                    color: #28a745;
                    font-weight: bold;
                }
                
                .estado-inactivo {
                    color: #dc3545;
                    font-weight: bold;
                }
                
                .no-data {
                    text-align: center;
                    padding: 50px 20px;
                    color: #666;
                    background-color: #f8f9fa;
                    border-radius: 8px;
                    margin: 20px 0;
                }
                
                .no-data h3 {
                    color: #2c5530;
                    margin-bottom: 10px;
                }
                
                .footer {
                    text-align: center;
                    margin-top: 30px;
                    padding-top: 20px;
                    border-top: 1px solid #ddd;
                    font-size: 10px;
                    color: #666;
                }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>📋 Lista de Denunciantes</h1>
                <h2>Sistema de Gestión de Incidencias Ambientales</h2>
            </div>

            <div class="info-section">
                <div class="info-row">
                    <span class="info-label">📅 Fecha de generación:</span> <?php echo date('d/m/Y H:i:s'); ?>
                </div>
                <div class="info-row">
                    <span class="info-label">👤 Usuario:</span> <?php echo $_SESSION['usuario']['nombreUsuario'] ?? 'Sistema'; ?>
                </div>
                <div class="info-row">
                    <span class="info-label">🔍 Filtro aplicado:</span> <?php echo $filtro ? htmlspecialchars($filtro) : 'Ninguno'; ?>
                </div>
                <div class="info-row">
                    <span class="info-label">📊 Total registros:</span> <?php echo count($denunciantes); ?>
                </div>
            </div>

            <?php if (!empty($denunciantes)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Cédula</th>
                            <th>Nombre Completo</th>
                            <th>Correo Electrónico</th>
                            <th>Celular</th>
                            <th>Dirección</th>
                            <th>Estado</th>
                            <th>Fecha Registro</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($denunciantes as $denunciante): ?>
                            <tr>
                                <td class="cedula"><?php echo htmlspecialchars($denunciante['cedula']); ?></td>
                                <td><?php echo htmlspecialchars($denunciante['nombreCompleto']); ?></td>
                                <td><?php echo htmlspecialchars($denunciante['correo']); ?></td>
                                <td><?php echo htmlspecialchars($denunciante['numeroCelular']); ?></td>
                                <td><?php echo htmlspecialchars($denunciante['direccion']); ?></td>
                                <td class="<?php echo $denunciante['estado'] === 'activo' ? 'estado-activo' : 'estado-inactivo'; ?>">
                                    <?php echo ucfirst($denunciante['estado']); ?>
                                </td>
                                <td><?php echo date('d/m/Y H:i', strtotime($denunciante['fechaRegistro'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <h3>📋 No se encontraron denunciantes</h3>
                    <?php if ($filtro): ?>
                        <p>No hay denunciantes que coincidan con el filtro "<?php echo htmlspecialchars($filtro); ?>"</p>
                    <?php else: ?>
                        <p>No hay denunciantes registrados en el sistema</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="footer">
                <p>👥 Sistema de Gestión de Incidencias Ambientales | Lista de denunciantes generada automáticamente el <?php echo date('d/m/Y H:i:s'); ?></p>
            </div>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }
}

// Código de registro de denuncias (mantenemos compatibilidad)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['action'])) {
    require_once __DIR__ . '/../models/Denuncias.php';
    require_once __DIR__ . '/../models/Evidencias.php';
    
    $success = false;
    $trackingCode = '';
    $errorMsg = '';
    $denunciantesModel = new Denunciantes();
    $denunciasModel = new Denuncias();
    $evidenciasModel = new Evidencias();

    // 1. Registrar denunciante solo si no existe
    $denunciante = [
        'nombreCompleto' => $_POST['nombreCompleto'] ?? '',
        'cedula' => $_POST['cedula'] ?? '',
        'correo' => $_POST['correo'] ?? '',
        'numeroCelular' => $_POST['numeroCelular'] ?? '',
        'direccion' => $_POST['direccion'] ?? ''
    ];
    $existeDenunciante = $denunciantesModel->getByCedula($denunciante['cedula']);
    if ($existeDenunciante && isset($existeDenunciante['idDenunciante'])) {
        $idDenunciante = $existeDenunciante['idDenunciante'];
    } else {
        $denunciantesModel->create($denunciante);
        $idDenunciante = $denunciantesModel->getLastId();
    }

    // 2. Registrar denuncia (sin código de seguimiento)
    $denuncia = [
        'idDenunciante' => $idDenunciante,
        'titulo' => $_POST['titulo'] ?? '',
        'descripcion' => $_POST['descripcion'] ?? '',
        'idSubcategoria' => $_POST['idSubcategoria'] ?? '',
        'lugarDescripcion' => $_POST['lugarDescripcion'] ?? '',
        'latitud' => $_POST['latitud'] ?? '',
        'longitud' => $_POST['longitud'] ?? '',
        'fechaPresentacion' => date('Y-m-d H:i:s')
    ];
    $denunciasModel->create($denuncia);
    $idDenuncia = $denunciasModel->getLastId();

    // 3. Generar código de seguimiento con el idDenuncia real
    $trackingCode = 'DEN-' . str_pad($idDenuncia, 8, '0', STR_PAD_LEFT);
    // Guardar el código en la denuncia
    $denunciasModel->update($idDenuncia, ['codigoSeguimiento' => $trackingCode]);

    // Guardar evidencias usando la función mysqli
    require_once __DIR__ . '/RegistrarEvidenciasController.php';
    $uploadDir = __DIR__ . '/../public/IMG/evidencias/';
    $files = [
        'imagenes' => $_FILES['imagenes'] ?? $_FILES['imageInput'] ?? null,
        'video' => $_FILES['video'] ?? $_FILES['videoInput'] ?? null
    ];
    list($evidenciasSuccess, $evidenciasErrors) = registrarEvidencia($trackingCode, $files, $uploadDir);
    if (!$evidenciasSuccess && !empty($evidenciasErrors)) {
        $errorMsg .= '<br>' . implode('<br>', $evidenciasErrors);
    }

    if ($idDenunciante && $idDenuncia) {
        $success = true;
    } else {
        $errorMsg = 'Error al registrar la denuncia. Intente nuevamente.';
    }

    // Redirigir a la vista con los mensajes
    $params = http_build_query([
        'success' => $success,
        'codigo' => $trackingCode,
        'error' => $errorMsg
    ]);
    header('Location: /Integrador/views/registrar_denuncias.php?' . $params);
    exit;
}

// Manejar peticiones POST para exportar PDF
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'exportarPDF') {
    $controller = new DenunciantesController();
    $filtro = $_POST['filtro'] ?? null;
    $controller->exportarPDF($filtro);
}