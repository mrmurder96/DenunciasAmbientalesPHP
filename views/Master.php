<?php
// Iniciar sesión antes de cualquier output
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../utils/db.php';
require_once __DIR__ . '/../models/Usuarios.php';

// Solo verificar permisos si el usuario está logueado
if (isset($_SESSION['usuario'])) {
    if (!defined('BASE_PATH')) {
        define('BASE_PATH', dirname(__DIR__) . '/');
    }
    require_once BASE_PATH . 'utils/permissions.php';
    
    // Verificar permisos automáticamente para el archivo actual
    PermissionsHelper::autoCheckCurrentFile();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'SIGMAEC - Sistema de Gestión Ambiental'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    <link rel="stylesheet" href="../public/CSS/Mater.css">
    
    <!-- Estilos globales para alertas -->
    <style>
        /* Estilos para formularios */
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .form-section {
            margin-bottom: 2rem;
            padding: 1.5rem;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            background: #fafafa;
        }

        .form-input {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 0.875rem;
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }

        .form-input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .form-select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 0.875rem;
            background-color: white;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
            background-position: right 0.5rem center;
            background-repeat: no-repeat;
            background-size: 1.5em 1.5em;
            padding-right: 2.5rem;
        }

        .form-select:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .required-field::after {
            content: ' *';
            color: #dc2626;
        }

        .alert {
            position: fixed;
            top: 90px; /* Posición debajo del navbar que tiene height ~70px + margin */
            right: 20px;
            padding: 1rem 1.5rem;
            border-radius: 8px;
            color: white;
            font-weight: 500;
            z-index: 99999;
            max-width: 400px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            animation: slideInRight 0.3s ease-out;
            transition: all 0.3s ease;
        }

        .alert-success {
            background-color: #10b981;
            border-left: 4px solid #047857;
        }

        .alert-error {
            background-color: #ef4444;
            border-left: 4px solid #dc2626;
        }

        .alert-warning {
            background-color: #f59e0b;
            border-left: 4px solid #d97706;
        }

        .alert-info {
            background-color: #3b82f6;
            border-left: 4px solid #2563eb;
        }

        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        .alert.fade-out {
            animation: slideOutRight 0.3s ease-in forwards;
        }

        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }

        /* Para dispositivos móviles */
        @media (max-width: 768px) {
            .alert {
                top: 80px;
                left: 10px;
                right: 10px;
                max-width: none;
            }
        }
    </style>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIGMAEC - Sistema de Denuncias Ambientales</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    <link rel="stylesheet" href="../public/CSS/Mater.css">
</head>
<body>
<?php
// Obtener información del usuario para la interfaz
if (isset($_SESSION['usuario'])) {
}

$usuario = null;
if (isset($_SESSION['usuario']['idUsuario'])) {
    $usuariosModel = new Usuarios();
    $usuario = $usuariosModel->getWithRole($_SESSION['usuario']['idUsuario']);
    require_once BASE_PATH . 'utils/MenuHelper.php';
    $menusPermitidos = [];
    if ($usuario && isset($usuario['idUsuario'])) {
        $idRol = $_SESSION['usuario']['idRol'] ?? null;
        if ($idRol) {
            $menusPermitidos = MenuHelper::getMenusByRol($idRol);
        }
    }
}


