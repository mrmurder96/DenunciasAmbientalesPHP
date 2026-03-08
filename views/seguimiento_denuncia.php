<?php
// Vista CRUD de Seguimiento de Denuncias
// Requiere controlador y modelo SeguimientoDenuncias

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__) . '/');
}

$pageTitle = 'Seguimiento de Denuncias';
require_once BASE_PATH . 'controllers/SeguimientoDenunciasController.php';
require_once BASE_PATH . 'controllers/DenunciasController.php';
require_once BASE_PATH . 'models/Evidencias.php';

// Paginación para la vista principal
require_once BASE_PATH . 'utils/PaginationHelper.php';

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$itemsPerPage = 12; // 12 tarjetas por página para una buena visualización

$controller = new SeguimientoDenunciasController();
$denunciasController = new DenunciasController();
$evidenciasModel = new Evidencias();

$usuario = isset($_SESSION['usuario']) ? $_SESSION['usuario'] : null;
if (!$usuario) {
    header('Location: login.php');
    exit;
}

// Manejo de AJAX para obtener evidencias
if (isset($_GET['action']) && $_GET['action'] === 'get_evidencias' && isset($_GET['id_denuncia'])) {
    $idDenuncia = intval($_GET['id_denuncia']);
    $evidencias = $evidenciasModel->getByDenunciaId($idDenuncia);
    
    header('Content-Type: application/json');
    echo json_encode($evidencias);
    exit;
}

// Obtener ID de denuncia si viene por parámetro
$idDenuncia = isset($_GET['id']) ? intval($_GET['id']) : (isset($_POST['id_denuncia']) ? intval($_POST['id_denuncia']) : null);
$denuncia = null;
if ($idDenuncia) {
    $denuncia = $denunciasController->show($idDenuncia);
}

// Si no hay denuncia específica, mostrar lista paginada para seleccionar
$denunciasDisponibles = [];
$totalItems = 0;
$pagination = null;

if (!$idDenuncia) {
    // Obtener solo denuncias activas con paginación
    $totalItems = $denunciasController->getTotalCount($search);
    $pagination = PaginationHelper::paginate($totalItems, $page, $itemsPerPage);
    $denunciasDisponibles = $denunciasController->getPaginated($itemsPerPage, $pagination['offset'], $search);
}

// Procesar creación
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nuevo_seguimiento'])) {
    $idDenunciaPost = intval($_POST['id_denuncia']);
    $estado = trim($_POST['estado_seguimiento']);
    $observacion = trim($_POST['observacion']);
    $resultado = $controller->crear([
        'idDenuncia' => $idDenunciaPost,
        'nuevoEstado' => $estado,
        'comentario' => $observacion,
        'actualizadoPor' => $usuario['idUsuario']
    ]);
    if ($resultado) {
        $successUrl = 'seguimiento_denuncia.php' . ($idDenuncia ? "?id=$idDenuncia&" : "?") . 'success=1&message=' . urlencode('Seguimiento creado correctamente');
        echo "<script>window.location.href='$successUrl';</script>";
        exit;
    } else {
        echo "<script>showToast('Error al crear el seguimiento', 'error');</script>";
    }
}

// Procesar edición
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_id'])) {
    $id = intval($_POST['editar_id']);
    $estado = trim($_POST['editar_estado']);
    $observacion = trim($_POST['editar_observacion']);
    $resultado = $controller->editar($id, [
        'nuevoEstado' => $estado,
        'comentario' => $observacion
    ]);
    if ($resultado) {
        $successUrl = 'seguimiento_denuncia.php' . ($idDenuncia ? "?id=$idDenuncia&" : "?") . 'success=1&message=' . urlencode('Seguimiento editado correctamente');
        echo "<script>window.location.href='$successUrl';</script>";
        exit;
    } else {
        echo "<script>showToast('Error al editar el seguimiento', 'error');</script>";
    }
}

// Procesar borrado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_id'])) {
    $id = intval($_POST['eliminar_id']);
    $resultado = $controller->eliminar($id);
    if ($resultado) {
        $successUrl = 'seguimiento_denuncia.php' . ($idDenuncia ? "?id=$idDenuncia&" : "?") . 'success=1&message=' . urlencode('Seguimiento eliminado correctamente');
        echo "<script>window.location.href='$successUrl';</script>";
        exit;
    } else {
        echo "<script>showToast('Error al eliminar el seguimiento', 'error');</script>";
    }
}

