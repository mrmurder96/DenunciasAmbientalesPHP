<?php
// Integrador/views/perfil_general.php
define('BASE_PATH', dirname(__DIR__) . '/');
$pageTitle = 'Perfil General';

ob_start();

// Mock role (change to false to simulate governmental entity)
$isAdmin = true;

// Mock data
$profile = [
    'name' => 'Alexandra Torres',
    'role' => $isAdmin ? 'Administrador' : 'Entidad Gubernamental',
    'email' => 'alexandra.torres@integrador.gov',
    'organization' => $isAdmin ? null : 'Ministerio de Ambiente',
    'bio' => 'Apasionada por la conservación ambiental y la justicia social. Liderando iniciativas para un Ecuador más verde.',
    'joined_date' => 'Enero 2023',
    'location' => 'Quito, Ecuador',
    'website' => 'www.ambiente.gob.ec',
    'social' => [
        'twitter' => 'https://twitter.com/ambiente_ec',
        'linkedin' => 'https://linkedin.com/company/ambiente-ec'
    ],
    'verified' => true,
    'photo' => 'https://via.placeholder.com/150',
    'cover' => 'https://via.placeholder.com/1000x300/427a35/316428?text=Cover+Gradient'
];
$stats = [
    'denuncias_managed' => 127,
    'entities_overseen' => $isAdmin ? 15 : 0,
    'active_cases' => 23
];
$activities = [
    ['date' => '2025-06-10', 'action' => 'Revisó la denuncia #ABC123: Contaminación en Río Machángara'],
    ['date' => '2025-06-09', 'action' => 'Actualizó el estado de la denuncia #DEF456 a "Resuelto"'],
    ['date' => '2025-06-01', 'action' => 'Actualizó los datos del perfil']
];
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
            --color-dark-bg: #1a2a1c;
            --color-dark-card: #2a3a2c;
            --color-dark-text: #e0e0e0;
            --transition: all 0.3s ease;
        }

        body {
            animation: gradient 15s ease infinite;
            font-family: 'Segoe UI', Tahoma, Roboto, sans-serif;
            color: #333;
        }

        body.dark-mode {
            background: #222;
            color: var(--color-dark-text);
        }

        body.dark-mode .card, body.dark-mode .profile-header, body.dark-mode .tab-content {
            background-color: var(--color-dark-card);
            color: var(--color-dark-text);
        }

        body.dark-mode .profile-container {
            background-color: var(--color-dark-bg);
        }

        @keyframes gradient {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        @property --scroll {
            syntax: '<number>';
            inherits: false;
            initial-value: 0;
        }

        .profile-container {
            max-width: 1000px;
            margin: 2rem auto;
            padding: 1rem;
            background-color: rgba(255, 255, 255, 0.95);
            border-radius: 16px;
            box-shadow: 0 10px 20px rgba(0, 33, 0, 0.2);
            position: relative;
            overflow: hidden;
        }

        .profile-header {
            position: relative;
            height: 300px;
            border-radius: 16px 16px 0 0;
            overflow: hidden;
        }

        .cover-photo {
            width: 100%;
            height: 100%;
            object-fit: cover;
            position: absolute;
            top: 0;
            left: 0;
            transition: transform 0.5s ease;
        }

        .cover-photo.parallax {
            transform: translateY(calc(-50px * var(--scroll, 0)));
}

        .profile-picture {
            position: absolute;
            bottom: -80px;
            left: 2rem;
            width: 160px;
            height: 160px;
            border-radius: 50%;
            overflow: hidden;
            border: 5px solid var(--color-white);
            box-shadow: 0 0 20px rgba(66, 122, 53, 0.5);
            animation: glow 2s ease-in-out infinite;
        }

        .profile-picture img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        @keyframes glow {
            0% { box-shadow: 0 0 10px rgba(66, 122, 53, 0.3); }
            50% { box-shadow: 0 0 20px rgba(66, 122, 53, 0.6); }
            100% { box-shadow: 0 0 10px rgba(66, 122, 53, 0.3); }
        }

        .profile-info {
            margin-top: 100px;
            padding: 2rem;
            text-align: left;
        }

        .profile-info h1 {
            font-size: 2.5rem;
            color: var(--color3);
            margin-bottom: 0.5rem;
            animation: fadeIn 0.5s ease;
        }

        .profile-info .role {
            font-size: 1.25rem;
            color: #666;
            margin-bottom: 1rem;
        }

        .verified-badge {
            display: inline-flex;
            align-items: center;
            background-color: var(--color1);
            color: var(--color-white);
            padding: 0.3rem 0.8rem;
            border-radius: 12px;
            font-size: 0.875rem;
            margin-left: 1rem;
        }

        .edit-btn {
            background-color: var(--color2);
            color: var(--color-white);
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
        }

        .edit-btn:hover {
            background-color: var(--color1);
            transform: translateY(-3px);
        }

        /* Script para el efecto parallax */
        <script>
        document.addEventListener('DOMContentLoaded', () => {
            const coverPhoto = document.querySelector('.cover-photo');
            if (coverPhoto) {
                window.addEventListener('scroll', () => {
                    const scrolled = window.scrollY;
                    const maxScroll = 500;
                    const scrollFraction = Math.min(scrolled / maxScroll, 1);
                    coverPhoto.style.setProperty('--scroll', scrollFraction);
                });
            }
        });
        </script>

        .dark-mode-toggle {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--color-white);
        }

        .card {
            background-color: var(--color-white);
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 15px rgba(0, 33, 0, 0.1);
            animation: fadeIn 0.5s ease;
        }

        .tab-nav {
            display: flex;
            border-bottom: 2px solid #e0e0e0;
            margin-bottom: 2rem;
        }

        .tab-btn {
            padding: 1rem 2rem;
            background: none;
            border: none;
            font-size: 1.125rem;
            font-weight: 600;
            color: #666;
            cursor: pointer;
            transition: var(--transition);
        }

        .tab-btn.active, .tab-btn:hover {
            color: var(--color3);
            border-bottom: 3px solid var(--color1);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .detail-item {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }

        .detail-item label {
            font-weight: 600;
            color: var(--color3);
            width: 150px;
            flex-shrink: 0;
        }

        .detail-item span, .detail-item a {
            color: #555;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .stat-card {
            background-color: rgba(66, 122, 53, 0.1);
            padding: 1.5rem;
            border-radius: 8px;
            text-align: center;
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0, 33, 0, 0.2);
        }

        .stat-card .number {
            font-size: 2rem;
            color: var(--color3);
            font-weight: 700;
        }

        .stat-card .label {
            font-size: 1rem;
            color: #666;
        }

        .activity-timeline {
            position: relative;
            padding-left: 2rem;
        }

        .activity-item {
            position: relative;
            margin-bottom: 1.5rem;
            padding-left: 1.5rem;
            animation: fadeIn 0.5s ease;
        }

        .activity-item::before {
            content: '';
            position: absolute;
            left: -1.5rem;
            top: 0;
            width: 10px;
            height: 10px;
            background-color: var(--color1);
            border-radius: 50%;
        }

        .activity-item::after {
            content: '';
            position: absolute;
            left: -1.35rem;
            top: 10px;
            bottom: -1.5rem;
            width: 2px;
            background-color: #e0e0e0;
        }

        .activity-item:last-child::after {
            display: none;
        }

        .activity-item .date {
            font-size: 0.875rem;
            color: #888;
            margin-bottom: 0.25rem;
        }

        .activity-item .action {
            font-size: 1rem;
            color: #333;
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
        }

        body.dark-mode .modal {
            background-color: var(--color-dark-card);
            color: var(--color-dark-text);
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

        .modal-btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            background-color: var(--color2);
            color: var(--color-white);
            transition: var(--transition);
        }

        .modal-btn:hover {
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

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 768px) {
            .profile-header {
                height: 200px;
            }

            .profile-picture {
                width: 120px;
                height: 120px;
                bottom: -60px;
                left: 1rem;
            }

            .profile-info {
                margin-top: 80px;
                padding: 1rem;
            }

            .profile-info h1 {
                font-size: 1.75rem;
            }

            .tab-nav {
                flex-wrap: wrap;
            }

            .tab-btn {
                flex: 1;
                text-align: center;
            }
        }
    </style>

    <div class="profile-container">
        <!-- Dark Mode Toggle -->
        <button class="dark-mode-toggle" id="darkModeToggle" aria-label="Toggle Dark Mode">
            <i class="fas fa-moon"></i>
        </button>

        <!-- Profile Header -->
        <div class="profile-header">
            <img src="/../Integrador/public/IMG/cineplex_logo.png" alt="Cover Photo" class="cover-photo parallax">
            <div class="profile-picture">
                <img src="/../Integrador/public/IMG/default-user.png" alt="Profile Picture">
            </div>
        </div>

        <!-- Profile Info -->
        <div class="profile-info">
            <h1><?php echo htmlspecialchars($profile['name']); ?>
                <?php if ($profile['verified']): ?>
                    <span class="verified-badge"><i class="fas fa-check-circle"></i> Verificado</span>
                <?php endif; ?>
            </h1>
            <p class="role"><?php echo htmlspecialchars($profile['role']); ?><?php echo $profile['organization'] ? ' @ ' . htmlspecialchars($profile['organization']) : ''; ?></p>
            <button class="edit-btn" id="editProfileBtn"><i class="fas fa-edit"></i> Editar Perfil</button>
        </div>

        <!-- Tabs -->
        <div class="tab-nav">
            <button class="tab-btn active" data-tab="overview">Resumen</button>
            <button class="tab-btn" data-tab="stats">Estadísticas</button>
            <button class="tab-btn" data-tab="activity">Actividad</button>
        </div>

        <!-- Tab Contents -->
        <div class="card">
            <!-- Overview -->
            <div class="tab-content active" id="overview">
                <h2 class="text-2xl font-semibold text-[var(--color3)] mb-4">Resumen</h2>
                <div class="detail-item">
                    <label>Correo:</label>
                    <span><?php echo htmlspecialchars($profile['email']); ?></span>
                </div>
                <?php if ($profile['organization']): ?>
                    <div class="detail-item">
                        <label>Organización:</label>
                        <span><?php echo htmlspecialchars($profile['organization']); ?></span>
                    </div>
                <?php endif; ?>
                <div class="detail-item">
                    <label>Biografía:</label>
                    <span><?php echo htmlspecialchars($profile['bio']); ?></span>
                </div>
                <div class="detail-item">
                    <label>Fecha de Ingreso:</label>
                    <span><?php echo htmlspecialchars($profile['joined_date']); ?></span>
                </div>
                <div class="detail-item">
                    <label>Ubicación:</label>
                    <span><?php echo htmlspecialchars($profile['location']); ?></span>
                </div>
                <div class="detail-item">
                    <label>Sitio Web:</label>
                    <a href="<?php echo htmlspecialchars($profile['website']); ?>" target="_blank"><?php echo htmlspecialchars($profile['website']); ?></a>
                </div>
                <div class="detail-item">
                    <label>Redes Sociales:</label>
                    <span>
                    <?php if ($profile['social']['twitter']): ?>
                        <a href="<?php echo htmlspecialchars($profile['social']['twitter']); ?>" target="_blank"><i class="fab fa-twitter"></i></a>
                    <?php endif; ?>
                        <?php if ($profile['social']['linkedin']): ?>
                            <a href="<?php echo htmlspecialchars($profile['social']['linkedin']); ?>" target="_blank"><i class="fab fa-linkedin"></i></a>
                        <?php endif; ?>
                </span>
                </div>
            </div>

            <!-- Stats -->
            <div class="tab-content" id="stats">
                <h2 class="text-2xl font-semibold text-[var(--color3)] mb-4">Estadísticas</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="number" data-count="<?php echo $stats['denuncias_managed']; ?>">0</div>
                        <div class="label">Denuncias Gestionadas</div>
                    </div>
                    <?php if ($isAdmin): ?>
                        <div class="stat-card">
                            <div class="number" data-count="<?php echo $stats['entities_overseen']; ?>">0</div>
                            <div class="label">Entidades Supervisadas</div>
                        </div>
                    <?php endif; ?>
                    <div class="stat-card">
                        <div class="number" data-count="<?php echo $stats['active_cases']; ?>">0</div>
                        <div class="label">Casos Activos</div>
                    </div>
                </div>
            </div>

            <!-- Activity -->
            <div class="tab-content" id="activity">
                <h2 class="text-2xl font-semibold text-[var(--color3)] mb-4">Actividad Reciente</h2>
                <div class="activity-timeline">
                    <?php foreach ($activities as $activity): ?>
                        <div class="activity-item">
                            <div class="date"><?php echo htmlspecialchars($activity['date']); ?></div>
                            <div class="action"><?php echo htmlspecialchars($activity['action']); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Modal for Edit Profile -->
        <div class="modal-overlay" id="modalOverlay"></div>
        <div class="modal" id="editModal">
            <h3>Editar Perfil</h3>
            <form id="editProfileForm">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Foto de Perfil</label>
                    <input type="file" accept="image/*" class="input-focus w-full p-2 border rounded">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Nombre *</label>
                    <input type="text" name="name" class="input-focus w-full p-2 border rounded" value="<?php echo htmlspecialchars($profile['name']); ?>" required>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Biografía</label>
                    <textarea name="bio" class="input-focus w-full p-2 border rounded" rows="4"><?php echo htmlspecialchars($profile['bio']); ?></textarea>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Sitio Web</label>
                    <input type="url" name="website" class="input-focus w-full p-2 border rounded" value="<?php echo htmlspecialchars($profile['website']); ?>">
                </div>
                <div class="flex justify-end gap-4">
                    <button type="button" class="modal-btn" id="cancelEditBtn">Cancelar</button>
                    <button type="submit" class="modal-btn">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Dark Mode Toggle
        const darkModeToggle = document.getElementById('darkModeToggle');
        darkModeToggle.addEventListener('click', () => {
            document.body.classList.toggle('dark-mode');
            darkModeToggle.innerHTML = document.body.classList.contains('dark-mode') ?
                '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
        });

        // Parallax Effect
        window.addEventListener('scroll', () => {
            const scroll = window.scrollY / 500;
            document.documentElement.style.setProperty('--scroll', scroll);
        });

        // Tab Switching
        const tabButtons = document.querySelectorAll('.tab-btn');
        const tabContents = document.querySelectorAll('.tab-content');
        tabButtons.forEach(button => {
            button.addEventListener('click', () => {
                tabButtons.forEach(btn => btn.classList.remove('active'));
                tabContents.forEach(content => content.classList.remove('active'));
                button.classList.add('active');
                document.getElementById(button.dataset.tab).classList.add('active');
            });
        });

        // Animated Stats
        const statNumbers = document.querySelectorAll('.stat-card .number');
        statNumbers.forEach(number => {
            const target = parseInt(number.dataset.count);
            let current = 0;
            const increment = target / 50;
            const updateNumber = () => {
                if (current < target) {
                    current += increment;
                    number.textContent = Math.round(current);
                    requestAnimationFrame(updateNumber);
                } else {
                    number.textContent = target;
                }
            };
            updateNumber();
        });

        // Edit Profile Modal
        const editProfileBtn = document.getElementById('editProfileBtn');
        const editModal = document.getElementById('editModal');
        const modalOverlay = document.getElementById('modalOverlay');
        const cancelEditBtn = document.getElementById('cancelEditBtn');
        const editProfileForm = document.getElementById('editProfileForm');

        editProfileBtn.addEventListener('click', () => {
            modalOverlay.style.display = 'block';
            editModal.style.display = 'block';
        });

        cancelEditBtn.addEventListener('click', () => {
            modalOverlay.style.display = 'none';
            editModal.style.display = 'none';
        });

        modalOverlay.addEventListener('click', () => {
            modalOverlay.style.display = 'none';
            editModal.style.display = 'none';
        });

        editProfileForm.addEventListener('submit', (e) => {
            e.preventDefault();
            alert('Perfil actualizado correctamente (simulación).');
            modalOverlay.style.display = 'none';
            editModal.style.display = 'none';
        });

        // Mock Profile Picture Upload
        document.querySelector('input[type="file"]').addEventListener('change', (e) => {
            alert('Foto de perfil cargada (simulación).');
        });
    </script>

<?php
$content = ob_get_clean();
include BASE_PATH . 'views/Master.php';
?>