// Función recursiva para renderizar el menú jerárquico con dropdowns
function renderMenu($menus, $routes, $parentId = null, $currentPath = null, &$foundActive = false, $isTopLevel = true) {
    global $menusPermitidos;
    if ($currentPath === null) {
        $currentPath = $_SERVER['PHP_SELF'];
    }
    echo '<ul class="sidebar-menu">';
    foreach ($menus as $menu) {
        // Filtrar por permisos del rol
        $permitido = false;
        if (!empty($menusPermitidos)) {
            foreach ($menusPermitidos as $mp) {
                if ($mp['idMenu'] == $menu['idMenu'] && $mp['puedeLeer']) {
                    $permitido = true;
                    break;
                }
            }
        } else {
            $permitido = true; // Si no hay filtro, mostrar todo (por compatibilidad)
        }
        if ($menu['idMenuPadre'] == $parentId && $permitido) {
            $hasChildren = false;
            foreach ($menus as $submenu) {
                if ($submenu['idMenuPadre'] == $menu['idMenu']) {
                    $hasChildren = true;
                    break;
                }
            }
            $href = $routes[$menu['nombreMenu']] ?? null;
            $liClass = $hasChildren ? 'sidebar-item has-dropdown' : 'sidebar-item';
            $nombreMenu = htmlspecialchars($menu['nombreMenu']);
            $nombreMenuFixed = mb_strimwidth($nombreMenu, 0, 30, '');
            $nombreMenuFixed = str_pad($nombreMenuFixed, 30, ' ');

            // Detectar si este menú o alguno de sus hijos es activo SOLO para el menú principal
            $isActive = false;
            $childFoundActive = false;
            if ($hasChildren) {
                ob_start();
                renderMenu($menus, $routes, $menu['idMenu'], $currentPath, $childFoundActive, false);
                $submenuHtml = ob_get_clean();
            } else {
                $submenuHtml = '';
            }
            if ($isTopLevel) {
                // Si el menú principal o alguno de sus hijos es activo, resalta solo el principal
                if (($href && strpos($currentPath, $href) !== false) || $childFoundActive) {
                    $isActive = true;
                    $foundActive = true;
                }
            } else {
                // Para submenús, solo marcar como activo si coincide exactamente
                if ($href && strpos($currentPath, $href) !== false) {
                    $foundActive = true;
                }
            }

            $liClass .= $isActive ? ' active' : '';
            // No abrir el submenú automáticamente si está activo
            echo '<li class="' . $liClass . '">';
            if ($href) {
                echo '<a href="' . $href . '"' . ($isActive && $isTopLevel ? ' class="active"' : '') . '><span class="menu-text-fixed">' . $nombreMenuFixed . '</span></a>';
            } else {
                echo '<span class="dropdown-toggle' . ($isActive && $isTopLevel ? ' active' : '') . '"><span class="menu-text-fixed">' . $nombreMenuFixed . '</span>';
                if ($hasChildren) echo '<i class="fas fa-chevron-down menu-arrow"></i>';
                echo '</span>';
            }
            if ($hasChildren) {
                // Submenú alineado a la izquierda
                echo '<ul class="submenu">' . $submenuHtml . '</ul>';
            }
            echo '</li>';
        }
    }
    echo '</ul>';
}

// Obtener rutas y menús activos y ordenados
$routes = require __DIR__ . '/../utils/routes.php';
$db = getDB();
$menus = $db->select('menu', '*', [
    'estado' => 'A',
    'ORDER' => ['idMenuPadre' => 'ASC', 'ordenVisualizacion' => 'ASC']
]);
$currentPath = $_SERVER['PHP_SELF'];
?>
<!-- Navbar -->
<nav class="navbar flex justify-between items-center px-4">
    <div class="flex items-center">
        <button class="toggle-sidebar mr-3">
            <i class="fas fa-bars"></i>
        </button>
        <button class="mobile-menu-btn mr-3">
            <i class="fas fa-bars"></i>
        </button>
        <div class="logo">
            <img src="../public/IMG/logosinfondo.png" alt="SIGMAEC Logo" class="h-10 w-10 object-contain" />
            <span>SIGMAEC</span>
        </div>
    </div>
    <div class="flex items-center">
        <div class="dropdown relative">
            <button class="flex items-center space-x-2 focus:outline-none">
                <div class="w-8 h-8 rounded-full bg-green-700 flex items-center justify-center text-white">
                    <?php if ($usuario && !empty($usuario['fotoPerfil'])): ?>
                        <img src="<?php echo htmlspecialchars($usuario['fotoPerfil']); ?>" alt="Foto" class="w-8 h-8 rounded-full object-cover" />
                    <?php else: ?>
                        <span><?php echo $usuario ? strtoupper(substr($usuario['nombreUsuario'],0,2)) : 'JD'; ?></span>
                    <?php endif; ?>
                </div>
                <span><?php echo $usuario ? htmlspecialchars($usuario['nombreUsuario']) : 'Usuario'; ?></span>
                <i class="fas fa-chevron-down ml-1 text-sm"></i>
            </button>
            <div class="dropdown-content">
                <a href="perfil_admin.php" class="flex items-center">
                    <i class="fas fa-user mr-2"></i>
                    <span>Mi Perfil</span>
                </a>
                <a href="#consultar" class="flex items-center">
                    <i class="fas fa-search mr-2"></i>
                    <span>Consultar Denuncia</span>
                </a>
                <div class="border-t border-gray-200"></div>
                <a href="Main.php" class="flex items-center text-red-600">
                    <i class="fas fa-sign-out-alt mr-2"></i>
                    <span>Cerrar Sesión</span>
                </a>
            </div>
        </div>
    </div>
