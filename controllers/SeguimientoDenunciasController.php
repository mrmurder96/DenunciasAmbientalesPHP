<?php
require_once __DIR__ . '/../models/SeguimientoDenuncias.php';
require_once __DIR__ . '/NotificacionesController.php';

class SeguimientoDenunciasController {
    private $model;
    private $notificaciones;
    
    public function __construct() { 
        $this->model = new SeguimientoDenuncias(); 
        $this->notificaciones = new NotificacionesController();
    }
    
    public function index() { 
        return $this->model->getAll(); 
    }
    
    public function show($id) { 
        return $this->model->getById($id); 
    }
    
    public function getSeguimientosByDenuncia($idDenuncia) { 
        return $this->model->getByDenuncia($idDenuncia); 
    }
    
    /**
     * Crear seguimiento con notificación automática
     */
    public function crear($data) { 
        $resultado = $this->model->create($data);
        
        // Si se creó exitosamente, actualizar el estado de la denuncia y enviar notificaciones
        if ($resultado && isset($data['idDenuncia']) && isset($data['nuevoEstado'])) {
            // Actualizar el estado en la tabla denuncias
            $this->model->actualizarEstadoDenuncia($data['idDenuncia'], $data['nuevoEstado']);
            
            // Enviar notificaciones
            $this->notificaciones->notificarCambioSeguimiento($resultado, $data['idDenuncia']);
        }
        
        return $resultado; 
    }
    
    /**
     * Editar seguimiento con notificación automática
     */
    public function editar($id, $data) { 
        $seguimiento = $this->model->getById($id);
        $resultado = $this->model->update($id, $data);
        
        // Si se actualizó exitosamente, actualizar el estado de la denuncia y enviar notificaciones
        if ($resultado && $seguimiento && isset($seguimiento['idDenuncia']) && isset($data['nuevoEstado'])) {
            // Actualizar el estado en la tabla denuncias
            $this->model->actualizarEstadoDenuncia($seguimiento['idDenuncia'], $data['nuevoEstado']);
            
            // Enviar notificaciones
            $this->notificaciones->notificarCambioSeguimiento($id, $seguimiento['idDenuncia']);
        }
        
        return $resultado; 
    }
    
    public function eliminar($id) { 
        return $this->model->delete($id); 
    }
    
    // Alias methods
    public function store($data) { 
        return $this->crear($data); 
    }
    
    public function update($id, $data) { 
        return $this->editar($id, $data); 
    }
    
    public function destroy($id) { 
        return $this->model->delete($id); 
    }
}
?>
