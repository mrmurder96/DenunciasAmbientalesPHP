
<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__) . '/');
}

$pageTitle = 'Usuarios';
require_once BASE_PATH . 'controllers/UsuariosController.php';
$usuariosController = new UsuariosController();

// Procesar eliminación
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $id = intval($_POST['delete_id']);
    $resultado = $usuariosController->eliminar($id);
    if (is_array($resultado) && isset($resultado['success']) && $resultado['success']) {
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                mostrarMensaje('Usuario desactivado correctamente', 'success');
                // Actualizar la fila del usuario desactivado
                const row = document.querySelector('tr[data-user-id=\"$id\"]');
                if (row) {
                    const statusCell = row.querySelector('.user-estado');
                    if (statusCell) {
                        statusCell.textContent = 'Inactivo';
                        statusCell.classList.add('inactivo');
                    }
                }
                setTimeout(function() { window.location.href='Usuarios.php'; }, 2000);
            });
        </script>";
    } else {
        $error = is_array($resultado) && isset($resultado['error']) ? $resultado['error'] : 'Error al desactivar el usuario';
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                mostrarMensaje('$error', 'error');
            });
        </script>";
    }
}

// Paginación
require_once BASE_PATH . 'utils/PaginationHelper.php';

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$itemsPerPage = 10;

$totalItems = $usuariosController->getTotalCount($search);
$pagination = PaginationHelper::paginate($totalItems, $page, $itemsPerPage);

