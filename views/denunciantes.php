<?php
// Vista CRUD de Denunciantes
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__) . '/');
}
$pageTitle = 'Denunciantes';
require_once BASE_PATH . 'controllers/DenunciantesController.php';
$controller = new DenunciantesController();

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$usuario = isset($_SESSION['usuario']) ? $_SESSION['usuario'] : null;
if (!$usuario) {
    header('Location: login.php');
    exit;
}

// Procesar creación
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nuevo_denunciante'])) {
    $nombreCompleto = trim($_POST['nombreCompleto']);
    $cedula = trim($_POST['cedula']);
    $correo = trim($_POST['correo']);
    $numeroCelular = trim($_POST['numeroCelular']);
    $direccion = trim($_POST['direccion']);
    $resultado = $controller->crear([
        'nombreCompleto' => $nombreCompleto,
        'cedula' => $cedula,
        'correo' => $correo,
        'numeroCelular' => $numeroCelular,
        'direccion' => $direccion
    ]);
    if ($resultado) {
        echo "<script>
            window.location.href='denunciantes.php?success=1&message=" . urlencode('Denunciante creado correctamente') . "';
        </script>";
        exit;
    } else {
        echo "<script>
            showToast('Error al crear el denunciante', 'error');
        </script>";
    }
}

// Procesar edición
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_id'])) {
    $id = intval($_POST['editar_id']);
    $nombreCompleto = trim($_POST['editar_nombreCompleto']);
    $cedula = trim($_POST['editar_cedula']);
    $correo = trim($_POST['editar_correo']);
    $numeroCelular = trim($_POST['editar_numeroCelular']);
    $direccion = trim($_POST['editar_direccion']);
    
    $resultado = $controller->actualizar($id, [
        'nombreCompleto' => $nombreCompleto,
        'cedula' => $cedula,
        'correo' => $correo,
        'numeroCelular' => $numeroCelular,
        'direccion' => $direccion
    ]);
    if ($resultado) {
        echo "<script>
            window.location.href='denunciantes.php?success=1&message=" . urlencode('Denunciante actualizado correctamente') . "';
        </script>";
        exit;
    } else {
        echo "<script>
            showToast('Error al actualizar el denunciante', 'error');
        </script>";
    }
}

// Procesar eliminación
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $id = intval($_POST['delete_id']);
    $resultado = $controller->eliminar($id);
    if ($resultado) {
        echo "<script>window.location.href='denunciantes.php?success=1&message=" . urlencode('Denunciante eliminado correctamente') . "';</script>";
        exit;
    } else {
        echo "<script>showToast('Error al eliminar el denunciante', 'error');</script>";
    }
}

// Paginación
require_once BASE_PATH . 'utils/PaginationHelper.php';

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$itemsPerPage = 10;

$totalItems = $controller->model->getTotalCount($search);
$pagination = PaginationHelper::paginate($totalItems, $page, $itemsPerPage);

$denunciantes = $controller->model->getAllPaginated($itemsPerPage, $pagination['offset'], $search);
ob_start();
?>

<style>
.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

.header {
    background: linear-gradient(135deg, #427a35 0%, #5cb85c 100%);
    color: white;
    padding: 2rem;
    border-radius: 12px;
    margin-bottom: 2rem;
    text-align: center;
    box-shadow: 0 4px 15px rgba(66, 122, 53, 0.2);
}

.header h1 {
    margin: 0;
    font-size: 2.5rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 1rem;
}

.header p {
    margin: 0.5rem 0 0 0;
    font-size: 1.1rem;
    opacity: 0.9;
}

.header-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    flex-wrap: wrap;
    gap: 1rem;
}

.search-container {
    flex: 1;
    max-width: 400px;
}

.search-input {
    width: 100%;
    padding: 0.75rem 1rem;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    font-size: 1rem;
    outline: none;
    transition: all 0.3s ease;
}

.search-input:focus {
    border-color: #427a35;
    box-shadow: 0 0 0 3px rgba(66, 122, 53, 0.1);
}