// Obtener seguimientos solo si hay una denuncia seleccionada
$seguimientos = [];
if ($idDenuncia) {
    $seguimientos = $controller->getSeguimientosByDenuncia($idDenuncia);
}

ob_start();
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<style>
    /* Arreglar problema de navbar que desaparece al hacer scroll */
    .navbar {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        width: 100% !important;
        z-index: 1030 !important;
        background-color: var(--color3) !important;
        height: 60px !important;
    }
    
    /* Asegurar que el contenido principal tenga el margen correcto */
    .main-content {
        margin-top: 60px !important;
        padding-top: 20px !important;
    }
    
    .denuncia-info {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border-left: 4px solid #427a35;
        border-radius: 8px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    .status-badge {
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.875rem;
        font-weight: 600;
        display: inline-block;
    }
    .status-pendiente { background: #fff3cd; color: #856404; }
    .status-en-proceso { background: #d1ecf1; color: #0c5460; }
    .status-resuelto { background: #d4edda; color: #155724; }
    .status-rechazado { background: #f8d7da; color: #721c24; }
    
    .timeline {
        position: relative;
        padding-left: 30px;
    }
    .timeline::before {
        content: '';
        position: absolute;
        left: 15px;
        top: 0;
        bottom: 0;
        width: 2px;
        background: #dee2e6;
    }
    .timeline-item {
        position: relative;
        margin-bottom: 2rem;
        background: white;
        border-radius: 8px;
        padding: 1.5rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        border: 1px solid #e9ecef;
    }
    .timeline-item::before {
        content: '';
        position: absolute;
        left: -22px;
        top: 20px;
        width: 12px;
        height: 12px;
        background: #427a35;
        border-radius: 50%;
        border: 3px solid white;
        box-shadow: 0 2px 4px rgba(0,0,0,0.2);
    }
    
    .empty-state {
        text-align: center;
        padding: 3rem 1rem;
        color: #6c757d;
    }
    
    .empty-state i {
        font-size: 4rem;
        margin-bottom: 1rem;
        color: #dee2e6;
    }
    
    .card {
        border: none;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        border-radius: 10px;
    }
    
    .btn-outline-custom {
        border-color: #427a35;
        color: #427a35;
    }
    .btn-outline-custom:hover {
        background-color: #427a35;
        border-color: #427a35;
        color: white;
    }
    
    /* Ocultar modales por defecto */
    .modal {
        display: none !important;
    }
    
    .modal.show {
        display: block !important;
    }
</style>

<div class="container-fluid py-4">
    <!-- Información de la denuncia si está seleccionada -->
    <?php if ($denuncia && $idDenuncia): ?>
    <div class="denuncia-info">
        <div class="row">
            <div class="col-md-8">
                <h4><i class="fas fa-exclamation-triangle text-warning"></i> Denuncia #<?php echo str_pad($idDenuncia, 4, '0', STR_PAD_LEFT); ?></h4>
                <p class="mb-2"><strong>Título:</strong> <?php echo htmlspecialchars($denuncia['titulo'] ?? 'Sin título'); ?></p>
                <p class="mb-2"><strong>Descripción:</strong> <?php echo htmlspecialchars(substr($denuncia['descripcion'] ?? 'Sin descripción', 0, 100)) . '...'; ?></p>
                <p class="mb-0"><strong>Fecha:</strong> <?php echo date('d/m/Y H:i', strtotime($denuncia['fechaPresentacion'] ?? 'now')); ?></p>
            </div>
            <div class="col-md-4 text-end">
                <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $denuncia['estadoDenuncia'] ?? 'Pendiente')); ?>">
                    <?php echo htmlspecialchars($denuncia['estadoDenuncia'] ?? 'Pendiente'); ?>
                </span>
                <div class="mt-2">
                    <button class="btn btn-success btn-sm me-2" data-bs-toggle="modal" data-bs-target="#crearSeguimientoModal">
                        <i class="fas fa-plus"></i> Nuevo Seguimiento
                    </button>
                    <button class="btn btn-info btn-sm me-2" onclick="verEvidenciasDenuncia(<?php echo $idDenuncia; ?>)">
                        <i class="fas fa-images"></i> Ver Evidencias
                    </button>
                    <button class="btn btn-danger btn-sm me-2" onclick="exportarSeguimientosPDF(<?php echo $idDenuncia; ?>)">
                        <i class="fas fa-file-pdf"></i> Exportar PDF
                    </button>
                    <?php if (!empty($denuncia['latitud']) && !empty($denuncia['longitud'])): ?>
                        <button class="btn btn-warning btn-sm" onclick="abrirMapaDenuncia(<?php echo $idDenuncia; ?>, <?php echo $denuncia['latitud']; ?>, <?php echo $denuncia['longitud']; ?>)">
                            <i class="fas fa-map-marked-alt"></i> Ver en Mapa
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="row mb-3">
        <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-tasks"></i> Seguimiento de Denuncias</h1>
        </div>
        <div class="col-sm-6">
            <?php if (!$idDenuncia): ?>
                <button class="btn btn-info float-end me-2" data-bs-toggle="modal" data-bs-target="#seleccionarDenunciaModal">
                    <i class="fas fa-search"></i> Seleccionar Denuncia
                </button>
                <button class="btn btn-danger float-end me-2" onclick="exportarSeguimientosPDF()">
                    <i class="fas fa-file-pdf"></i> Exportar PDF
                </button>
            <?php else: ?>
                <button class="btn btn-primary float-end" data-bs-toggle="modal" data-bs-target="#crearSeguimientoModal">
                    <i class="fas fa-plus"></i> Crear Seguimiento
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <?php if (!$idDenuncia): ?>
                <!-- Vista principal: Selección de Consulta -->
                <div class="row">
                    <div class="col-12">
                        <div class="text-center mb-4">
                            <i class="fas fa-search fa-4x text-primary mb-3"></i>
                            <h3>Seleccionar Consulta de Denuncia</h3>
                            <p class="text-muted">Selecciona una denuncia para ver y gestionar su seguimiento completo</p>
                        </div>
                        
                        <!-- Filtros de búsqueda integrados con paginación -->
                        <form method="GET" class="row mb-4">
                            <div class="col-md-6">
                                <input type="text" class="form-control" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Buscar por título, código o denunciante...">
                            </div>
                            <div class="col-md-3">
                                <select class="form-select" id="filtroEstado">
                                    <option value="">Todos los estados</option>
                                    <option value="Pendiente">Pendiente</option>
                                    <option value="En Proceso">En Proceso</option>
                                    <option value="En proceso">En proceso</option>
                                    <option value="Resuelto">Resuelto</option>
                                    <option value="Cerrado">Cerrado</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <div class="btn-group w-100">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search"></i> Buscar
                                    </button>
                                    <?php if (!empty($search)): ?>
                                        <a href="seguimiento_denuncia" class="btn btn-secondary">
                                            <i class="fas fa-times"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </form>
                        
                        <!-- Lista de denuncias disponibles -->
                        <div class="row" id="listaDenuncias">
                            <?php foreach ($denunciasDisponibles as $den): ?>
                                <div class="col-md-6 col-lg-4 mb-3" data-titulo="<?= strtolower($den['titulo'] ?? '') ?>" data-estado="<?= $den['estadoDenuncia'] ?? '' ?>" data-codigo="<?= strtolower($den['codigoSeguimiento'] ?? '') ?>">
                                    <div class="card h-100 border-left-primary">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <h6 class="card-title mb-0">
                                                    #<?= str_pad($den['idDenuncia'], 4, '0', STR_PAD_LEFT) ?>
                                                </h6>
                                                <span class="badge bg-<?= ($den['estadoDenuncia'] ?? 'Pendiente') === 'Pendiente' ? 'warning' : (($den['estadoDenuncia'] ?? 'Pendiente') === 'Resuelto' ? 'success' : 'info') ?>">
                                                    <?= htmlspecialchars($den['estadoDenuncia'] ?? 'Pendiente') ?>
                                                </span>
                                            </div>
                                            <h6 class="text-primary"><?= htmlspecialchars(substr($den['titulo'] ?? 'Sin título', 0, 50)) . (strlen($den['titulo'] ?? '') > 50 ? '...' : '') ?></h6>
                                            <p class="card-text small text-muted">
                                                <i class="fas fa-user"></i> <?= htmlspecialchars($den['nombreCompleto'] ?? 'Sin denunciante') ?><br>
                                                <i class="fas fa-calendar"></i> <?= date('d/m/Y', strtotime($den['fechaPresentacion'] ?? 'now')) ?><br>
                                                <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars(substr($den['lugarDescripcion'] ?? 'Sin ubicación', 0, 30)) . (strlen($den['lugarDescripcion'] ?? '') > 30 ? '...' : '') ?>
                                            </p>
                                            <div class="d-grid">
                                                <a href="seguimiento_denuncia.php?id=<?= $den['idDenuncia'] ?>" class="btn btn-primary btn-sm">
                                                    <i class="fas fa-arrow-right"></i> Ver Seguimiento
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Pagination Controls -->
                        <?php if (!$idDenuncia && $totalItems > $itemsPerPage): ?>
                            <div class="d-flex justify-content-center mt-4">
                                <?= PaginationHelper::renderPaginationControls($pagination, "seguimiento_denuncia", $_GET) ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (empty($denunciasDisponibles)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                                <h5>No hay denuncias activas disponibles</h5>
                                <p class="text-muted">No se encontraron denuncias activas para mostrar su seguimiento.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
            <?php elseif (!empty($seguimientos)): ?>
                <!-- Vista de seguimientos de denuncia específica -->
                <div class="timeline">
                    <?php foreach (array_reverse($seguimientos) as $index => $seg): ?>
                    <div class="timeline-item">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h6 class="mb-1">
                                    <i class="fas fa-circle-notch"></i> 
                                    Seguimiento #<?php echo $seg['idSeguimiento']; ?>
                                    <?php if (!$idDenuncia): ?>
                                        - Denuncia #<?php echo str_pad($seg['idDenuncia'], 4, '0', STR_PAD_LEFT); ?>
                                    <?php endif; ?>
                                </h6>
                                <small class="text-muted">
                                    <i class="fas fa-clock"></i> 
                                    <?php echo date('d/m/Y H:i', strtotime($seg['fechaCreacion'] ?? 'now')); ?>
                                </small>
                            </div>
                            <div>
                                <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $seg['nuevoEstado'])); ?>">
                                    <?php echo htmlspecialchars($seg['nuevoEstado']); ?>
                                </span>
                            </div>
                        </div>
                        <p class="mb-3"><?php echo htmlspecialchars($seg['comentario']); ?></p>
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-outline-warning" data-bs-toggle="modal" data-bs-target="#editarSeguimientoModal" 
                                data-id="<?php echo $seg['idSeguimiento']; ?>" 
                                data-estado="<?php echo htmlspecialchars($seg['nuevoEstado']); ?>" 
                                data-observacion="<?php echo htmlspecialchars($seg['comentario']); ?>">
                                <i class="fas fa-edit"></i> Editar
                            </button>
                            <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#eliminarSeguimientoModal" 
                                data-id="<?php echo $seg['idSeguimiento']; ?>">
                                <i class="fas fa-trash"></i> Eliminar
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <!-- Estado vacío para denuncia específica sin seguimientos -->
                <div class="text-center py-4">
                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                    <h5>No hay seguimientos registrados</h5>
                    <p class="text-muted">No se han registrado seguimientos para esta denuncia.</p>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#crearSeguimientoModal">
                        <i class="fas fa-plus"></i> Crear Primer Seguimiento
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Seleccionar Denuncia -->
<?php if (!$idDenuncia): ?>
<div class="modal fade" id="seleccionarDenunciaModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-search"></i> Seleccionar Denuncia</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Título</th>
                                <th>Estado</th>
                                <th>Fecha</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($denunciasDisponibles as $den): ?>
                            <tr>
                                <td>#<?php echo str_pad($den['idDenuncia'], 4, '0', STR_PAD_LEFT); ?></td>
                                <td><?php echo htmlspecialchars(substr($den['titulo'] ?? 'Sin título', 0, 30)) . '...'; ?></td>
                                <td>
                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($den['estadoDenuncia'] ?? 'Pendiente'); ?></span>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($den['fechaPresentacion'] ?? 'now')); ?></td>
                                <td>
                                    <a href="seguimiento_denuncia.php?id=<?php echo $den['idDenuncia']; ?>" class="btn btn-sm btn-primary me-1">
                                        <i class="fas fa-arrow-right"></i> Seleccionar
                                    </a>
                                    <button onclick="verEvidenciasDenuncia(<?php echo $den['idDenuncia']; ?>)" class="btn btn-sm btn-info">
                                        <i class="fas fa-images"></i> Evidencias
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Modal Crear Seguimiento -->
<div class="modal fade" id="crearSeguimientoModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-plus"></i> Crear Nuevo Seguimiento</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <?php if ($idDenuncia): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> 
                            Creando seguimiento para la Denuncia #<?php echo str_pad($idDenuncia, 4, '0', STR_PAD_LEFT); ?>
                        </div>
                        <input type="hidden" name="id_denuncia" value="<?php echo $idDenuncia; ?>">
                    <?php else: ?>
                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-exclamation-triangle"></i> Seleccionar Denuncia *</label>
                            <select class="form-select" name="id_denuncia" required>
                                <option value="">Seleccione una denuncia...</option>
                                <?php foreach ($denunciasDisponibles as $den): ?>
                                <option value="<?php echo $den['idDenuncia']; ?>">
                                    #<?php echo str_pad($den['idDenuncia'], 4, '0', STR_PAD_LEFT); ?> - 
                                    <?php echo htmlspecialchars(substr($den['titulo'] ?? 'Sin título', 0, 40)); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-flag"></i> Estado de la Denuncia *</label>
                        <select class="form-select" name="estado_seguimiento" required>
                            <option value="">Seleccione un estado...</option>
                            <option value="Pendiente">🟡 Pendiente</option>
                            <option value="En Proceso">🔵 En Proceso</option>
                            <option value="Resuelto">🟢 Resuelto</option>
                            <option value="Rechazado">🔴 Rechazado</option>
                            <option value="En Revisión">🟠 En Revisión</option>
                            <option value="Suspendido">⚪ Suspendido</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-comment-alt"></i> Comentario/Observación *</label>
                        <textarea class="form-control" name="observacion" rows="4" placeholder="Describa el progreso, acciones tomadas, o comentarios sobre el estado de la denuncia..." required></textarea>
                        <div class="form-text">Proporcione detalles específicos sobre las acciones realizadas o el motivo del cambio de estado.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                    <button type="submit" name="nuevo_seguimiento" class="btn btn-primary">
                        <i class="fas fa-save"></i> Crear Seguimiento
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Editar Seguimiento -->
<div class="modal fade" id="editarSeguimientoModal" tabindex="-1" aria-labelledby="editarSeguimientoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title"><i class="fas fa-edit"></i> Editar Seguimiento</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-info-circle"></i> 
                        Editando seguimiento existente
                    </div>
                    
                    <input type="hidden" name="editar_id" id="editar_id">
                    
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-flag"></i> Estado de la Denuncia *</label>
                        <select class="form-select" name="editar_estado" id="editar_estado" required>
                            <option value="">Seleccione un estado...</option>
                            <option value="Pendiente">🟡 Pendiente</option>
                            <option value="En Proceso">🔵 En Proceso</option>
                            <option value="Resuelto">🟢 Resuelto</option>
                            <option value="Rechazado">🔴 Rechazado</option>
                            <option value="En Revisión">🟠 En Revisión</option>
                            <option value="Suspendido">⚪ Suspendido</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-comment-alt"></i> Comentario/Observación *</label>
                        <textarea class="form-control" name="editar_observacion" id="editar_observacion" rows="4" 
                                  placeholder="Describa los cambios, actualizaciones o comentarios sobre el estado de la denuncia..." required></textarea>
                        <div class="form-text">Proporcione detalles específicos sobre las modificaciones realizadas o el motivo del cambio.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                    <button type="submit" name="editar_seguimiento" class="btn btn-warning">
                        <i class="fas fa-save"></i> Actualizar Seguimiento
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Eliminar Seguimiento -->
<div class="modal fade" id="eliminarSeguimientoModal" tabindex="-1" aria-labelledby="eliminarSeguimientoModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title" id="eliminarSeguimientoModalLabel">Eliminar Seguimiento</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="eliminar_id" id="eliminar_id">
          <p>¿Está seguro que desea eliminar este seguimiento?</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-danger">Eliminar</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal para mostrar evidencias -->
<div class="modal fade" id="evidenciasModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">
                    <i class="fas fa-images mr-2"></i>Evidencias de la Denuncia
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="evidenciasContenido">
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Cargando...</span>
                        </div>
                        <p class="mt-2">Cargando evidencias...</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times"></i> Cerrar
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Modal editar seguimiento
var editarSeguimientoModal = document.getElementById('editarSeguimientoModal');
editarSeguimientoModal.addEventListener('show.bs.modal', function (event) {
    var button = event.relatedTarget;
    var id = button.getAttribute('data-id');
    var estado = button.getAttribute('data-estado');
    var observacion = button.getAttribute('data-observacion');
    document.getElementById('editar_id').value = id;
    document.getElementById('editar_estado').value = estado;
    document.getElementById('editar_observacion').value = observacion;
});

// Modal eliminar seguimiento
var eliminarSeguimientoModal = document.getElementById('eliminarSeguimientoModal');
eliminarSeguimientoModal.addEventListener('show.bs.modal', function (event) {
    var button = event.relatedTarget;
    var id = button.getAttribute('data-id');
    document.getElementById('eliminar_id').value = id;
});

// Función para ver evidencias de la denuncia
function verEvidenciasDenuncia(idDenuncia) {
    const modal = new bootstrap.Modal(document.getElementById('evidenciasModal'));
    modal.show();
    
    // Resetear contenido
    document.getElementById('evidenciasContenido').innerHTML = `
        <div class="text-center py-4">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Cargando...</span>
            </div>
            <p class="mt-2">Cargando evidencias...</p>
        </div>
    `;
    
    // Cargar evidencias
    fetch(`seguimiento_denuncia.php?action=get_evidencias&id_denuncia=${idDenuncia}`)
        .then(response => response.json())
        .then(evidencias => {
            const container = document.getElementById('evidenciasContenido');
            
            if (!evidencias || evidencias.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-5">
                        <i class="fas fa-image text-muted" style="font-size: 4rem;"></i>
                        <h5 class="mt-3 text-muted">No hay evidencias adjuntas</h5>
                        <p class="text-muted">Esta denuncia no tiene fotos o videos adjuntos</p>
                    </div>
                `;
                return;
            }
            
            let html = '<div class="row g-3">';
            
            evidencias.forEach(evidencia => {
                const esVideo = evidencia.tipoArchivo && evidencia.tipoArchivo.includes('video');
                const esImagen = evidencia.tipoArchivo && evidencia.tipoArchivo.includes('image');
                const rutaArchivo = evidencia.rutaArchivo; // Usar ruta completa de la BD
                
                html += `
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100">
                `;
                
                if (esVideo) {
                    html += `
                            <video controls class="card-img-top" style="height: 200px; object-fit: cover;">
                                <source src="${rutaArchivo}" type="${evidencia.tipoArchivo}">
                                Tu navegador no soporta videos
                            </video>
                    `;
                } else if (esImagen) {
                    html += `
                            <img src="${rutaArchivo}" 
                                 class="card-img-top" 
                                 style="height: 200px; object-fit: cover; cursor: pointer;"
                                 onclick="mostrarImagenCompleta('${rutaArchivo}')"
                                 alt="Evidencia">
                    `;
                } else {
                    html += `
                            <div class="card-img-top d-flex align-items-center justify-center bg-light" style="height: 200px;">
                                <i class="fas fa-file text-muted" style="font-size: 3rem;"></i>
                            </div>
                    `;
                }
                
                html += `
                            <div class="card-body">
                                <p class="card-text small">
                                    <i class="fas fa-${esVideo ? 'video' : esImagen ? 'image' : 'file'} me-1"></i>
                                    ${esVideo ? 'Video' : esImagen ? 'Imagen' : 'Archivo'}
                                </p>
                                <p class="card-text small text-muted">
                                    <i class="fas fa-calendar me-1"></i>
                                    ${evidencia.fechaSubida || evidencia.fechaCarga || 'Sin fecha'}
                                </p>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            html += '</div>';
            container.innerHTML = html;
        })
        .catch(error => {
            console.error('Error al cargar evidencias:', error);
            document.getElementById('evidenciasContenido').innerHTML = `
                <div class="alert alert-danger text-center">
                    <i class="fas fa-exclamation-triangle"></i>
                    <p class="mb-0 mt-2">Error al cargar las evidencias</p>
                </div>
            `;
        });
}

// Función para abrir mapa con denuncia específica
function abrirMapaDenuncia(idDenuncia, latitud, longitud) {
    // Crear URL para el mapa con parámetros de la denuncia específica
    const mapaUrl = `mapa_registro.php?modo=vista&denuncia=${idDenuncia}&lat=${latitud}&lng=${longitud}`;
    
    // Abrir en nueva ventana
    window.open(mapaUrl, '_blank', 'width=1000,height=700,scrollbars=yes,resizable=yes');
}

// Función para mostrar imagen completa
function mostrarImagenCompleta(src) {
    const modal = document.createElement('div');
    modal.className = 'modal fade';
    modal.innerHTML = `
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Vista completa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <img src="${src}" class="img-fluid" alt="Evidencia completa">
                </div>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
    
    const bsModal = new bootstrap.Modal(modal);
    bsModal.show();
    
    modal.addEventListener('hidden.bs.modal', function () {
        modal.remove();
    });
}

// Función para exportar seguimientos a PDF
function exportarSeguimientosPDF(idDenuncia = null) {
    let url = 'export_pdf.php?type=seguimientos';
    if (idDenuncia) {
        url += `&id_denuncia=${idDenuncia}`;
    }
    window.open(url, '_blank');
}

// Función para filtrar denuncias en la vista principal
function filtrarDenuncias() {
    const busquedaInput = document.querySelector('input[name="search"]');
    const busqueda = busquedaInput ? busquedaInput.value.toLowerCase() : '';
    const filtroEstado = document.getElementById('filtroEstado').value;
    const tarjetas = document.querySelectorAll('#listaDenuncias .col-md-6, #listaDenuncias .col-lg-4');
    
    tarjetas.forEach(function(tarjeta) {
        const titulo = tarjeta.getAttribute('data-titulo') || '';
        const estado = tarjeta.getAttribute('data-estado') || '';
        const codigo = tarjeta.getAttribute('data-codigo') || '';
        const denuncianteElement = tarjeta.querySelector('.card-text');
        const denunciante = denuncianteElement ? denuncianteElement.textContent.toLowerCase() : '';
        
        let mostrar = true;
        
        // Filtro de búsqueda
        if (busqueda && 
            !titulo.includes(busqueda) && 
            !codigo.includes(busqueda) && 
            !denunciante.includes(busqueda)) {
            mostrar = false;
        }
        
        // Filtro de estado - verificar si filtroEstado está vacío para mostrar todos
        if (filtroEstado && filtroEstado !== '' && estado !== filtroEstado) {
            mostrar = false;
        }
        
        tarjeta.style.display = mostrar ? 'block' : 'none';
    });
}

// Event listeners para filtrado automático
document.addEventListener('DOMContentLoaded', function() {
    const buscarInput = document.querySelector('input[name="search"]');
    const filtroSelect = document.getElementById('filtroEstado');
    
    if (buscarInput) {
        buscarInput.addEventListener('keyup', filtrarDenuncias);
    }
    
    if (filtroSelect) {
        filtroSelect.addEventListener('change', filtrarDenuncias);
    }
});
</script>

<?php if (!$idDenuncia): ?>
    <?= PaginationHelper::getPaginationCSS() ?>
<?php endif; ?>

<?php
$content = ob_get_clean();
include BASE_PATH . 'views/Master.php';
?>

