if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__) . '/');
} // Apunta a Integrador/
<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__) . '/');
} // Apunta a Integrador/
$pageTitle = 'Perfil Administrador';
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['idRol'] != 1) {
    header('Location: login.php');
    exit;
}
$userData = $_SESSION['usuario'];
ob_start();
?>

    <link rel="stylesheet" href="/Integrador/public/CSS/registrar_denuncia.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --color1: #4CAF50; /* Verde principal */
            --color2: #388E3C; /* Verde oscuro */
            --color3: #2E7D32; /* Verde más oscuro */
            --color4: #1B5E20; /* Verde profundo */
            --color5: #0D2F10; /* Verde casi negro */
            --color-white: #ffffff;
            --color-accent: #FFCA28; /* Amarillo para acentos */
            --transition: all 0.3s ease;
            --shadow: 0 8px 20px rgba(0, 33, 0, 0.15);
            --border-radius: 12px;
        }

        @keyframes gradient {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: linear-gradient(-45deg, var(--color1), var(--color2), var(--color3), var(--color4));
            background-size: 400%;
            animation: gradient 15s ease infinite;
            color: #333;
            line-height: 1.6;
        }

        .profile-container {
            max-width: 900px;
            margin: 0 auto;
            padding: 2rem;
            animation: slideIn 0.5s ease;
        }

        .card {
            background-color: var(--color-white);
            border-radius: var(--border-radius);
            padding: 2.5rem;
            box-shadow: var(--shadow);
            transition: var(--transition);
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 24px rgba(0, 33, 0, 0.2);
        }

        .section-title {
            color: var(--color3);
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .profile-picture {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--color1);
            box-shadow: 0 4px 10px rgba(0, 33, 0, 0.1);
        }

        .profile-name {
            color: var(--color3);
            font-size: 2rem;
            font-weight: 700;
        }

        .profile-role {
            color: var(--color2);
            font-size: 1.2rem;
            font-weight: 500;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .info-item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .info-item label {
            font-weight: 600;
            color: var(--color3);
            font-size: 0.9rem;
        }

        .info-item span {
            color: #555;
            font-size: 1rem;
        }

        @media (max-width: 768px) {
            .profile-container {
                padding: 1rem;
            }
            .card {
                padding: 1.5rem;
            }
            .profile-header {
                flex-direction: column;
                align-items: flex-start;
            }
            .profile-picture {
                width: 100px;
                height: 100px;
            }
            .info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

<?php
// Datos de ejemplo (reemplazar con datos reales desde el backend)
// ...existing code...
?>

    <div class="profile-container">
        <div class="card">
            <div class="profile-header">
                <img src="<?php echo htmlspecialchars($userData['fotoPerfil']); ?>" alt="Foto de Perfil" class="profile-picture">
                <div>
                    <h2 class="profile-name"><?php echo htmlspecialchars($userData['nombres'] . ' ' . $userData['apellidos']); ?></h2>
                    <p class="profile-role"><?php echo htmlspecialchars($userData['cargo']); ?> - <?php echo htmlspecialchars($userData['institucion']); ?></p>
                </div>
            </div>
            <div class="section-title">Información Personal</div>
            <div class="info-grid">
                <div class="info-item">
                    <label>ID de Usuario</label>
                    <span><?php echo htmlspecialchars($userData['idUsuario']); ?></span>
                </div>
                <div class="info-item">
                    <label>Correo Electrónico</label>
                    <span><?php echo htmlspecialchars($userData['correo']); ?></span>
                </div>
                <div class="info-item">
                    <label>Teléfono Celular</label>
                    <span><?php echo htmlspecialchars($userData['telefonoCelular']); ?></span>
                </div>
                <div class="info-item">
                    <label>Teléfono Fijo</label>
                    <span><?php echo htmlspecialchars($userData['telefonoFijo'] ?: 'No especificado'); ?></span>
                </div>
                <div class="info-item">
                    <label>Dirección</label>
                    <span><?php echo htmlspecialchars($userData['direccion']); ?></span>
                </div>
                <div class="info-item">
                    <label>Provincia</label>
                    <span><?php echo htmlspecialchars($userData['provincia']); ?></span>
                </div>
                <div class="info-item">
                    <label>Cantón</label>
                    <span><?php echo htmlspecialchars($userData['canton']); ?></span>
                </div>
                <div class="info-item">
                    <label>Parroquia</label>
                    <span><?php echo htmlspecialchars($userData['parroquia']); ?></span>
                </div>
                <div class="info-item">
                    <label>Género</label>
                    <span><?php echo htmlspecialchars($userData['genero']); ?></span>
                </div>
                <div class="info-item">
                    <label>Fecha de Nacimiento</label>
                    <span><?php echo htmlspecialchars($userData['fechaNacimiento']); ?></span>
                </div>
                <div class="info-item">
                    <label>Estado Civil</label>
                    <span><?php echo htmlspecialchars($userData['estadoCivil']); ?></span>
                </div>
                <div class="info-item">
                    <label>Nacionalidad</label>
                    <span><?php echo htmlspecialchars($userData['nacionalidad']); ?></span>
                </div>
                <div class="info-item">
                    <label>Fecha de Creación</label>
                    <span><?php echo htmlspecialchars($userData['fechaCreacion']); ?></span>
                </div>
                <div class="info-item">
                    <label>Último Acceso</label>
                    <span><?php echo htmlspecialchars($userData['ultimoAcceso']); ?></span>
                </div>
                <div class="info-item">
                    <label>Estado</label>
                    <span><?php echo htmlspecialchars($userData['estado']); ?></span>
                </div>
            </div>
        </div>
    </div>

<?php
$content = ob_get_clean();
include BASE_PATH . 'views/Master.php';
?>