.btn-agregar {
    background: #427a35;
    color: white;
    border: none;
    padding: 0.75rem 2rem;
    border-radius: 8px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-agregar:hover {
    background: #356b2a;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(66, 122, 53, 0.3);
}

.action-buttons {
    display: flex;
    gap: 1rem;
    align-items: center;
}

.btn-pdf {
    background: #dc3545;
    color: white;
    border: none;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-pdf:hover {
    background: #c82333;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(220, 53, 69, 0.3);
}

.btn-search {
    background: #007bff;
    color: white;
    border: none;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-search:hover {
    background: #0056b3;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3);
}

.btn-clear {
    background: #6c757d;
    color: white;
    border: none;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    text-decoration: none;
}

.btn-clear:hover {
    background: #545b62;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(108, 117, 125, 0.3);
    color: white;
}

.table-container {
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    overflow: hidden;
    margin-bottom: 2rem;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th {
    background: #f8f9fa;
    color: #495057;
    font-weight: 600;
    padding: 1rem;
    text-align: left;
    border-bottom: 2px solid #dee2e6;
}

td {
    padding: 1rem;
    border-bottom: 1px solid #dee2e6;
    vertical-align: middle;
}

tr:hover {
    background: #f8f9fa;
}

.btn-actions {
    display: flex;
    gap: 0.5rem;
}

.icon-btn {
    border: none;
    background: none;
    color: #6c757d;
    font-size: 1.1rem;
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 6px;
    transition: all 0.2s ease;
}

.icon-btn:hover {
    background: #e9ecef;
    color: #495057;
}

.icon-btn.edit:hover {
    color: #007bff;
    background: rgba(0, 123, 255, 0.1);
}

.icon-btn.delete:hover {
    color: #dc3545;
    background: rgba(220, 53, 69, 0.1);
}

.estado-activo {
    color: #28a745;
    font-weight: 600;
}

.estado-inactivo {
    color: #dc3545;
    font-weight: 600;
}

.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    opacity: 0;
    transition: opacity 0.3s ease;
}

.modal.show {
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 1;
}

.modal-content {
    background: white;
    border-radius: 12px;
    padding: 2rem;
    width: 90%;
    max-width: 500px;
    transform: scale(0.9);
    transition: transform 0.3s ease;
}

.modal.show .modal-content {
    transform: scale(1);
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #dee2e6;
}

.modal-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #495057;
    margin: 0;
}

.close-btn {
    background: none;
    border: none;
    font-size: 1.5rem;
    color: #adb5bd;
    cursor: pointer;
    padding: 0.25rem;
}

.close-btn:hover {
    color: #495057;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
    color: #495057;
}

.form-input {
    width: 100%;
    padding: 0.75rem;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    font-size: 1rem;
    outline: none;
    transition: all 0.3s ease;
    box-sizing: border-box;
}

.form-input:focus {
    border-color: #427a35;
    box-shadow: 0 0 0 3px rgba(66, 122, 53, 0.1);
}

.modal-actions {
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
    margin-top: 2rem;
}

.btn-cancel {
    background: #6c757d;
    color: white;
    border: none;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-size: 1rem;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-cancel:hover {
    background: #5a6268;
}

.btn-save {
    background: #427a35;
    color: white;
    border: none;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-size: 1rem;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-save:hover {
    background: #356b2a;
}

@media (max-width: 768px) {
    .container {
        padding: 10px;
    }
    
    .header h1 {
        font-size: 2rem;
    }
    
    .header-actions {
        flex-direction: column;
        align-items: stretch;
    }
    
    .search-container {
        max-width: none;
    }
    
    table {
        font-size: 0.875rem;
    }
    
    th, td {
        padding: 0.75rem 0.5rem;
    }
    
    .modal-content {
        width: 95%;
        padding: 1.5rem;
    }
}
</style>

<div class="container">
    <header class="header">
        <h1><i class="fas fa-users"></i> Denunciantes</h1>
        <p>Gestiona la información de los denunciantes</p>
    </header>
    
    <div class="header-actions">
        <div class="search-container">
            <form method="GET" style="display: flex; gap: 10px; align-items: center;">
                <input type="text" 
                       name="search" 
                       class="search-input" 
                       value="<?php echo htmlspecialchars($search); ?>" 
                       placeholder="Buscar por nombre, cédula o correo...">
                <button type="submit" class="btn-search">
                    <i class="fas fa-search"></i> Buscar
                </button>
                <?php if (!empty($search)): ?>
                    <a href="denunciantes.php" class="btn-clear">
                        <i class="fas fa-times"></i> Limpiar
                    </a>
                <?php endif; ?>
            </form>
        </div>
        <div class="action-buttons">
            <button class="btn-pdf" onclick="exportarDenunciantesPDF()">
                <i class="fas fa-file-pdf"></i> Exportar PDF
            </button>
            <button class="btn-agregar" onclick="openModal('createModal')">
                <i class="fas fa-plus"></i> Agregar Denunciante
            </button>
        </div>
    </div>
    
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre Completo</th>
                    <th>Cédula</th>
                    <th>Correo</th>
                    <th>Celular</th>
                    <th>Dirección</th>
                    <th>Fecha Registro</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody id="denunciantesTable">
                <?php foreach ($denunciantes as $den): ?>
                    <tr data-search="<?php echo htmlspecialchars(strtolower($den['nombreCompleto'] . ' ' . $den['cedula'] . ' ' . ($den['correo'] ?? ''))); ?>">
                        <td><?php echo htmlspecialchars($den['idDenunciante']); ?></td>
                        <td><?php echo htmlspecialchars($den['nombreCompleto']); ?></td>
                        <td><?php echo htmlspecialchars($den['cedula']); ?></td>
                        <td><?php echo htmlspecialchars($den['correo'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($den['numeroCelular']); ?></td>
                        <td><?php echo htmlspecialchars($den['direccion'] ?? ''); ?></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($den['fechaRegistro'])); ?></td>
                        <td>
                            <span class="<?php echo $den['estado'] == 'A' ? 'estado-activo' : 'estado-inactivo'; ?>">
                                <?php echo $den['estado'] == 'A' ? 'Activo' : 'Inactivo'; ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-actions">
                                <button class="icon-btn edit" onclick="editDenunciante(<?php echo htmlspecialchars(json_encode($den)); ?>)" title="Editar">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('¿Está seguro de eliminar este denunciante?')">
                                    <input type="hidden" name="delete_id" value="<?php echo $den['idDenunciante']; ?>">
                                    <button type="submit" class="icon-btn delete" title="Eliminar">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <?php 
    // Incluir CSS de paginación
    echo PaginationHelper::getPaginationCSS();
    
    // Mostrar controles de paginación
    $paginationParams = PaginationHelper::getCurrentParams();
    echo PaginationHelper::renderPaginationControls($pagination, 'denunciantes.php', $paginationParams);
    ?>
</div>

<!-- Modal para Crear Denunciante -->
<div id="createModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">Agregar Denunciante</h2>
            <button class="close-btn" onclick="closeModal('createModal')">&times;</button>
        </div>
        <form method="POST">
            <div class="form-group">
                <label class="form-label">Nombre Completo</label>
                <input type="text" name="nombreCompleto" class="form-input" required>
            </div>
            <div class="form-group">
                <label class="form-label">Cédula</label>
                <input type="text" name="cedula" class="form-input" maxlength="10" required>
            </div>
            <div class="form-group">
                <label class="form-label">Correo</label>
                <input type="email" name="correo" class="form-input">
            </div>
            <div class="form-group">
                <label class="form-label">Celular</label>
                <input type="text" name="numeroCelular" class="form-input" maxlength="10" required>
            </div>
            <div class="form-group">
                <label class="form-label">Dirección</label>
                <input type="text" name="direccion" class="form-input">
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeModal('createModal')">Cancelar</button>
                <button type="submit" name="nuevo_denunciante" class="btn-save">Guardar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal para Editar Denunciante -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">Editar Denunciante</h2>
            <button class="close-btn" onclick="closeModal('editModal')">&times;</button>
        </div>
        <form method="POST" id="editForm">
            <input type="hidden" name="editar_id" id="edit_id">
            <div class="form-group">
                <label class="form-label">Nombre Completo</label>
                <input type="text" name="editar_nombreCompleto" id="edit_nombreCompleto" class="form-input" required>
            </div>
            <div class="form-group">
                <label class="form-label">Cédula</label>
                <input type="text" name="editar_cedula" id="edit_cedula" class="form-input" maxlength="10" required>
            </div>
            <div class="form-group">
                <label class="form-label">Correo</label>
                <input type="email" name="editar_correo" id="edit_correo" class="form-input">
            </div>
            <div class="form-group">
                <label class="form-label">Celular</label>
                <input type="text" name="editar_numeroCelular" id="edit_numeroCelular" class="form-input" maxlength="10" required>
            </div>
            <div class="form-group">
                <label class="form-label">Dirección</label>
                <input type="text" name="editar_direccion" id="edit_direccion" class="form-input">
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeModal('editModal')">Cancelar</button>
                <button type="submit" class="btn-save">Actualizar</button>
            </div>
        </form>
    </div>
</div>

<script>
// Función para abrir modal
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    modal.style.display = 'flex';
    setTimeout(() => {
        modal.classList.add('show');
    }, 10);
}

// Función para cerrar modal
function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    modal.classList.remove('show');
    setTimeout(() => {
        modal.style.display = 'none';
    }, 300);
}

// Función para mostrar mensajes
function showToast(message, type = 'success') {
    alert(message); // Puedes mejorar con librerías de notificaciones
}

// Función para editar denunciante (asegura que esté definida)
function editDenunciante(denunciante) {
    document.getElementById('edit_id').value = denunciante.idDenunciante;
    document.getElementById('edit_nombreCompleto').value = denunciante.nombreCompleto;
    document.getElementById('edit_cedula').value = denunciante.cedula;
    document.getElementById('edit_correo').value = denunciante.correo || '';
    document.getElementById('edit_numeroCelular').value = denunciante.numeroCelular;
    document.getElementById('edit_direccion').value = denunciante.direccion || '';
    openModal('editModal');
}

// Crear denunciante por AJAX
const createForm = document.querySelector('#createModal form');
if (createForm) {
    createForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(createForm);
        formData.append('action', 'crear');
        fetch('../ajax/denunciantes.php', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast(data.message, 'success');
                location.reload();
            } else {
                showToast(data.message, 'error');
            }
        });
    });
}

