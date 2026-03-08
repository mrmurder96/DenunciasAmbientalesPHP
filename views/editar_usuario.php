<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__) . '/');
}

$pageTitle = 'Editar Usuario';

// Verificar autorización
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['idRol'] != 1) {
    header('Location: Usuarios.php');
    exit;
}

require_once BASE_PATH . 'controllers/UsuariosController.php';
$controller = new UsuariosController();

$usuario = null;
$mensaje = '';
$tipoMensaje = '';

// Obtener usuario a editar
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $usuario = $controller->obtenerUsuarioPorId($id);
    if (!$usuario) {
        $mensaje = 'Usuario no encontrado.';
        $tipoMensaje = 'error';
    }
}

// Procesar edición
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $data = [
        'nombreUsuario' => trim($_POST['nombreUsuario']),
        'contrasena' => !empty($_POST['contrasena']) ? $_POST['contrasena'] : null,
        'idRol' => intval($_POST['idRol']),
        'cedula' => trim($_POST['cedula']),
        'nombres' => trim($_POST['nombres']),
        'apellidos' => trim($_POST['apellidos']),
        'correo' => trim($_POST['correo']),
        'telefonoCelular' => trim($_POST['telefonoCelular']),
        'telefonoFijo' => trim($_POST['telefonoFijo']),
        'direccion' => trim($_POST['direccion']),
        'genero' => trim($_POST['genero']),
        'fechaNacimiento' => trim($_POST['fechaNacimiento']),
        'estadoCivil' => trim($_POST['estadoCivil']),
        'nacionalidad' => trim($_POST['nacionalidad']),
        'provincia' => trim($_POST['provincia']),
        'canton' => trim($_POST['canton']),
        'parroquia' => trim($_POST['parroquia']),
        'cargo' => trim($_POST['cargo']),
        'institucion' => trim($_POST['institucion'])
    ];
    
    // Filtrar campos vacíos para evitar sobreescribir con nulos
    $data = array_filter($data, function($value) {
        return $value !== null && $value !== '';
    });
    
    $resultado = $controller->editar($id, $data);
    
    if (is_array($resultado) && isset($resultado['success']) && $resultado['success']) {
        $mensaje = 'Usuario editado correctamente';
        $tipoMensaje = 'success';
        // Recargar datos actualizados
        $usuario = $controller->obtenerUsuarioPorId($id);
    } else {
        $errorMsg = is_array($resultado) && isset($resultado['error']) ? $resultado['error'] : 'Error al editar el usuario.';
        $mensaje = $errorMsg;
        $tipoMensaje = 'error';
    }
}

if (!$usuario && !$mensaje) {
    $mensaje = 'ID de usuario no proporcionado';
    $tipoMensaje = 'error';
}