</nav>

<!-- Sidebar -->
<aside class="sidebar">
    <div class="user-info">
        <div class="user-avatar">
            <?php if ($usuario && !empty($usuario['fotoPerfil'])): ?>
                <img src="<?php echo htmlspecialchars($usuario['fotoPerfil']); ?>" alt="Foto" class="w-8 h-8 rounded-full object-cover" />
            <?php else: ?>
                <span><?php echo $usuario ? strtoupper(substr($usuario['nombreUsuario'],0,2)) : 'JD'; ?></span>
            <?php endif; ?>
        </div>
        <div>
            <div class="user-name"><?php echo $usuario ? htmlspecialchars($usuario['nombreUsuario']) : 'Usuario'; ?></div>
            <div class="user-role"><?php echo $usuario ? htmlspecialchars($usuario['rolNombre']) : 'Denunciante'; ?></div>
        </div>
    </div>
    <?php renderMenu($menus, $routes, null, $currentPath); ?>
</aside>
<!-- Main Content -->
<main class="main-content flex flex-col items-center justify-center min-h-screen bg-gray-50" style="margin-left: 250px;">
    <div class="content-header w-full max-w-6xl">
        <h1 class="text-3xl font-bold text-center"><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) : 'Dashboard'; ?></h1>
        <ul class="breadcrumb flex justify-center space-x-2 mt-2">
            <li><a href="#">Inicio</a></li>
            <li><a href="#"><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) : 'Dashboard'; ?></a></li>
        </ul>
    </div>
    <div class="w-full max-w-6xl mx-auto">
        <?php echo $content; ?>
    </div>
</main>