$usuarios = $usuariosController->getPaginated($itemsPerPage, $pagination['offset'], $search);
ob_start();
?>

        <link rel="stylesheet" href="../public/CSS/listar_usarios.css">
        <div class="container">
            <header class="header">
                <h1><i class="fas fa-users"></i> Listado de Usuarios</h1>
                <p>Visualiza y gestiona los usuarios registrados en el sistema</p>
            </header>
            
            <!-- Barra de búsqueda -->
            <div class="search-container" style="margin: 20px 0;">
                <form method="GET" style="display: flex; gap: 10px; align-items: center;">
                    <input type="text" 
                           name="search" 
                           value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="Buscar por nombre, usuario o email..."
                           style="flex: 1; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                    <button type="submit" class="btn-search" style="padding: 10px 15px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer;">
                        <i class="fas fa-search"></i> Buscar
                    </button>
                    <?php if (!empty($search)): ?>
                        <a href="Usuarios.php" style="padding: 10px 15px; background: #6c757d; color: white; border: none; border-radius: 5px; text-decoration: none;">
                            <i class="fas fa-times"></i> Limpiar
                        </a>
                    <?php endif; ?>
                </form>
            </div>
            
            <div class="header-actions">
                <?php if(isset($_SESSION['usuario']) && $_SESSION['usuario']['idRol'] == 1): ?>
                    <button onclick="exportarUsuariosPDF()" class="btn-agregar" style="margin-right: 10px; background-color: #dc2626;">
                        <i class="fas fa-file-pdf"></i> Exportar PDF
                    </button>
                    <a href="agregar_usuario.php" class="btn-agregar"><i class="fas fa-plus"></i> Agregar</a>
                <?php endif; ?>
            </div>
            <p>&nbsp;</p>
            <p>&nbsp;</p>
            &nbsp;
            <div class="table-container">

                <table>
                    <thead>
                    <tr>
                        <th>Foto</th>
                        <th>Usuario</th>
                        <th>Nombre Completo</th>
                        <th>Rol</th>
                        <th>Email</th>
                        <th>Estado</th>
                        <th style="text-align:center;">Acciones</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($usuarios as $usuario): ?>
                    <tr data-user-id="<?php echo $usuario['idUsuario']; ?>" data-user='<?php echo json_encode([
                        "foto" => $usuario["fotoPerfil"] ?? "",
                        "usuario" => $usuario["nombreUsuario"],
                        "nombres" => $usuario["nombres"],
                        "apellidos" => $usuario["apellidos"],
                        "rol" => $usuario["idRol"],
                        "cedula" => $usuario["cedula"],
                        "correo" => $usuario["correo"],
                        "telefonoCelular" => $usuario["telefonoCelular"],
                        "telefonoFijo" => $usuario["telefonoFijo"],
                        "direccion" => $usuario["direccion"],
                        "provincia" => $usuario["provincia"],
                        "canton" => $usuario["canton"],
                        "parroquia" => $usuario["parroquia"],
                        "genero" => $usuario["genero"],
                        "fechaNacimiento" => $usuario["fechaNacimiento"],
                        "estadoCivil" => $usuario["estadoCivil"],
                        "nacionalidad" => $usuario["nacionalidad"],
                        "cargo" => $usuario["cargo"],
                        "institucion" => $usuario["institucion"],
                        "fechaCreacion" => $usuario["fechaCreacion"],
                        "ultimoAcceso" => $usuario["ultimoAcceso"],
                        "estado" => $usuario["estado"]
                    ]); ?>'>
                        <td>
                            <?php if (!empty($usuario["fotoPerfil"])): ?>
                                <img src="<?php echo $usuario["fotoPerfil"]; ?>" alt="Foto de perfil" class="user-foto">
                            <?php else: ?>
                                <div class="user-foto icon"><i class="fas fa-user"></i></div>
                            <?php endif; ?>
                        </td>
                        <td class="user-nombre"><?php echo htmlspecialchars($usuario["nombreUsuario"]); ?></td>
                        <td><span class="user-nombre"><?php echo htmlspecialchars($usuario["nombres"]); ?></span> <span class="user-apellidos"><?php echo htmlspecialchars($usuario["apellidos"]); ?></span></td>
                        <td>
                            <?php
                            $roles = [1 => 'Administrador', 2 => 'Entidad Encargada', 3 => 'Supervisor', 4 => 'Operador', 5 => 'Consultor', 6 => 'Usuario Estándar'];
                            echo isset($roles[$usuario["idRol"]]) ? $roles[$usuario["idRol"]] : $usuario["idRol"];
                            ?>
                        </td>
                        <td><?php echo htmlspecialchars($usuario["correo"]); ?></td>
                        <td><span class="user-estado <?php echo $usuario["estado"] === 'A' ? '' : 'inactivo'; ?>"><?php echo $usuario["estado"] === 'A' ? 'Activo' : 'Inactivo'; ?></span></td>
                        <td>
                            <div class="acciones">
                                <button class="icon-btn detalles-btn" title="Ver Detalles"><i class="fas fa-eye"></i></button>
                                <?php if(isset($_SESSION['usuario']) && $_SESSION['usuario']['idRol'] == 1): ?>
                                    <button class="icon-btn" title="Editar" onclick="editarUsuario(<?php echo $usuario['idUsuario']; ?>);">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <form method="post" action="Usuarios.php" style="display:inline;" onsubmit="return confirmarEliminacion(event, <?php echo $usuario['idUsuario']; ?>);">
                                        <input type="hidden" name="delete_id" value="<?php echo $usuario['idUsuario']; ?>">
                                        <button type="submit" class="icon-btn delete" title="Eliminar"><i class="fas fa-trash"></i></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php 
                // Incluir CSS de paginación
                echo PaginationHelper::getPaginationCSS();
                
                // Mostrar controles de paginación
                $paginationParams = PaginationHelper::getCurrentParams();
                echo PaginationHelper::renderPaginationControls($pagination, 'Usuarios.php', $paginationParams);
                ?>
            </div>
        </div>
        <!-- Modal Detalles -->
        <div class="modal-overlay" id="modalOverlay">
            <div class="modal">
                <button class="modal-close" id="closeModalBtn">×</button>
                <div class="modal-header" id="modalHeader"></div>
                <div class="modal-details" id="modalDetails"></div>
            </div>
        </div>

        <script>
            // Modal de detalles
            const modalOverlay = document.getElementById('modalOverlay');
            const closeModalBtn = document.getElementById('closeModalBtn');
            const modalHeader = document.getElementById('modalHeader');
            const modalDetails = document.getElementById('modalDetails');
            // Campos agrupados para el modal (dos por línea)
            const campos = [
                { label: 'Usuario', key: 'usuario' },
                { label: 'Rol', key: 'rol' },
                { label: 'Cédula', key: 'cedula' },
                { label: 'Correo', key: 'correo' },
                { label: 'Teléfono Celular', key: 'telefonoCelular' },
                { label: 'Teléfono Fijo', key: 'telefonoFijo' },
                { label: 'Dirección', key: 'direccion' },
                { label: 'Provincia', key: 'provincia' },
                { label: 'Cantón', key: 'canton' },
                { label: 'Parroquia', key: 'parroquia' },
                { label: 'Género', key: 'genero' },
                { label: 'Fecha de Nacimiento', key: 'fechaNacimiento' },
                { label: 'Estado Civil', key: 'estadoCivil' },
                { label: 'Nacionalidad', key: 'nacionalidad' },
                { label: 'Cargo', key: 'cargo' },
                { label: 'Institución', key: 'institucion' },
                { label: 'Fecha de Creación', key: 'fechaCreacion' },
                { label: 'Último Acceso', key: 'ultimoAcceso' },
                { label: 'Estado', key: 'estado' }
            ];
            // Agrupar los campos de dos en dos para mostrar en una línea
            function agruparCampos(campos) {
                let grupos = [];
                for(let i=0; i < campos.length; i += 2) {
                    let grupo = [campos[i]];
                    if(campos[i+1]) grupo.push(campos[i+1]);
                    grupos.push(grupo);
                }
                return grupos;
            }
            function showUserDetails(user) {
                let fotoHtml = '';
                if (user.foto) {
                    fotoHtml = `<img src="${user.foto}" class="user-foto" alt="Foto de perfil">`;
                } else {
                    fotoHtml = `<div class="user-foto icon"><i class="fas fa-user"></i></div>`;
                }
                modalHeader.innerHTML = `
                ${fotoHtml}
                <div>
                    <div class="modal-title">${user.nombres} ${user.apellidos}</div>
                    <div style="color: var(--color3); font-weight:500; font-size:1.01em;">${user.usuario} • ${user.rol}</div>
                </div>
            `;
                let detailsHtml = '';
                const grupos = agruparCampos(campos);
                grupos.forEach(grupo => {
                    detailsHtml += `<div class="modal-details-row-group">`;
                    grupo.forEach(campo => {
                        let val = user[campo.key] || '-';
                        if (campo.key === 'estado') {
                            val = val === 'A'
                                ? '<span class="user-estado">Activo</span>'
                                : '<span class="user-estado inactivo">Inactivo</span>';
                        }
                        detailsHtml += `
                        <div class="modal-details-row">
                            <span class="modal-details-label">${campo.label}:</span>
                            <span class="modal-details-value">${val}</span>
                        </div>
                    `;
                    });
                    detailsHtml += `</div>`;
                });
                modalDetails.innerHTML = detailsHtml;
                modalOverlay.classList.add('active');
            }
            // Eventos
            document.querySelectorAll('.detalles-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const tr = this.closest('tr');
                    const user = JSON.parse(tr.getAttribute('data-user'));
                    showUserDetails(user);
                });
            });
            closeModalBtn.addEventListener('click', () => {
                modalOverlay.classList.remove('active');
            });
            modalOverlay.addEventListener('click', (e) => {
                if (e.target === modalOverlay) {
                    modalOverlay.classList.remove('active');
                }
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    modalOverlay.classList.remove('active');
                }
            });
            
            // Función para mostrar mensajes
            function mostrarMensaje(mensaje, tipo) {
                // Crear elemento de mensaje
                const alertDiv = document.createElement('div');
                alertDiv.className = `alert alert-${tipo}`;
                alertDiv.innerHTML = `
                    <div class="flex items-center">
                        <i class="fas fa-${tipo === 'success' ? 'check' : 'exclamation-triangle'} mr-2"></i>
                        ${mensaje}
                    </div>
                `;
                
                document.body.appendChild(alertDiv);
                
                // Remover después de 5 segundos
                setTimeout(() => {
                    if (alertDiv.parentNode) {
                        alertDiv.remove();
                    }
                }, 5000);
            }
            
            // Función para confirmar eliminación
            function confirmarEliminacion(event, userId) {
                if (!confirm('¿Seguro que deseas desactivar este usuario?')) {
                    event.preventDefault();
                    return false;
                }
                return true;
            }
            
            // Función para editar usuario
            function editarUsuario(userId) {
                console.log('Editando usuario ID:', userId);
                const url = 'editar_usuario.php?id=' + userId;
                console.log('Navegando a:', url);
                window.location.href = url;
            }
            
            // Función para exportar usuarios a PDF
            function exportarUsuariosPDF() {
                window.open('export_pdf.php?type=usuarios', '_blank');
            }
        </script>

<?php
    $content = ob_get_clean();
    include BASE_PATH . 'views/Master.php';
    ?>