// Editar denunciante por AJAX
const editForm = document.querySelector('#editModal form');
if (editForm) {
    editForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(editForm);
        formData.append('action', 'editar');
        fetch('../ajax/denunciantes.php', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast(data.message, 'success');
                location.reload();
            } else {
                showToast(data.message, 'error');
            }
        });
    });
}

// Eliminar denunciante por AJAX (solo una confirmación)
const deleteForms = document.querySelectorAll('form[method="POST"] input[name="delete_id"]');
deleteForms.forEach(input => {
    const form = input.closest('form');
    form.onsubmit = function(e) {
        e.preventDefault();
        if (!window.deleteConfirmed) {
            if (!confirm('¿Está seguro de eliminar este denunciante?')) return;
            window.deleteConfirmed = true;
        }
        const formData = new FormData(form);
        formData.append('action', 'eliminar');
        fetch('../ajax/denunciantes.php', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(res => res.json())
        .then(data => {
            window.deleteConfirmed = false;
            if (data.success) {
                showToast(data.message, 'success');
                location.reload();
            } else {
                showToast(data.message, 'error');
            }
        });
    };
});

// Función para exportar PDF de denunciantes
function exportarDenunciantesPDF() {
    // Mostrar indicador de carga
    const btnPdf = document.querySelector('.btn-pdf');
    if (!btnPdf) return;
    const originalText = btnPdf.innerHTML;
    btnPdf.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generando PDF...';
    btnPdf.disabled = true;
    // Crear formulario para exportar
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '../controllers/ExportarDenunciantesPDF.php';
    form.target = '_blank';
    // Agregar campo de acción
    const actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'action';
    actionInput.value = 'exportarPDF';
    form.appendChild(actionInput);
    // Obtener término de búsqueda si existe
    const searchInputEl = document.getElementById('searchInput');
    const searchTerm = searchInputEl ? searchInputEl.value : '';
    if (searchTerm) {
        const searchInput = document.createElement('input');
        searchInput.type = 'hidden';
        searchInput.name = 'filtro';
        searchInput.value = searchTerm;
        form.appendChild(searchInput);
    }
    // Enviar formulario
    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
    // Restaurar botón después de 3 segundos
    setTimeout(() => {
        btnPdf.innerHTML = originalText;
        btnPdf.disabled = false;
    }, 3000);
}
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . 'views/Master.php';
?>