<!-- Script global para alertas -->
<script>
    // Función global para mostrar alertas
    function showAlert(message, type = 'success', duration = 5000) {
        // Crear elemento de alerta
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type}`;
        alertDiv.textContent = message;
        
        // Agregar al DOM
        document.body.appendChild(alertDiv);
        
        // Auto-remover después del tiempo especificado
        setTimeout(() => {
            if (alertDiv.parentNode) {
                alertDiv.classList.add('fade-out');
                setTimeout(() => {
                    if (alertDiv.parentNode) {
                        alertDiv.parentNode.removeChild(alertDiv);
                    }
                }, 300);
            }
        }, duration);
        
        return alertDiv;
    }
    
    // Función para remover alerta manualmente
    function removeAlert(alertElement) {
        if (alertElement && alertElement.parentNode) {
            alertElement.classList.add('fade-out');
            setTimeout(() => {
                if (alertElement.parentNode) {
                    alertElement.parentNode.removeChild(alertElement);
                }
            }, 300);
        }
    }
    
    // Hacer que las alertas sean clickeables para cerrar
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('alert')) {
            removeAlert(e.target);
        }
    });
</script>
<style>
.sidebar-menu {
  list-style: none;
  padding: 0;
  margin: 0;
}
.sidebar-item {
  color: #fff;
  cursor: pointer;
  transition: background 0.2s;
  position: relative;
  display: flow;
}
.sidebar-item > a, .sidebar-item > span {
  color: #fff;
  text-decoration: none;
  display: flex;
  align-items: center;
  font-size: 0.91rem;
  padding: 0.18rem 0.6rem 0.18rem 0.6rem;
  width: 100%;
  min-height: 1.7rem;
  box-sizing: border-box;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  justify-content: space-between;
}
.menu-text-fixed {
  display: inline-block;
  width: 20.5ch;
  min-width: 20.5ch;
  max-width: 20.5ch;
  text-align: left;
  white-space: pre;
  overflow: hidden;
  text-overflow: ellipsis;
}
.menu-arrow {
  margin-left: auto;
  font-size: 0.8em;
}
.sidebar-item.active, .sidebar-item:hover {
  background: #214e1b;
}
.sidebar-item.has-dropdown > .dropdown-toggle {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.submenu {
  max-height: 0;
  overflow: hidden;
  background: #163a12;
  padding-left: 0.7rem;
  margin-top: 0.2rem;
  transition: max-height 0.3s cubic-bezier(0.4,0,0.2,1), padding 0.3s;
  box-shadow: 0 2px 8px 0 rgba(0,0,0,0.04);
  border-radius: 0.25rem;
  width: 100%;
  box-sizing: border-box;
}
.sidebar-item.open > .submenu {
  max-height: 500px;
  padding-top: 0.3rem;
  padding-bottom: 0.3rem;
}
.sidebar-menu .sidebar-menu, .sidebar-menu .submenu {
  padding-left: 0;
}
.submenu li {
  padding: 0;
  font-size: 0.97rem;
  border-radius: 0.2rem;
}
.submenu li a, .submenu li span {
  padding: 0.18rem 0.6rem 0.18rem 0.6rem;
  min-height: 1.7rem;
  font-size: 0.89rem;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  display: flex;
  align-items: center;
  text-align: left;
}
.submenu li a, .submenu li span {
  color: #e0ffe0;
  text-decoration: none;
  display: flex;
  align-items: center;
}
.submenu li:hover {
  background: #214e1b;
}
@media (max-width: 1024px) {
  main.main-content {
    margin-left: 0 !important;
  }
}
.main-content {
  transition: margin-left 0.3s;
}
.sidebar.collapsed ~ .main-content {
  margin-left: 80px !important;
}
</style>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    // Toggle sidebar
    const toggleSidebarBtn = document.querySelector('.toggle-sidebar');
    const mobileSidebarBtn = document.querySelector('.mobile-menu-btn');
    const sidebar = document.querySelector('.sidebar');
    const mainContent = document.querySelector('.main-content');

    toggleSidebarBtn.addEventListener('click', () => {
        sidebar.classList.toggle('collapsed');
        mainContent.classList.toggle('expanded');
    });

    mobileSidebarBtn.addEventListener('click', () => {
        sidebar.classList.toggle('mobile-open');
    });

    // Responsive behavior
    function checkScreenSize() {
        if (window.innerWidth <= 768) {
            sidebar.classList.remove('collapsed');
            sidebar.classList.remove('mobile-open');
            mainContent.classList.remove('expanded');
        }
    }

    window.addEventListener('resize', checkScreenSize);
    checkScreenSize();

    // Sidebar dropdown funcionalidad: submenús anidados verticales
    document.querySelectorAll('.sidebar-item.has-dropdown > .dropdown-toggle').forEach(function(toggle) {
        toggle.addEventListener('click', function(e) {
            e.stopPropagation();
            const parent = this.parentElement;
            parent.classList.toggle('open');
            // Cierra otros submenús abiertos al mismo nivel
            const siblings = parent.parentElement.querySelectorAll(':scope > .sidebar-item.has-dropdown');
            siblings.forEach(function(sib) {
                if (sib !== parent) sib.classList.remove('open');
            });
        });
    });
    // Sidebar link navigation
    document.querySelectorAll('.sidebar-item > a').forEach(function(link) {
        link.addEventListener('click', function(e) {
            // Remove active from all
            document.querySelectorAll('.sidebar-item').forEach(i => i.classList.remove('active'));
            this.parentElement.classList.add('active');
        });
    });

    // Función para refrescar el menú lateral dinámicamente
    function refreshSidebarMenu() {
        fetch('/Integrador/ajax/refresh_menu.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Buscar el contenedor del menú lateral
                    const menuContainer = document.querySelector('.sidebar-menu');
                    if (menuContainer) {
                        // Actualizar el contenido del menú
                        menuContainer.innerHTML = data.menu_html;
                        
                        // Re-inicializar los event listeners para dropdowns
                        initializeSidebarDropdowns();
                        initializeSidebarLinks();
                    }
                }
            })
            .catch(error => {
                console.error('Error al refrescar el menú:', error);
            });
    }

    // Función para inicializar dropdowns del sidebar
    function initializeSidebarDropdowns() {
        document.querySelectorAll('.sidebar-item.has-dropdown > .dropdown-toggle').forEach(function(toggle) {
            toggle.addEventListener('click', function(e) {
                e.stopPropagation();
                const parent = this.parentElement;
                parent.classList.toggle('open');
                // Cierra otros submenús abiertos al mismo nivel
                const siblings = parent.parentElement.querySelectorAll(':scope > .sidebar-item.has-dropdown');
                siblings.forEach(function(sib) {
                    if (sib !== parent) sib.classList.remove('open');
                });
            });
        });
    }

    // Función para inicializar links del sidebar
    function initializeSidebarLinks() {
        document.querySelectorAll('.sidebar-item > a').forEach(function(link) {
            link.addEventListener('click', function(e) {
                // Remove active from all
                document.querySelectorAll('.sidebar-item').forEach(i => i.classList.remove('active'));
                this.parentElement.classList.add('active');
            });
        });
    }

    // Función global para llamar desde los modales
    window.refreshSidebarMenu = refreshSidebarMenu;
</script>

<!-- Sistema de Notificaciones Toast -->
<div id="toast-container" style="position: fixed; top: 20px; right: 20px; z-index: 9999;"></div>

<script>
// Sistema de notificaciones Toast
window.showToast = function(message, type = 'info', duration = 5000) {
    const container = document.getElementById('toast-container');
    const toast = document.createElement('div');
    
    // Configuración de colores y iconos según el tipo
    const configs = {
        success: {
            bg: 'bg-green-500',
            icon: 'fas fa-check-circle',
            title: '¡Éxito!'
        },
        error: {
            bg: 'bg-red-500', 
            icon: 'fas fa-exclamation-circle',
            title: 'Error'
        },
        warning: {
            bg: 'bg-yellow-500',
            icon: 'fas fa-exclamation-triangle', 
            title: 'Advertencia'
        },
        info: {
            bg: 'bg-blue-500',
            icon: 'fas fa-info-circle',
            title: 'Información'
        }
    };
    
    const config = configs[type] || configs.info;
    
    toast.className = `${config.bg} text-white p-4 rounded-lg shadow-lg mb-3 transform translate-x-full transition-transform duration-300 ease-in-out`;
    toast.style.minWidth = '300px';
    toast.style.maxWidth = '400px';
    
    toast.innerHTML = `
        <div class="flex items-start">
            <div class="flex-shrink-0 mr-3">
                <i class="${config.icon} text-lg"></i>
            </div>
            <div class="flex-grow">
                <div class="font-bold text-sm">${config.title}</div>
                <div class="text-sm opacity-90 mt-1">${message}</div>
            </div>
            <button class="ml-3 text-white hover:text-gray-200" onclick="this.parentElement.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="absolute bottom-0 left-0 h-1 bg-white bg-opacity-30 toast-progress" style="width: 100%; animation: progress ${duration}ms linear;"></div>
    `;
    
    container.appendChild(toast);
    
    // Animar entrada
    setTimeout(() => {
        toast.classList.remove('translate-x-full');
    }, 10);
    
    // Auto-remover después del duration
    setTimeout(() => {
        toast.classList.add('translate-x-full');
        setTimeout(() => {
            if (toast.parentNode) {
                toast.remove();
            }
        }, 300);
    }, duration);
    
    return toast;
};

// Función para mostrar mensajes basados en parámetros URL
window.checkUrlMessages = function() {
    const urlParams = new URLSearchParams(window.location.search);
    const success = urlParams.get('success');
    const error = urlParams.get('error');
    const message = urlParams.get('message');
    
    if (success === '1' || success === 'true') {
        showToast(message || 'Operación realizada exitosamente', 'success');
    } else if (error === '1' || error === 'true') {
        showToast(message || 'Ocurrió un error al procesar la solicitud', 'error');
    } else if (message) {
        showToast(message, 'info');
    }
};

// Función para limpiar URL de parámetros de mensaje
window.cleanUrl = function() {
    const url = new URL(window.location);
    url.searchParams.delete('success');
    url.searchParams.delete('error'); 
    url.searchParams.delete('message');
    window.history.replaceState({}, document.title, url);
};

// Revisar mensajes al cargar la página
document.addEventListener('DOMContentLoaded', function() {
    checkUrlMessages();
    // Limpiar URL después de mostrar mensajes
    setTimeout(cleanUrl, 100);
});
</script>

<style>
@keyframes progress {
    from { width: 100%; }
    to { width: 0%; }
}

.toast-progress {
    transition: width linear;
}

/* Mejoras para mobile */
@media (max-width: 640px) {
    #toast-container {
        left: 20px;
        right: 20px;
        top: 20px;
    }
    
    #toast-container > div {
        min-width: auto !important;
        max-width: none !important;
    }
}
</style>

</body>
</html>