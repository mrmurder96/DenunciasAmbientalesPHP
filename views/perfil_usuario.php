<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__) . '/');
}
$pageTitle = 'Perfil de Usuario';

if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['idRol'] != 2) {
    header('Location: login.php');
    exit;
}

$user = $_SESSION['usuario'];

require_once BASE_PATH . 'controllers/DenunciasController.php';
require_once BASE_PATH . 'controllers/CategoriasDenunciasController.php';
require_once BASE_PATH . 'utils/db.php';

$denunciasController = new DenunciasController();
$categoriasController = new CategoriasDenunciasController();

// Obtener datos dinámicos de la base de datos
$categorias = $categoriasController->index();
$estados = ['Pendiente', 'En Proceso', 'Resuelto', 'Cerrado']; // Estados estándar del sistema

$incidencias = array_map(function($d) {
    return [
        'id' => $d['idDenuncia'],
        'title' => $d['titulo'],
        'category' => $d['idSubcategoria'],
        'date' => $d['fechaPresentacion'],
        'status' => $d['estadoDenuncia'],
        'tracking_code' => $d['codigoSeguimiento'],
        'description' => $d['descripcion'],
        'location' => $d['lugarDescripcion'],
        'lat' => $d['latitud'],
        'lng' => $d['longitud'],
        'images' => [],
        'video' => null
    ];
}, array_filter($denunciasController->index(), function($d) use ($user) {
    return $d['asignadoA'] == $user['idUsuario'];
}));
?>

    <link rel="stylesheet" href="/Integrador/public/CSS/registrar_denuncia.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --color1: #427a35;
            --color2: #316428;
            --color3: #214e1b;
            --color4: #10370d;
            --color5: #002100;
            --color-white: #ffffff;
            --transition: all 0.3s ease;
        }

        @keyframes gradient {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .profile-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        .card {
            background-color: var(--color-white);
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 5px 15px rgba(0, 33, 0, 0.1);
            margin-bottom: 2rem;
            animation: fadeIn 0.5s ease;
        }

        .card h2 {
            color: var(--color3);
            font-size: 1.75rem;
            margin-bottom: 1.5rem;
        }

        .btn-hover {
            background-color: var(--color2);
            color: white;
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }

        .btn-hover:hover {
            background-color: var(--color1);
            transform: translateY(-3px);
        }

        .input-focus {
            padding: 0.8rem;
            border: 1px solid #ccc;
            border-radius: 6px;
            width: 100%;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }

        .input-focus:focus {
            border-color: var(--color2);
            box-shadow: 0 0 0 3px rgba(49, 100, 40, 0.3);
            outline: none;
        }

        .error {
            color: #dc3545;
            font-size: 0.875rem;
            margin-top: 0.25rem;
            display: none;
        }

        .filter-group {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        .filter-input {
            padding: 0.8rem;
            border: 1px solid #ccc;
            border-radius: 6px;
            width: 200px;
        }

        .incidencia-card {
            background-color: rgba(255, 255, 255, 0.9);
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: var(--transition);
            box-shadow: 0 3px 10px rgba(0, 33, 0, 0.1);
        }

        .incidencia-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0, 33, 0, 0.2);
        }

        .incidencia-info {
            flex-grow: 1;
        }

        .incidencia-info h3 {
            color: var(--color3);
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
        }

        .incidencia-info p {
            color: #555;
            margin-bottom: 0.25rem;
        }

        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 12px;
            font-size: 0.875rem;
            font-weight: 600;
            margin-left: 1rem;
        }

        .status-pendiente {
            background-color: #ffc107;
            color: #333;
        }

        .status-enviado {
            background-color: #17a2b8;
            color: white;
        }

        .status-resuelto {
            background-color: var(--color1);
            color: white;
        }

        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 33, 0, 0.7);
            z-index: 1002;
            display: none;
        }

        .modal {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background-color: var(--color-white);
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            max-width: 500px;
            width: 90%;
            z-index: 1003;
            animation: fadeIn 0.5s ease;
            text-align: center;
            display: none;
        }

        .modal h3 {
            color: var(--color3);
            margin-bottom: 1rem;
            font-size: 1.5rem;
        }

        .modal p {
            color: #555;
            margin-bottom: 1rem;
        }

        .modal-buttons {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .modal-btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }

        .modal-btn.close {
            background-color: var(--color4);
            color: white;
        }

        .modal-btn.close:hover {
            background-color: var(--color3);
            transform: translateY(-3px);
        }

        .modal-btn.details {
            background-color: var(--color2);
            color: white;
        }

        .modal-btn.details:hover {
            background-color: var(--color1);
            transform: translateY(-3px);
        }

        .hidden {
            display: none;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(66, 122, 53, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(66, 122, 53, 0); }
            100% { box-shadow: 0 0 0 0 rgba(66, 122, 53, 0); }
        }
    </style>

    <div class="profile-container">
        <!-- Encabezado -->
        <header class="text-center mb-12">
            <h1 class="text-4xl font-extrabold text-[var(--color3)] animate-pulse">Perfil de Usuario</h1>
            <p class="text-black-100 mt-3 text-lg">Revisa y gestiona tus datos personales y denuncias ambientales.</p>
        </header>

        <!-- Modales -->
        <div class="modal-overlay" id="modalOverlay"></div>
        <div class="modal" id="editModal">
            <h3>Información Actualizada</h3>
            <p>Tus datos personales han sido actualizados correctamente.</p>
            <div class="modal-buttons">
                <button class="modal-btn close" id="closeEditModalBtn">Cerrar</button>
            </div>
        </div>
        <div class="modal" id="detailsModal">
            <h3>Detalles de la Denuncia</h3>
            <div id="modalContent"></div>
            <div class="modal-buttons">
                <button class="modal-btn close" id="closeDetailsModalBtn">Cerrar</button>
                <button class="modal-btn details" id="viewFullDetailsBtn">Ver Detalles Completos</button>
            </div>
        </div>

        <!-- Información Personal -->
        <div class="card">
            <h2 class="text-2xl font-semibold text-[var(--color3)] mb-4">Información Personal</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Nombre Completo</label>
                    <p class="text-gray-600"><?php echo htmlspecialchars($user['name']); ?></p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Cédula</label>
                    <p class="text-gray-600"><?php echo htmlspecialchars($user['cedula']); ?></p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Correo Electrónico</label>
                    <p class="text-gray-600"><?php echo htmlspecialchars($user['email']); ?></p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Teléfono</label>
                    <p class="text-gray-600"><?php echo htmlspecialchars($user['phone']); ?></p>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700">Dirección</label>
                    <p class="text-gray-600"><?php echo htmlspecialchars($user['address']); ?></p>
                </div>
            </div>
            <button class="btn-hover mt-4" id="editInfoBtn"><i class="fas fa-edit"></i> Editar Información</button>
        </div>

        <!-- Formulario de Edición -->
        <div class="card hidden" id="editForm">
            <h2 class="text-2xl font-semibold text-[var(--color3)] mb-4">Editar Información Personal</h2>
            <form id="editProfileForm">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Nombre Completo *</label>
                        <input type="text" name="name" class="input-focus" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                        <p class="error">Este campo es obligatorio</p>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Correo Electrónico</label>
                        <input type="email" name="email" class="input-focus" value="<?php echo htmlspecialchars($user['email']); ?>">
                        <p class="error">Correo inválido</p>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Teléfono *</label>
                        <input type="text" name="phone" class="input-focus" value="<?php echo htmlspecialchars($user['phone']); ?>" maxlength="10" required>
                        <p class="error">El teléfono debe tener 10 dígitos numéricos</p>
                    </div>
                    <div class="mb-4 sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Dirección</label>
                        <input type="text" name="address" class="input-focus" value="<?php echo htmlspecialchars($user['address']); ?>">
                    </div>
                </div>
                <div class="flex justify-end gap-4 mt-4">
                    <button type="button" class="btn-hover" id="cancelEditBtn"><i class="fas fa-times"></i> Cancelar</button>
                    <button type="submit" class="btn-hover"><i class="fas fa-save"></i> Guardar</button>
                </div>
            </form>
        </div>

        <!-- Lista de Incidencias -->
        <div class="card">
            <h2 class="text-2xl font-semibold text-[var(--color3)] mb-4">Mis Denuncias</h2>
            <div class="filter-group">
                <select id="statusFilter" class="filter-input">
                    <option value="">Todos los Estados</option>
                    <?php foreach ($estados as $estado): ?>
                        <option value="<?php echo htmlspecialchars($estado); ?>"><?php echo htmlspecialchars($estado); ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="categoryFilter" class="filter-input">
                    <option value="">Todas las Categorías</option>
                    <?php foreach ($categorias as $categoria): ?>
                        <option value="<?php echo htmlspecialchars($categoria['nombreCategoria']); ?>"><?php echo htmlspecialchars($categoria['nombreCategoria']); ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="date" id="dateFilter" class="filter-input">
            </div>
            <div id="incidenciasContainer">
                <!-- Incidencias dinámicas aquí -->
            </div>
        </div>
    </div>

    <script>
        const incidencias = <?php echo json_encode($incidencias); ?>;

        // Rellenar incidencias
        function populateIncidencias(data) {
            const container = document.getElementById('incidenciasContainer');
            container.innerHTML = '';
            if (data.length === 0) {
                container.innerHTML = '<p class="text-gray-600">No hay denuncias que coincidan con los filtros.</p>';
                return;
            }
            data.forEach(incidencia => {
                const card = document.createElement('div');
                card.className = 'incidencia-card';
                card.innerHTML = `
                    <div class="incidencia-info">
                        <h3>${incidencia.title}</h3>
                        <p><strong>Código:</strong> ${incidencia.tracking_code}</p>
                        <p><strong>Categoría:</strong> ${incidencia.category}</p>
                        <p><strong>Fecha:</strong> ${incidencia.date}</p>
                    </div>
                    <div class="flex items-center">
                        <span class="status-badge status-${incidencia.status.toLowerCase()}">${incidencia.status}</span>
                        <button class="btn-hover view-details ml-4" data-id="${incidencia.id}">
                            <i class="fas fa-eye"></i> Ver Detalles
                        </button>
                    </div>
                `;
                container.appendChild(card);
            });

            // Agregar event listeners para detalles
            document.querySelectorAll('.view-details').forEach(button => {
                button.addEventListener('click', (e) => {
                    const id = e.target.closest('.view-details').dataset.id;
                    const incidencia = incidencias.find(d => d.id === id);
                    showDetailsModal(incidencia);
                });
            });
        }

        // Filtrar incidencias
        function filterIncidencias() {
            const status = document.getElementById('statusFilter').value;
            const category = document.getElementById('categoryFilter').value;
            const date = document.getElementById('dateFilter').value;

            const filtered = incidencias.filter(incidencia => {
                return (!status || incidencia.status === status) &&
                    (!category || incidencia.category === category) &&
                    (!date || incidencia.date === date);
            });

            populateIncidencias(filtered);
        }

        // Mostrar modal de detalles
        function showDetailsModal(incidencia) {
            const modalContent = document.getElementById('modalContent');
            modalContent.innerHTML = `
                <p><strong>Código:</strong> ${incidencia.tracking_code}</p>
                <p><strong>Título:</strong> ${incidencia.title}</p>
                <p><strong>Categoría:</strong> ${incidencia.category}</p>
                <p><strong>Estado:</strong> ${incidencia.status}</p>
                <p><strong>Fecha:</strong> ${incidencia.date}</p>
                <p><strong>Descripción:</strong> ${incidencia.description}</p>
                <p><strong>Ubicación:</strong> ${incidencia.location} (Lat: ${incidencia.lat}, Lng: ${incidencia.lng})</p>
                <p><strong>Evidencias:</strong> ${incidencia.images.length} imágenes, ${incidencia.video ? '1 video' : 'sin video'}</p>
            `;
            document.getElementById('modalOverlay').style.display = 'block';
            document.getElementById('detailsModal').style.display = 'block';

            // Configurar botón de detalles completos
            document.getElementById('viewFullDetailsBtn').onclick = () => openDetailsPage(incidencia);
        }

        // Abrir página de detalles completos
        function openDetailsPage(incidencia) {
            const detailsWindow = window.open('', '_blank');
            detailsWindow.document.write(`
                <!DOCTYPE html>
                <html lang="es">
                <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <title>Detalles de la Denuncia</title>
                    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
                    <style>
                        :root {
                            --color1: #427a35;
                            --color2: #316428;
                            --color3: #214e1b;
                            --color4: #10370d;
                            --color5: #002100;
                            --color-white: #ffffff;
                            --transition: all 0.3s ease;
                        }
                        body {
                            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                            max-width: 800px;
                            margin: 2rem auto;
                            padding: 1rem;
                            background: linear-gradient(-45deg, var(--color1), var(--color2), var(--color3), var(--color4));
                            background-size: 400%;
                            animation: gradient 15s ease infinite;
                            color: #333;
                            line-height: 1.6;
                        }
                        @keyframes gradient {
                            0% { background-position: 0% 50%; }
                            50% { background-position: 100% 50%; }
                            100% { background-position: 0% 50%; }
                        }
                        h1 {
                            color: var(--color3);
                            text-align: center;
                            margin-bottom: 2rem;
                            font-size: 2.5rem;
                            animation: fadeIn 0.5s ease;
                        }
                        .detail-section {
                            background-color: var(--color-white);
                            border-radius: 10px;
                            padding: 1.5rem;
                            margin-bottom: 1rem;
                            box-shadow: 0 5px 15px rgba(0, 33, 0, 0.1);
                            animation: fadeIn 0.5s ease;
                        }
                        .detail-section h2 {
                            color: var(--color2);
                            margin-bottom: 1rem;
                            font-size: 1.5rem;
                        }
                        .detail-item {
                            margin-bottom: 0.5rem;
                            display: flex;
                            align-items: flex-start;
                        }
                        .detail-item label {
                            font-weight: 600;
                            color: var(--color3);
                            width: 200px;
                            flex-shrink: 0;
                        }
                        .detail-item span {
                            flex-grow: 1;
                        }
                        .media-preview {
                            margin-top: 1rem;
                        }
                        .media-preview p {
                            color: #555;
                        }
                        @keyframes fadeIn {
                            from { opacity: 0; transform: translateY(20px); }
                            to { opacity: 1; transform: translateY(0); }
                        }
                    </style>
                </head>
                <body>
                    <h1>Detalles de la Denuncia</h1>
                    <div class="detail-section">
                        <h2>Información de la Denuncia</h2>
                        <div class="detail-item"><label>Código:</label><span>${incidencia.tracking_code}</span></div>
                        <div class="detail-item"><label>Título:</label><span>${incidencia.title}</span></div>
                        <div class="detail-item"><label>Categoría:</label><span>${incidencia.category}</span></div>
                        <div class="detail-item"><label>Fecha:</label><span>${incidencia.date}</span></div>
                        <div class="detail-item"><label>Estado:</label><span>${incidencia.status}</span></div>
                        <div class="detail-item"><label>Descripción:</label><span>${incidencia.description}</span></div>
                        <div class="detail-item"><label>Ubicación:</label><span>${incidencia.location}</span></div>
                        <div class="detail-item"><label>Coordenadas:</label><span>Lat: ${incidencia.lat}, Lng: ${incidencia.lng}</span></div>
                    </div>
                    <div class="detail-section">
                        <h2>Evidencias</h2>
                        <div class="media-preview">
                            <p>${incidencia.images.length} imágenes, ${incidencia.video ? '1 video' : 'sin video'}</p>
                        </div>
                    </div>
                </body>
                </html>
            `);
        }

        // Manejar formulario de edición
        const editInfoBtn = document.getElementById('editInfoBtn');
        const editForm = document.getElementById('editForm');
        const cancelEditBtn = document.getElementById('cancelEditBtn');
        const editProfileForm = document.getElementById('editProfileForm');

        editInfoBtn.addEventListener('click', () => {
            editForm.classList.remove('hidden');
            editInfoBtn.parentElement.classList.add('hidden');
        });

        cancelEditBtn.addEventListener('click', () => {
            editForm.classList.add('hidden');
            editInfoBtn.parentElement.classList.remove('hidden');
        });

        editProfileForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const form = e.target;
            const errors = form.querySelectorAll('.error');
            let isValid = true;

            errors.forEach(error => error.style.display = 'none');

            const name = form.name.value.trim();
            if (!name) {
                form.name.nextElementSibling.style.display = 'block';
                isValid = false;
            }

            const phone = form.phone.value;
            if (phone.length !== 10 || !/^\d+$/.test(phone)) {
                form.phone.nextElementSibling.style.display = 'block';
                isValid = false;
            }

            const email = form.email.value;
            if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                form.email.nextElementSibling.style.display = 'block';
                isValid = false;
            }

            if (isValid) {
                // Simular guardado (reemplazar con backend)
                document.getElementById('modalOverlay').style.display = 'block';
                document.getElementById('editModal').style.display = 'block';
                editForm.classList.add('hidden');
                editInfoBtn.parentElement.classList.remove('hidden');
            }
        });

        // Manejar modales
        document.getElementById('closeEditModalBtn').addEventListener('click', () => {
            document.getElementById('modalOverlay').style.display = 'none';
            document.getElementById('editModal').style.display = 'none';
        });

        document.getElementById('closeDetailsModalBtn').addEventListener('click', () => {
            document.getElementById('modalOverlay').style.display = 'none';
            document.getElementById('detailsModal').style.display = 'none';
        });

        document.getElementById('modalOverlay').addEventListener('click', () => {
            document.getElementById('modalOverlay').style.display = 'none';
            document.getElementById('editModal').style.display = 'none';
            document.getElementById('detailsModal').style.display = 'none';
        });

        // Event listeners para filtros
        document.getElementById('statusFilter').addEventListener('change', filterIncidencias);
        document.getElementById('categoryFilter').addEventListener('change', filterIncidencias);
        document.getElementById('dateFilter').addEventListener('change', filterIncidencias);

        // Inicializar incidencias
        populateIncidencias(incidencias);
    </script>

<?php
$content = ob_get_clean();
include BASE_PATH . 'views/Master.php';
?>