ob_start();
?>

    <!-- Contenido de la vista -->
    <div class="container mx-auto px-4 py-8">
        <?php if ($mensaje): ?>
            <div class="<?php echo $tipoMensaje == 'success' ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700'; ?> border px-4 py-3 rounded mb-6">
                <strong><?php echo $tipoMensaje == 'success' ? '¡Éxito!' : 'Error:'; ?></strong> <?php echo htmlspecialchars($mensaje); ?>
            </div>
            <?php if ($tipoMensaje == 'success'): ?>
                <script>
                    setTimeout(function() { 
                        window.location.href = 'Usuarios.php'; 
                    }, 2000);
                </script>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($usuario): ?>
        <div class="card p-6">
            <div class="mb-6">
                <h2 class="text-2xl font-bold text-gray-800">
                    <i class="fas fa-edit mr-2"></i>Editar Usuario
                </h2>
                <p class="text-gray-600">Modifica la información del usuario: <?php echo htmlspecialchars($usuario['nombres'] . ' ' . $usuario['apellidos']); ?></p>
            </div>
            
            <form method="POST" id="userForm">
                <!-- Sección de Información de Cuenta -->
                <div class="form-section">
                    <h3 class="text-lg font-medium text-gray-800 mb-4">Información de Cuenta</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <div>
                            <label for="idUsuario" class="block text-sm font-medium text-gray-700 mb-1">ID Usuario (Solo lectura)</label>
                            <input type="text" id="idUsuario" value="<?php echo htmlspecialchars($usuario['idUsuario']); ?>" class="form-input bg-gray-100" readonly>
                        </div>
                        <div>
                            <label for="nombreUsuario" class="block text-sm font-medium text-gray-700 mb-1 required-field">Nombre de Usuario</label>
                            <input type="text" id="nombreUsuario" name="nombreUsuario" value="<?php echo htmlspecialchars($usuario['nombreUsuario']); ?>" class="form-input" required>
                        </div>
                        <div>
                            <label for="contrasena" class="block text-sm font-medium text-gray-700 mb-1">Nueva Contraseña (Opcional)</label>
                            <input type="password" id="contrasena" name="contrasena" class="form-input" placeholder="Dejar vacío para mantener actual">
                        </div>
                        <div>
                            <label for="idRol" class="block text-sm font-medium text-gray-700 mb-1 required-field">Rol</label>
                            <select id="idRol" name="idRol" class="form-select" required>
                                <?php
                                require_once BASE_PATH . 'controllers/RolesController.php';
                                $rolesController = new RolesController();
                                $rolesDisponibles = $rolesController->index();
                                foreach ($rolesDisponibles as $rol) {
                                    if ($rol['estado'] == 'A') {
                                        $selected = ($usuario['idRol'] == $rol['idRol']) ? 'selected' : '';
                                        echo '<option value="' . htmlspecialchars($rol['idRol']) . '" ' . $selected . '>' . htmlspecialchars($rol['nombreRol']) . '</option>';
                                    }
                                }
                                ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Sección de Información Personal -->
                <div class="form-section">
                    <h3 class="text-lg font-medium text-gray-800 mb-4">Información Personal</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <div>
                            <label for="cedula" class="block text-sm font-medium text-gray-700 mb-1 required-field">Cédula</label>
                            <input type="text" id="cedula" name="cedula" value="<?php echo htmlspecialchars($usuario['cedula']); ?>" class="form-input" required>
                        </div>
                        <div>
                            <label for="nombres" class="block text-sm font-medium text-gray-700 mb-1 required-field">Nombres</label>
                            <input type="text" id="nombres" name="nombres" value="<?php echo htmlspecialchars($usuario['nombres']); ?>" class="form-input" required>
                        </div>
                        <div>
                            <label for="apellidos" class="block text-sm font-medium text-gray-700 mb-1 required-field">Apellidos</label>
                            <input type="text" id="apellidos" name="apellidos" value="<?php echo htmlspecialchars($usuario['apellidos']); ?>" class="form-input" required>
                        </div>
                        <div>
                            <label for="correo" class="block text-sm font-medium text-gray-700 mb-1 required-field">Correo Electrónico</label>
                            <input type="email" id="correo" name="correo" value="<?php echo htmlspecialchars($usuario['correo']); ?>" class="form-input" required>
                        </div>
                        <div>
                            <label for="telefonoCelular" class="block text-sm font-medium text-gray-700 mb-1 required-field">Teléfono Celular</label>
                            <input type="tel" id="telefonoCelular" name="telefonoCelular" value="<?php echo htmlspecialchars($usuario['telefonoCelular']); ?>" class="form-input" required>
                        </div>
                        <div>
                            <label for="telefonoFijo" class="block text-sm font-medium text-gray-700 mb-1">Teléfono Fijo</label>
                            <input type="tel" id="telefonoFijo" name="telefonoFijo" value="<?php echo htmlspecialchars($usuario['telefonoFijo']); ?>" class="form-input">
                        </div>
                        <div class="md:col-span-2">
                            <label for="direccion" class="block text-sm font-medium text-gray-700 mb-1 required-field">Dirección</label>
                            <input type="text" id="direccion" name="direccion" value="<?php echo htmlspecialchars($usuario['direccion']); ?>" class="form-input" required>
                        </div>
                        <div>
                            <label for="genero" class="block text-sm font-medium text-gray-700 mb-1 required-field">Género</label>
                            <select id="genero" name="genero" class="form-select" required>
                                <option value="M" <?php echo ($usuario['genero'] == 'M') ? 'selected' : ''; ?>>Masculino</option>
                                <option value="F" <?php echo ($usuario['genero'] == 'F') ? 'selected' : ''; ?>>Femenino</option>
                                <option value="O" <?php echo ($usuario['genero'] == 'O') ? 'selected' : ''; ?>>Otro</option>
                            </select>
                        </div>
                        <div>
                            <label for="fechaNacimiento" class="block text-sm font-medium text-gray-700 mb-1 required-field">Fecha de Nacimiento</label>
                            <input type="date" id="fechaNacimiento" name="fechaNacimiento" value="<?php echo htmlspecialchars($usuario['fechaNacimiento']); ?>" class="form-input" required>
                        </div>
                        <div>
                            <label for="estadoCivil" class="block text-sm font-medium text-gray-700 mb-1 required-field">Estado Civil</label>
                            <select id="estadoCivil" name="estadoCivil" class="form-select" required>
                                <option value="soltero" <?php echo ($usuario['estadoCivil'] == 'soltero') ? 'selected' : ''; ?>>Soltero/a</option>
                                <option value="casado" <?php echo ($usuario['estadoCivil'] == 'casado') ? 'selected' : ''; ?>>Casado/a</option>
                                <option value="divorciado" <?php echo ($usuario['estadoCivil'] == 'divorciado') ? 'selected' : ''; ?>>Divorciado/a</option>
                                <option value="viudo" <?php echo ($usuario['estadoCivil'] == 'viudo') ? 'selected' : ''; ?>>Viudo/a</option>
                                <option value="unionLibre" <?php echo ($usuario['estadoCivil'] == 'unionLibre') ? 'selected' : ''; ?>>Unión Libre</option>
                            </select>
                        </div>
                        <div>
                            <label for="nacionalidad" class="block text-sm font-medium text-gray-700 mb-1 required-field">Nacionalidad</label>
                            <input type="text" id="nacionalidad" name="nacionalidad" value="<?php echo htmlspecialchars($usuario['nacionalidad']); ?>" class="form-input" required>
                        </div>
                    </div>
                </div>

                <!-- Sección de Ubicación -->
                <div class="form-section">
                    <h3 class="text-lg font-medium text-gray-800 mb-4">Ubicación</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <label for="provincia" class="block text-sm font-medium text-gray-700 mb-1 required-field">Provincia</label>
                            <select id="provincia" name="provincia" class="form-select" required>
                                <option value="azuay" <?php echo ($usuario['provincia'] == 'azuay') ? 'selected' : ''; ?>>Azuay</option>
                                <option value="bolivar" <?php echo ($usuario['provincia'] == 'bolivar') ? 'selected' : ''; ?>>Bolívar</option>
                                <option value="canar" <?php echo ($usuario['provincia'] == 'canar') ? 'selected' : ''; ?>>Cañar</option>
                                <option value="carchi" <?php echo ($usuario['provincia'] == 'carchi') ? 'selected' : ''; ?>>Carchi</option>
                                <option value="chimborazo" <?php echo ($usuario['provincia'] == 'chimborazo') ? 'selected' : ''; ?>>Chimborazo</option>
                                <option value="cotopaxi" <?php echo ($usuario['provincia'] == 'cotopaxi') ? 'selected' : ''; ?>>Cotopaxi</option>
                                <option value="elOro" <?php echo ($usuario['provincia'] == 'elOro') ? 'selected' : ''; ?>>El Oro</option>
                                <option value="esmeraldas" <?php echo ($usuario['provincia'] == 'esmeraldas') ? 'selected' : ''; ?>>Esmeraldas</option>
                                <option value="galapagos" <?php echo ($usuario['provincia'] == 'galapagos') ? 'selected' : ''; ?>>Galápagos</option>
                                <option value="guayas" <?php echo ($usuario['provincia'] == 'guayas') ? 'selected' : ''; ?>>Guayas</option>
                                <option value="imbabura" <?php echo ($usuario['provincia'] == 'imbabura') ? 'selected' : ''; ?>>Imbabura</option>
                                <option value="loja" <?php echo ($usuario['provincia'] == 'loja') ? 'selected' : ''; ?>>Loja</option>
                                <option value="losRios" <?php echo ($usuario['provincia'] == 'losRios') ? 'selected' : ''; ?>>Los Ríos</option>
                                <option value="manabi" <?php echo ($usuario['provincia'] == 'manabi') ? 'selected' : ''; ?>>Manabí</option>
                                <option value="moronaSantiago" <?php echo ($usuario['provincia'] == 'moronaSantiago') ? 'selected' : ''; ?>>Morona Santiago</option>
                                <option value="napo" <?php echo ($usuario['provincia'] == 'napo') ? 'selected' : ''; ?>>Napo</option>
                                <option value="orellana" <?php echo ($usuario['provincia'] == 'orellana') ? 'selected' : ''; ?>>Orellana</option>
                                <option value="pastaza" <?php echo ($usuario['provincia'] == 'pastaza') ? 'selected' : ''; ?>>Pastaza</option>
                                <option value="pichincha" <?php echo ($usuario['provincia'] == 'pichincha') ? 'selected' : ''; ?>>Pichincha</option>
                                <option value="santaElena" <?php echo ($usuario['provincia'] == 'santaElena') ? 'selected' : ''; ?>>Santa Elena</option>
                                <option value="santosDomingo" <?php echo ($usuario['provincia'] == 'santosDomingo') ? 'selected' : ''; ?>>Santo Domingo de los Tsáchilas</option>
                                <option value="sucumbios" <?php echo ($usuario['provincia'] == 'sucumbios') ? 'selected' : ''; ?>>Sucumbíos</option>
                                <option value="tungurahua" <?php echo ($usuario['provincia'] == 'tungurahua') ? 'selected' : ''; ?>>Tungurahua</option>
                                <option value="zamoraChinchipe" <?php echo ($usuario['provincia'] == 'zamoraChinchipe') ? 'selected' : ''; ?>>Zamora Chinchipe</option>
                            </select>
                        </div>
                        <div>
                            <label for="canton" class="block text-sm font-medium text-gray-700 mb-1 required-field">Cantón</label>
                            <input type="text" id="canton" name="canton" value="<?php echo htmlspecialchars($usuario['canton']); ?>" class="form-input" required>
                        </div>
                        <div>
                            <label for="parroquia" class="block text-sm font-medium text-gray-700 mb-1 required-field">Parroquia</label>
                            <input type="text" id="parroquia" name="parroquia" value="<?php echo htmlspecialchars($usuario['parroquia']); ?>" class="form-input" required>
                        </div>
                    </div>
                </div>

                <!-- Sección de Información Laboral -->
                <div class="form-section">
                    <h3 class="text-lg font-medium text-gray-800 mb-4">Información Laboral</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="cargo" class="block text-sm font-medium text-gray-700 mb-1 required-field">Cargo</label>
                            <input type="text" id="cargo" name="cargo" value="<?php echo htmlspecialchars($usuario['cargo']); ?>" class="form-input" required>
                        </div>
                        <div>
                            <label for="institucion" class="block text-sm font-medium text-gray-700 mb-1 required-field">Institución</label>
                            <input type="text" id="institucion" name="institucion" value="<?php echo htmlspecialchars($usuario['institucion']); ?>" class="form-input" required>
                        </div>
                    </div>
                </div>

                <!-- Botones de Acción -->
                <div class="flex justify-between space-x-4 mt-8">
                    <a href="Usuarios.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left mr-2"></i>Volver a la Lista
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save mr-2"></i>Guardar Cambios
                    </button>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>

    <!-- Estilos específicos para la vista -->
    <style>
        :root {
            --color1: #427a35;
            --color2: #316428;
            --color3: #214e1b;
            --color4: #10370d;
            --color5: #002100;
            --transition: all 0.3s ease;
        }

        .card {
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            transition: var(--transition);
        }

        .form-input {
            border: 2px solid #e5e7eb;
            border-radius: 0.5rem;
            padding: 0.5rem 0.75rem;
            width: 100%;
            transition: var(--transition);
        }

        .form-input:focus {
            border-color: var(--color1);
            box-shadow: 0 0 0 3px rgba(66, 122, 53, 0.2);
            outline: none;
        }

        .form-select {
            border: 2px solid #e5e7eb;
            border-radius: 0.5rem;
            padding: 0.5rem 0.75rem;
            width: 100%;
            transition: var(--transition);
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
            background-position: right 0.5rem center;
            background-repeat: no-repeat;
            background-size: 1.5em 1.5em;
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
        }

        .form-select:focus {
            border-color: var(--color1);
            box-shadow: 0 0 0 3px rgba(66, 122, 53, 0.2);
            outline: none;
        }

        .btn {
            transition: var(--transition);
            font-weight: 500;
            padding: 0.625rem 1.25rem;
            border-radius: 0.5rem;
        }

        .btn-primary {
            background-color: var(--color2);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--color3);
        }

        .btn-outline {
            border: 2px solid var(--color2);
            color: var(--color2);
        }

        .btn-outline:hover {
            background-color: var(--color2);
            color: white;
        }

        .form-section {
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .form-section:last-child {
            border-bottom: none;
            padding-bottom: 0;
            margin-bottom: 0;
        }

        .required-field::after {
            content: "*";
            color: #ef4444;
            margin-left: 0.25rem;
        }
    </style>

<?php
$content = ob_get_clean();
include BASE_PATH . 'views/Master.php';
?>
