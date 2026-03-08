<?php
// Redirección a Reportería Avanzada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit;
}

// Redirigir a la reportería avanzada que es la implementación completa
header('Location: reportes_avanzados.php');
exit;
?>
// Procesar borrado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_id'])) {
    $id = intval($_POST['eliminar_id']);
    $resultado = $controller->eliminar($id);
    if ($resultado) {
        echo "<script>window.location.href='reportes.php?success=1&message=" . urlencode('Reporte eliminado correctamente') . "';</script>";
        exit;
    } else {
        echo "<script>showToast('Error al eliminar el reporte', 'error');</script>";
    }
}

$reportes = $controller->index();
ob_start();
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<div class="container-fluid py-4">
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-file-alt"></i> Reportes del Sistema</h1>
        </div>
        <div class="col-sm-6">
            <button class="btn btn-primary float-end" data-bs-toggle="modal" data-bs-target="#crearReporteModal">Crear Reporte</button>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Título</th>
                        <th>Descripción</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reportes as $rep): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($rep['idReporte']); ?></td>
                        <td><?php echo htmlspecialchars($rep['tituloReporte']); ?></td>
                        <td><?php echo htmlspecialchars($rep['descripcionReporte']); ?></td>
                        <td>
                            <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editarReporteModal" data-id="<?php echo $rep['idReporte']; ?>" data-titulo="<?php echo htmlspecialchars($rep['tituloReporte']); ?>" data-descripcion="<?php echo htmlspecialchars($rep['descripcionReporte']); ?>">Editar</button>
                            <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#eliminarReporteModal" data-id="<?php echo $rep['idReporte']; ?>">Eliminar</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Crear Reporte -->
<div class="modal fade" id="crearReporteModal" tabindex="-1" aria-labelledby="crearReporteModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title" id="crearReporteModalLabel">Crear Reporte</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="text" class="form-control mb-2" name="titulo_reporte" placeholder="Título" required>
          <textarea class="form-control mb-2" name="descripcion_reporte" placeholder="Descripción" required></textarea>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" name="nuevo_reporte" class="btn btn-primary">Crear</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Editar Reporte -->
<div class="modal fade" id="editarReporteModal" tabindex="-1" aria-labelledby="editarReporteModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title" id="editarReporteModalLabel">Editar Reporte</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="editar_id" id="editar_id">
          <input type="text" class="form-control mb-2" name="editar_titulo" id="editar_titulo" required>
          <textarea class="form-control mb-2" name="editar_descripcion" id="editar_descripcion" required></textarea>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-warning">Actualizar</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Eliminar Reporte -->
<div class="modal fade" id="eliminarReporteModal" tabindex="-1" aria-labelledby="eliminarReporteModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title" id="eliminarReporteModalLabel">Eliminar Reporte</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="eliminar_id" id="eliminar_id">
          <p>¿Está seguro que desea eliminar este reporte?</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-danger">Eliminar</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Modal editar reporte
var editarReporteModal = document.getElementById('editarReporteModal');
editarReporteModal.addEventListener('show.bs.modal', function (event) {
    var button = event.relatedTarget;
    var id = button.getAttribute('data-id');
    var titulo = button.getAttribute('data-titulo');
    var descripcion = button.getAttribute('data-descripcion');
    document.getElementById('editar_id').value = id;
    document.getElementById('editar_titulo').value = titulo;
    document.getElementById('editar_descripcion').value = descripcion;
});
// Modal eliminar reporte
var eliminarReporteModal = document.getElementById('eliminarReporteModal');
eliminarReporteModal.addEventListener('show.bs.modal', function (event) {
    var button = event.relatedTarget;
    var id = button.getAttribute('data-id');
    document.getElementById('eliminar_id').value = id;
});
</script>
<?php
$content = ob_get_clean();
include BASE_PATH . 'views/Master.php';
?>

