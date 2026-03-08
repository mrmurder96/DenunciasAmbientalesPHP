<?php
require_once __DIR__ . '/../models/Denuncias.php';
require_once __DIR__ . '/../models/SeguimientoDenuncias.php';
require_once __DIR__ . '/../models/Evidencias.php';

// Manejar consultas AJAX directamente
if (isset($_GET['codigo'])) {
    $controller = new DenunciasConsultaController();
    $codigo = $_GET['codigo'];
    $resultado = $controller->consultarPorCodigo($codigo);
    
    header('Content-Type: application/json');
    echo json_encode($resultado);
    exit;
}

class DenunciasConsultaController {
    private $denunciasModel;
    private $seguimientoModel;
    private $evidenciasModel;
    
    public function __construct() {
        $this->denunciasModel = new Denuncias();
        $this->seguimientoModel = new SeguimientoDenuncias();
        $this->evidenciasModel = new Evidencias();
    }
    
    public function listar() {
        return $this->denunciasModel->getAll();
    }
    
    public function getPaginated($limit = 10, $offset = 0, $search = null, $usuarioId = null) {
        return $this->denunciasModel->getAllPaginated($limit, $offset, $search);
    }
    
    public function getTotalCount($search = null, $usuarioId = null) {
        return $this->denunciasModel->getTotalCount($search);
    }
    
    public function consultarPorCodigo($codigo) {
        try {
            // Limpiar el código
            $codigo = trim(strtoupper($codigo));
            
            if (empty($codigo)) {
                return [
                    'success' => false,
                    'message' => 'Código de seguimiento requerido'
                ];
            }
            
            // Obtener la denuncia por código
            $denuncia = $this->denunciasModel->getByTrackingCode($codigo);
            
            if (!$denuncia) {
                return [
                    'success' => false,
                    'message' => 'No se encontró una denuncia con el código proporcionado'
                ];
            }
            
            // Obtener seguimientos
            $seguimientos = $this->seguimientoModel->getByDenuncia($denuncia['idDenuncia']);
            $denuncia['seguimientos'] = $seguimientos;
            
            // Obtener evidencias (solo información pública, no rutas completas por seguridad)
            $evidencias = $this->evidenciasModel->getByDenunciaId($denuncia['idDenuncia']);
            $evidenciasPublicas = [];
            foreach ($evidencias as $evidencia) {
                $evidenciasPublicas[] = [
                    'id' => $evidencia['idEvidencia'],
                    'nombre' => $evidencia['nombreArchivo'],
                    'tipo' => $evidencia['tipoArchivo'],
                    'fecha' => $evidencia['fechaSubida'],
                    'descripcion' => $evidencia['descripcion'] ?? ''
                ];
            }
            $denuncia['evidencias'] = $evidenciasPublicas;

            // Mostrar Denunciante y Entidad Encargada correctamente
            $denuncia['denunciante'] = $denuncia['nombreCompleto'] ?? 'N/A';
            $denuncia['entidadEncargada'] = $denuncia['entidadEncargada'] ?? ($denuncia['responsableNombres'] ?? 'N/A');

            // Obtener estadísticas de la denuncia
            $denuncia['estadisticas'] = [
                'totalSeguimientos' => count($seguimientos),
                'totalEvidencias' => count($evidencias),
                'ultimaActualizacion' => !empty($seguimientos) ? $seguimientos[0]['fechaActualizacion'] : $denuncia['fechaPresentacion']
            ];
            
            return [
                'success' => true,
                'denuncia' => $denuncia
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error del servidor: ' . $e->getMessage()
            ];
        }
    }
}
?>
