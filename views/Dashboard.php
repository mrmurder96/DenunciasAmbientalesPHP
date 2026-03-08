<?php
// Integrador/views/Dashboard.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__) . '/');
}

// Verificar autenticación
if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit;
}

$pageTitle = 'Panel de Administración - Incidencias Ambientales';

// Incluir conexión a la base de datos
require_once BASE_PATH . 'utils/db.php';

// Obtener estadísticas reales de la base de datos
$db = getDB();

// Definir filtro de estado antes de usarlo
$estadoFiltro = isset($_GET['estado']) ? $_GET['estado'] : 'all';
try {
    // Estadísticas de denuncias
    $totalDenuncias = $db->count('denuncias');
    $denunciasHoy = $db->count('denuncias', [
        'fechaPresentacion[>=]' => date('Y-m-d 00:00:00'),
        'fechaPresentacion[<=]' => date('Y-m-d 23:59:59')
    ]);
    $denunciasAyer = $db->count('denuncias', [
        'fechaPresentacion[>=]' => date('Y-m-d 00:00:00', strtotime('-1 day')),
        'fechaPresentacion[<=]' => date('Y-m-d 23:59:59', strtotime('-1 day'))
    ]);
    
    // Calcular porcentaje de cambio respecto a ayer
    $cambioAyer = $denunciasAyer > 0 ? round((($denunciasHoy - $denunciasAyer) / $denunciasAyer) * 100, 1) : 0;
    
    // Denuncias por estado - todos los estados disponibles
    $denunciasPendientes = $db->count('denuncias', ['estadoDenuncia' => 'Pendiente']);
    $denunciasEnProceso = $db->count('denuncias', ['estadoDenuncia' => 'En Proceso']);
    $denunciasResueltas = $db->count('denuncias', ['estadoDenuncia' => 'Resuelto']);
    $denunciasRechazadas = $db->count('denuncias', ['estadoDenuncia' => 'Rechazado']);
    $denunciasEnRevision = $db->count('denuncias', ['estadoDenuncia' => 'En Revisión']);
    $denunciasSuspendidas = $db->count('denuncias', ['estadoDenuncia' => 'Suspendido']);
    
    // Denuncias del mes
    $denunciasMes = $db->count('denuncias', [
        'fechaPresentacion[>=]' => date('Y-m-01 00:00:00'),
        'fechaPresentacion[<=]' => date('Y-m-t 23:59:59')
    ]);
    $denunciasMesAnterior = $db->count('denuncias', [
        'fechaPresentacion[>=]' => date('Y-m-01 00:00:00', strtotime('-1 month')),
        'fechaPresentacion[<=]' => date('Y-m-t 23:59:59', strtotime('-1 month'))
    ]);
    
    $cambioMes = $denunciasMesAnterior > 0 ? round((($denunciasMes - $denunciasMesAnterior) / $denunciasMesAnterior) * 100, 1) : 0;
    
    // Estadísticas de usuarios
    $totalUsuarios = $db->count('usuarios');
    $usuariosActivos = $db->count('usuarios', ['estado' => 'A']);
    
    // Estadísticas para gráficos - corregir nombre de tabla y campos
    $denunciasPorCategoria = $db->select('denuncias', [
        '[>]categoriasdenuncias' => ['idSubcategoria' => 'idCategoria']
    ], [
        'categoriasdenuncias.nombreCategoria(categoria)',
        'denuncias.idDenuncia'
    ], [
        'denuncias.estado[!]' => 'I'
    ]);
    
    // Agrupar por categoría
    $categoriasCount = [];
    foreach ($denunciasPorCategoria as $item) {
        $categoria = $item['categoria'] ?? 'Sin Categoría';
        if (!isset($categoriasCount[$categoria])) {
            $categoriasCount[$categoria] = 0;
        }
        $categoriasCount[$categoria]++;
    }
    
    // Calcular porcentajes
    $totalCategorias = array_sum($categoriasCount);
    $categoriasConPorcentaje = [];
    foreach ($categoriasCount as $categoria => $count) {
        $porcentaje = $totalCategorias > 0 ? round(($count / $totalCategorias) * 100) : 0;
        $categoriasConPorcentaje[] = [
            'nombre' => $categoria,
            'count' => $count,
            'porcentaje' => $porcentaje
        ];
    }
    
    // Datos para gráfico de estados
    $estadosConPorcentaje = [];
    if ($totalDenuncias > 0) {
        $estadosData = [
            ['nombre' => 'Pendiente', 'count' => $denunciasPendientes, 'color' => '#f0ad4e'],
            ['nombre' => 'En Proceso', 'count' => $denunciasEnProceso, 'color' => '#5bc0de'],
            ['nombre' => 'Resuelto', 'count' => $denunciasResueltas, 'color' => '#5cb85c'],
            ['nombre' => 'Rechazado', 'count' => $denunciasRechazadas, 'color' => '#d9534f'],
            ['nombre' => 'En Revisión', 'count' => $denunciasEnRevision, 'color' => '#5bc0de'],
            ['nombre' => 'Suspendido', 'count' => $denunciasSuspendidas, 'color' => '#6c757d']
        ];
        
        foreach ($estadosData as $estado) {
            if ($estado['count'] > 0) {
                $porcentaje = round(($estado['count'] / $totalDenuncias) * 100, 1);
                $estadosConPorcentaje[] = [
                    'nombre' => $estado['nombre'],
                    'count' => $estado['count'],
                    'porcentaje' => $porcentaje,
                    'color' => $estado['color']
                ];
            }
        }
    }
    
    // Denuncias recientes para actividad - corregir nombre de tabla
    // Filtrar actividad reciente por estado si se selecciona
    $actividadWhere = ['denuncias.estado[!]' => 'I'];
    if ($estadoFiltro !== 'all') {
        $actividadWhere['denuncias.estadoDenuncia'] = $estadoFiltro;
    }
    $actividadReciente = $db->select('denuncias', [
        '[>]categoriasdenuncias' => ['idSubcategoria' => 'idCategoria'],
        '[>]denunciantes' => ['idDenunciante' => 'idDenunciante']
    ], [
        'denuncias.idDenuncia',
        'denuncias.descripcion',
        'denuncias.fechaPresentacion(fecha)',
        'denuncias.estadoDenuncia(estado)',
        'categoriasdenuncias.nombreCategoria(categoria)',
        'denunciantes.nombreCompleto(nombres)',
        'denunciantes.nombreCompleto(apellidos)'
    ], array_merge($actividadWhere, [
        'ORDER' => ['denuncias.fechaPresentacion' => 'DESC'],
        'LIMIT' => 5
    ]));
    
    // Estadísticas por zonas geográficas basadas en coordenadas
    $denunciasPorZona = $db->select('denuncias', [
        'latitud',
        'longitud', 
        'lugarDescripcion'
    ], [
        'denuncias.estado[!]' => 'I',
        'latitud[!]' => null,
        'longitud[!]' => null
    ]);
    
    // Clasificar por zonas basándose en coordenadas (ejemplo para Ecuador)
    $zonasCount = [
        'Zona Norte' => 0,
        'Zona Sur' => 0,
        'Zona Este' => 0,
        'Zona Oeste' => 0,
        'Centro' => 0
    ];
    
    foreach ($denunciasPorZona as $denuncia) {
        $lat = floatval($denuncia['latitud']);
        $lng = floatval($denuncia['longitud']);
        
        // Clasificación simple basada en coordenadas (ajustar según la ciudad)
        if ($lat > -0.1) {
            $zonasCount['Zona Norte']++;
        } elseif ($lat < -0.3) {
            $zonasCount['Zona Sur']++;
        } elseif ($lng > -78.4) {
            $zonasCount['Zona Este']++;
        } elseif ($lng < -78.6) {
            $zonasCount['Zona Oeste']++;
        } else {
            $zonasCount['Centro']++;
        }
    }
    
    // Calcular porcentajes para zonas
    $totalZonas = array_sum($zonasCount);
    $zonasConPorcentaje = [];
    foreach ($zonasCount as $zona => $count) {
        $porcentaje = $totalZonas > 0 ? round(($count / $totalZonas) * 100) : 0;
        if ($count > 0) { // Solo incluir zonas con denuncias
            $zonasConPorcentaje[] = [
                'nombre' => $zona,
                'count' => $count,
                'porcentaje' => $porcentaje
            ];
        }
    }
    
} catch (Exception $e) {
    // Valores por defecto en caso de error
    $totalDenuncias = 0;
    $denunciasHoy = 0;
    $cambioAyer = 0;
    $denunciasPendientes = 0;
    $denunciasEnProceso = 0;
    $denunciasResueltas = 0;
    $denunciasMes = 0;
    $cambioMes = 0;
    $totalUsuarios = 0;
    $usuariosActivos = 0;
    $categoriasConPorcentaje = [];
    $actividadReciente = [];
    $zonasConPorcentaje = [];
}

ob_start();
?>
<!-- Main Content -->
<main class="main-content flex flex-col items-center justify-center min-h-screen bg-gray-50" style="margin-left: 0px; width: 100%;">
    <div class="w-full max-w-6xl mx-auto">
        <!-- Filtros -->
        <div class="filter-container">
            <div class="filter-group">
                <label for="search-title">Buscar por título:</label>
                <input type="text" id="search-title" placeholder="Ej: Incidencias, Resueltas..." />
            </div>
            <div class="filter-group">
                <label for="status-filter">Filtrar por estado:</label>
                <select id="status-filter">
                    <option value="all">Todos los Estados</option>
                    <option value="resueltas">Resueltas</option>
                    <option value="pendientes">Pendientes</option>
                    <option value="en proceso">En Proceso</option>
                    <option value="en revisión">En Revisión</option>
                    <option value="rechazadas">Rechazadas</option>
                    <option value="suspendidas">Suspendidas</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="date-start">Fecha inicio:</label>
                <input type="date" id="date-start" />
            </div>
            <div class="filter-group">
                <label for="date-end">Fecha fin:</label>
                <input type="date" id="date-end" />
            </div>
            <div class="filter-group">
                <button class="filter-btn" onclick="aplicarFiltros()">
                    <i class="fas fa-filter"></i> Aplicar Filtros
                </button>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid" style="display:grid;grid-template-columns:repeat(4,1fr);gap:18px;margin:20px 0;">
            <div class="stat-card fade-in">
                <div class="stat-header">
                    <div>
                        <div class="stat-title">Incidencias Hoy</div>
                        <div class="stat-value"><?php echo $denunciasHoy; ?></div>
                    </div>
                    <div class="stat-icon"><i class="fas fa-bell"></i></div>
                </div>
                <div class="stat-footer">
                    <span><?php echo ($cambioAyer >= 0 ? '+' : '') . $cambioAyer; ?>% respecto ayer</span>
                    <span class="<?php echo $cambioAyer >= 0 ? 'trend-up' : 'trend-down'; ?>">
                        <i class="fas fa-arrow-<?php echo $cambioAyer >= 0 ? 'up' : 'down'; ?>"></i> <?php echo abs($cambioAyer); ?>%
                    </span>
                </div>
            </div>
            <div class="stat-card fade-in delay-1">
                <div class="stat-header">
                    <div>
                        <div class="stat-title">Resueltas</div>
                        <div class="stat-value"><?php echo $denunciasResueltas; ?></div>
                    </div>
                    <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                </div>
                <div class="stat-footer">
                    <span><?php echo $totalDenuncias > 0 ? round(($denunciasResueltas / $totalDenuncias) * 100, 1) : 0; ?>% de efectividad</span>
                    <span class="trend-up"><i class="fas fa-check"></i> Resueltas</span>
                </div>
            </div>
            <div class="stat-card fade-in delay-2">
                <div class="stat-header">
                    <div>
                        <div class="stat-title">Pendientes</div>
                        <div class="stat-value"><?php echo $denunciasPendientes; ?></div>
                    </div>
                    <div class="stat-icon"><i class="fas fa-clock"></i></div>
                </div>
                <div class="stat-footer">
                    <span><?php echo $denunciasEnProceso; ?> en proceso</span>
                    <span class="trend-neutral"><i class="fas fa-hourglass-half"></i> Pendientes</span>
                </div>
            </div>
            <div class="stat-card fade-in delay-3">
                <div class="stat-header">
                    <div>
                        <div class="stat-title">En Proceso</div>
                        <div class="stat-value"><?php echo $denunciasEnProceso; ?></div>
                    </div>
                    <div class="stat-icon"><i class="fas fa-cogs"></i></div>
                </div>
                <div class="stat-footer">
                    <span><?php echo $totalDenuncias > 0 ? round(($denunciasEnProceso / $totalDenuncias) * 100, 1) : 0; ?>% del total</span>
                    <span class="trend-warning"><i class="fas fa-cogs"></i> En Proceso</span>
                </div>
            </div>
            <div class="stat-card fade-in delay-4">
                <div class="stat-header">
                    <div>
                        <div class="stat-title">En Revisión</div>
                        <div class="stat-value"><?php echo $denunciasEnRevision; ?></div>
                    </div>
                    <div class="stat-icon"><i class="fas fa-eye"></i></div>
                </div>
                <div class="stat-footer">
                    <span><?php echo $totalDenuncias > 0 ? round(($denunciasEnRevision / $totalDenuncias) * 100, 1) : 0; ?>% del total</span>
                    <span class="trend-info"><i class="fas fa-eye"></i> En Revisión</span>
                </div>
            </div>
            <div class="stat-card fade-in delay-5">
                <div class="stat-header">
                    <div>
                        <div class="stat-title">Rechazadas</div>
                        <div class="stat-value"><?php echo $denunciasRechazadas; ?></div>
                    </div>
                    <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
                </div>
                <div class="stat-footer">
                    <span><?php echo $totalDenuncias > 0 ? round(($denunciasRechazadas / $totalDenuncias) * 100, 1) : 0; ?>% del total</span>
                    <span class="trend-down"><i class="fas fa-times-circle"></i> Rechazadas</span>
                </div>
            </div>
            <div class="stat-card fade-in delay-6">
                <div class="stat-header">
                    <div>
                        <div class="stat-title">Suspendidas</div>
                        <div class="stat-value"><?php echo $denunciasSuspendidas; ?></div>
                    </div>
                    <div class="stat-icon"><i class="fas fa-pause-circle"></i></div>
                </div>
                <div class="stat-footer">
                    <span><?php echo $totalDenuncias > 0 ? round(($denunciasSuspendidas / $totalDenuncias) * 100, 1) : 0; ?>% del total</span>
                    <span class="trend-neutral"><i class="fas fa-pause-circle"></i> Suspendidas</span>
                </div>
            </div>
            <div class="stat-card fade-in delay-7">
                <div class="stat-header">
                    <div>
                        <div class="stat-title">Usuarios Activos</div>
                        <div class="stat-value"><?php echo $usuariosActivos; ?></div>
                    </div>
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                </div>
                <div class="stat-footer">
                    <span>Total: <?php echo $totalUsuarios; ?> usuarios</span>
                    <span class="trend-up"><i class="fas fa-arrow-up"></i> 8%</span>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="charts-section">
            <div class="chart-card fade-in">
                <div class="card-header">
                    <div class="card-title">Incidencias por Tipo</div>
                    <div>
                        <select class="form-control" style="padding: 0.5rem; border-radius: 6px; border: 1px solid #ddd;">
                            <option>Últimos 7 días</option>
                            <option>Últimos 30 días</option>
                            <option>Este mes</option>
                        </select>
                    </div>
                </div>
                <div class="chart-container">
                    <canvas id="chartTorta" width="400" height="200"></canvas>
                    <?php if (empty($categoriasConPorcentaje)): ?>
                        <div id="noDataMessage" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center; color: #666;">
                            <i class="fas fa-chart-pie fa-2x" style="margin-bottom: 1rem; color: #ddd;"></i>
                            <p>No hay datos de categorías disponibles</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="chart-card fade-in">
                <div class="card-header">
                    <div class="card-title">Estados de Denuncias</div>
                </div>
                <div class="chart-container">
                    <canvas id="chartEstados" width="400" height="200"></canvas>
                    <?php if (empty($estadosConPorcentaje)): ?>
                        <div id="noDataEstadosMessage" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center; color: #666;">
                            <i class="fas fa-chart-pie fa-2x" style="margin-bottom: 1rem; color: #ddd;"></i>
                            <p>No hay datos de estados disponibles</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="chart-card fade-in">
                <div class="card-header">
                    <div class="card-title">Distribución por Zona</div>
                    <div>
                        <select class="form-control" style="padding: 0.5rem; border-radius: 6px; border: 1px solid #ddd;">
                            <option>Todas las zonas</option>
                            <option>Zona Norte</option>
                            <option>Zona Sur</option>
                        </select>
                    </div>
                </div>
                <div class="chart-container">
                    <i class="fas fa-map-marked-alt fa-2x" style="margin-bottom: 1rem;"></i>
                    <p>Gráfico de distribución por zonas</p>
                    <div style="margin-top: 1rem; display: flex; flex-direction: column; gap: 0.5rem; width: 100%; max-width: 300px;">
                        <?php if (!empty($zonasConPorcentaje)): ?>
                            <?php 
                            $coloresZonas = ['#427a35', '#5cb85c', '#316428', '#214e1b', '#6fa56f'];
                            foreach ($zonasConPorcentaje as $index => $zona): 
                                $color = $coloresZonas[$index % count($coloresZonas)];
                            ?>
                                <div style="display: flex; justify-content: space-between;">
                                    <span><?php echo htmlspecialchars($zona['nombre']); ?></span>
                                    <span><?php echo $zona['porcentaje']; ?>%</span>
                                </div>
                                <div style="height: 8px; background: #e0e0e0; border-radius: 4px; overflow: hidden;">
                                    <div style="height: 100%; width: <?php echo $zona['porcentaje']; ?>%; background: <?php echo $color; ?>;"></div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="text-align: center; color: #666; padding: 2rem;">
                                <i class="fas fa-map-marker-alt fa-3x" style="color: #ddd; margin-bottom: 1rem;"></i>
                                <p>No hay datos de ubicación disponibles</p>
                                <small>Las denuncias necesitan coordenadas geográficas</small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Activity Feed -->
        <div class="activity-card fade-in">
            <div class="card-header">
                <div class="card-title">Actividad Reciente</div>
                <a href="consultar_denuncias.php" style="padding: 0.5rem 1rem; background: var(--color1); color: white; border: none; border-radius: 6px; cursor: pointer; text-decoration: none;">
                    Ver todo
                </a>
            </div>
            <ul class="activity-list">
                <?php if (!empty($actividadReciente)): ?>
                    <?php foreach ($actividadReciente as $actividad): ?>
                        <?php
                        // Determinar ícono y clase según el estado
                        $icono = 'fas fa-exclamation';
                        $badge = 'Pendiente';
                        $badgeClass = 'activity-badge-pending';
                        
                        switch (strtolower($actividad['estado'])) {
                            case 'resuelto':
                                $icono = 'fas fa-check';
                                $badge = 'Completado';
                                $badgeClass = 'activity-badge-completed';
                                break;
                            case 'en proceso':
                                $icono = 'fas fa-cog';
                                $badge = 'En Proceso';
                                $badgeClass = 'activity-badge-process';
                                break;
                            case 'rechazado':
                                $icono = 'fas fa-times';
                                $badge = 'Rechazado';
                                $badgeClass = 'activity-badge-rejected';
                                break;
                            case 'en revisión':
                            case 'en revision':
                                $icono = 'fas fa-eye';
                                $badge = 'En Revisión';
                                $badgeClass = 'activity-badge-review';
                                break;
                            case 'suspendido':
                                $icono = 'fas fa-pause';
                                $badge = 'Suspendido';
                                $badgeClass = 'activity-badge-suspended';
                                break;
                        }
                        
                        // Calcular tiempo transcurrido
                        $fecha = new DateTime($actividad['fecha']);
                        $ahora = new DateTime();
                        $diferencia = $ahora->diff($fecha);
                        
                        if ($diferencia->days > 0) {
                            $tiempo = 'Hace ' . $diferencia->days . ' día' . ($diferencia->days > 1 ? 's' : '');
                        } elseif ($diferencia->h > 0) {
                            $tiempo = 'Hace ' . $diferencia->h . ' hora' . ($diferencia->h > 1 ? 's' : '');
                        } elseif ($diferencia->i > 0) {
                            $tiempo = 'Hace ' . $diferencia->i . ' minuto' . ($diferencia->i > 1 ? 's' : '');
                        } else {
                            $tiempo = 'Hace unos segundos';
                        }
                        
                        $nombreCompleto = trim($actividad['nombres'] ?? '');
                        if (empty($nombreCompleto)) {
                            $nombreCompleto = 'Denunciante anónimo';
                        }
                        ?>
                        
                        <li class="activity-item">
                            <div class="activity-icon">
                                <i class="<?php echo $icono; ?>"></i>
                            </div>
                            <div class="activity-content">
                                <div class="activity-title">
                                    Denuncia #<?php echo str_pad($actividad['idDenuncia'], 4, '0', STR_PAD_LEFT); ?>
                                </div>
                                <div class="activity-description">
                                    <?php echo htmlspecialchars(substr($actividad['descripcion'], 0, 60)) . (strlen($actividad['descripcion']) > 60 ? '...' : ''); ?>
                                </div>
                                <div class="activity-meta">
                                    <div class="activity-time">
                                        <i class="far fa-clock"></i> <?php echo $tiempo; ?>
                                    </div>
                                    <div class="activity-badge <?php echo $badgeClass; ?>">
                                        <?php echo $badge; ?>
                                    </div>
                                </div>
                                <div class="activity-user">
                                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($nombreCompleto); ?>
                                </div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                <?php else: ?>
                    <li class="activity-item">
                        <div class="activity-icon">
                            <i class="fas fa-info"></i>
                        </div>
                        <div class="activity-content">
                            <div class="activity-title">No hay actividad reciente</div>
                            <div class="activity-description">No se han registrado denuncias recientemente</div>
                            <div class="activity-meta">
                                <div class="activity-time">
                                    <i class="far fa-clock"></i> --
                                </div>
                                <div class="activity-badge">Sistema</div>
                            </div>
                        </div>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</main>

<style>
    /* Estilos necesarios para el contenido principal */
    :root {
        --color1: #427a35;
        --color2: #316428;
        --color3: #214e1b;
        --color4: #10370d;
        --color5: #002100;
        --color-accent: #5cb85c;
        --color-light: #f8f9fa;
        --color-white: #ffffff;
        --color-dark: #333;
        --color-card: #ffffff;
        --color-bg: #f0f5ee;
        --color-border: rgba(66, 122, 53, 0.1);
        --transition: all 0.3s ease;
        --shadow-sm: 0 2px 8px rgba(0, 33, 0, 0.08);
        --shadow-md: 0 4px 12px rgba(0, 33, 0, 0.1);
        --shadow-lg: 0 8px 24px rgba(0, 33, 0, 0.12);
        --radius-sm: 8px;
        --radius-md: 12px;
        --radius-lg: 16px;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2.5rem;
    }
    .content-header {
        padding: 15px 0;
        margin-bottom: -40px;
        border-bottom: 1px solid #e0e0e0;
    }
    .stat-card {
        background-color: var(--color-card);
        border-radius: var(--radius-md);
        padding: 1.5rem;
        box-shadow: var(--shadow-sm);
        transition: var(--transition);
        position: relative;
        overflow: hidden;
        border-left: 4px solid var(--color1);
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-md);
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 80px;
        height: 80px;
        background: linear-gradient(135deg, rgba(66, 122, 53, 0.05), rgba(66, 122, 53, 0.1));
        border-radius: 0 0 0 100%;
        z-index: 0;
    }

    .stat-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
        position: relative;
        z-index: 1;
    }

    .stat-icon {
        width: 50px;
        height: 50px;
        border-radius: 12px;
        background: linear-gradient(135deg, rgba(66, 122, 53, 0.1), rgba(66, 122, 53, 0.2));
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--color1);
        font-size: 1.5rem;
    }

    .stat-title {
        font-size: 1rem;
        font-weight: 500;
        color: #777;
        margin-bottom: 0.25rem;
    }

    .stat-value {
        font-size: 2rem;
        font-weight: 700;
        color: var(--color3);
        margin: 0.25rem 0;
    }

    .stat-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 1rem;
        color: #777;
        font-size: 0.9rem;
        position: relative;
        z-index: 1;
    }

    .trend-up {
        color: #5cb85c;
        font-weight: 500;
    }

    .trend-down {
        color: #d9534f;
        font-weight: 500;
    }

    .trend-warning {
        color: #f0ad4e;
        font-weight: 500;
    }

    .trend-info {
        color: #5bc0de;
        font-weight: 500;
    }

    .trend-neutral {
        color: #6c757d;
        font-weight: 500;
    }

    .charts-section {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 1.5rem;
        margin-bottom: 2.5rem;
    }
    .max-w-6xl {
        max-width: 100rem;
    }
    .chart-card {
        background-color: var(--color-card);
        border-radius: var(--radius-md);
        padding: 1.5rem;
        box-shadow: var(--shadow-sm);
    }

    .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
    }

    .card-title {
        font-size: 1.2rem;
        font-weight: 600;
        color: var(--color3);
    }

    .chart-container {
        height: 300px;
        background-color: #f8f9fa;
        border-radius: var(--radius-sm);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        color: #999;
        font-size: 0.9rem;
        position: relative;
        overflow: hidden;
    }

    .chart-container::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: linear-gradient(135deg, rgba(66, 122, 53, 0.02), rgba(66, 122, 53, 0.05));
    }

    .activity-card {
        background-color: var(--color-card);
        border-radius: var(--radius-md);
        padding: 1.5rem;
        box-shadow: var(--shadow-sm);
        margin-bottom: 2.5rem;
    }

    .activity-list {
        list-style: none;
    }

    .activity-item {
        display: flex;
        gap: 1rem;
        padding: 1.25rem 0;
        border-bottom: 1px solid var(--color-border);
        position: relative;
    }

    .activity-item:last-child {
        border-bottom: none;
    }

    .activity-icon {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        background: linear-gradient(135deg, rgba(66, 122, 53, 0.1), rgba(66, 122, 53, 0.2));
        color: var(--color1);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 1.1rem;
    }

    .activity-content {
        flex-grow: 1;
    }

    .activity-title {
        font-weight: 600;
        margin-bottom: 0.25rem;
    }

    .activity-description {
        color: #666;
        margin-bottom: 0.5rem;
        font-size: 0.95rem;
    }

    .activity-meta {
        display: flex;
        align-items: center;
        gap: 1rem;
        font-size: 0.85rem;
        color: #777;
    }

    .activity-time {
        display: flex;
        align-items: center;
        gap: 0.3rem;
    }

    .activity-badge {
        background-color: rgba(66, 122, 53, 0.1);
        color: var(--color1);
        padding: 0.25rem 0.75rem;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 500;
    }
    
    .activity-badge-pending {
        background-color: rgba(255, 193, 7, 0.1);
        color: #856404;
    }
    
    .activity-badge-completed {
        background-color: rgba(40, 167, 69, 0.1);
        color: #155724;
    }
    
    .activity-badge-process {
        background-color: rgba(0, 123, 255, 0.1);
        color: #004085;
    }
    
    .activity-badge-rejected {
        background-color: rgba(220, 53, 69, 0.1);
        color: #721c24;
    }
    
    .activity-badge-review {
        background-color: rgba(23, 162, 184, 0.1);
        color: #0c5460;
    }
    
    .activity-badge-suspended {
        background-color: rgba(108, 117, 125, 0.1);
        color: #495057;
    }
    
    .activity-user {
        font-size: 0.8rem;
        color: #666;
        margin-top: 0.25rem;
        display: flex;
        align-items: center;
        gap: 0.3rem;
    }

    @media (max-width: 1200px) {
        .charts-section {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .fade-in {
        animation: fadeIn 0.6s ease-out forwards;
    }
    .filter-container {
        display: flex;
        gap: 1.5rem;
        margin-bottom: 2rem;
        padding: 1.5rem;
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border-radius: 12px;
        justify-content: center;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        border: 1px solid #dee2e6;
        flex-wrap: wrap;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
        min-width: 180px;
    }

    .filter-group label {
        font-size: 0.875rem;
        font-weight: 600;
        color: #495057;
        margin-bottom: 0.25rem;
    }

    .filter-group input,
    .filter-group select {
        padding: 0.75rem 1rem;
        border: 2px solid #e9ecef;
        border-radius: 8px;
        font-size: 0.875rem;
        background: white;
        transition: all 0.3s ease;
        outline: none;
    }

    .filter-group input:focus,
    .filter-group select:focus {
        border-color: var(--color1);
        box-shadow: 0 0 0 3px rgba(66, 122, 53, 0.1);
        transform: translateY(-1px);
    }

    .filter-group input:hover,
    .filter-group select:hover {
        border-color: #adb5bd;
    }

    .filter-btn {
        padding: 0.75rem 1.5rem;
        background: var(--color1);
        color: white;
        border: none;
        border-radius: 8px;
        font-size: 0.875rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        align-self: flex-end;
        height: fit-content;
        margin-top: 1.5rem;
    }

    .filter-btn:hover {
        background: #356b2a;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(66, 122, 53, 0.3);
    }

    .filter-btn:active {
        transform: translateY(0);
    }

    .form-control {
        padding: 0.5rem 0.75rem;
        border: 2px solid #e9ecef;
        border-radius: 6px;
        font-size: 0.875rem;
        background: white;
        transition: all 0.2s ease;
        outline: none;
    }

    .form-control:focus {
        border-color: var(--color1);
        box-shadow: 0 0 0 2px rgba(66, 122, 53, 0.1);
    }
    }

    .filter-group input:focus,
    .filter-group select:focus {
        outline: none;
        border-color: #007bff;
        box-shadow: 0 0 5px rgba(0, 123, 255, 0.3);
    }

    .stat-card.hidden {
        display: none;
    }

    /* Estilos para la sección de reportes */
    .reports-section {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border-radius: 16px;
        padding: 2rem;
        margin-bottom: 2.5rem;
        border: 1px solid #dee2e6;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    }

    .reports-header {
        text-align: center;
        margin-bottom: 2rem;
    }

    .reports-title {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.75rem;
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--color3);
        margin-bottom: 0.5rem;
    }

    .reports-title i {
        color: var(--color1);
        font-size: 1.75rem;
    }

    .reports-subtitle {
        color: #6c757d;
        font-size: 1rem;
        margin: 0;
    }

    .reports-buttons {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 1.5rem;
        margin-top: 2rem;
    }

    .report-btn {
        background: white;
        border: 2px solid #e9ecef;
        border-radius: 12px;
        padding: 1.5rem;
        cursor: pointer;
        transition: all 0.3s ease;
        text-align: left;
        position: relative;
        overflow: hidden;
        min-height: 120px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .report-btn::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 4px;
        transition: all 0.3s ease;
    }

    .report-btn.primary::before {
        background: linear-gradient(90deg, var(--color1), var(--color2));
    }

    .report-btn.secondary::before {
        background: linear-gradient(90deg, #17a2b8, #138496);
    }

    .report-btn.tertiary::before {
        background: linear-gradient(90deg, #6f42c1, #563d7c);
    }

    .report-btn:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        border-color: transparent;
    }

    .report-btn.primary:hover {
        border-color: var(--color1);
        background: linear-gradient(135deg, rgba(66, 122, 53, 0.05), rgba(66, 122, 53, 0.02));
    }

    .report-btn.secondary:hover {
        border-color: #17a2b8;
        background: linear-gradient(135deg, rgba(23, 162, 184, 0.05), rgba(23, 162, 184, 0.02));
    }

    .report-btn.tertiary:hover {
        border-color: #6f42c1;
        background: linear-gradient(135deg, rgba(111, 66, 193, 0.05), rgba(111, 66, 193, 0.02));
    }

    .report-btn i {
        font-size: 2rem;
        margin-bottom: 1rem;
        color: #6c757d;
        transition: all 0.3s ease;
    }

    .report-btn.primary:hover i {
        color: var(--color1);
        transform: scale(1.1);
    }

    .report-btn.secondary:hover i {
        color: #17a2b8;
        transform: scale(1.1);
    }

    .report-btn.tertiary:hover i {
        color: #6f42c1;
        transform: scale(1.1);
    }

    .report-btn span {
        font-size: 1.1rem;
        font-weight: 600;
        color: var(--color-dark);
        margin-bottom: 0.5rem;
        display: block;
    }

    .report-btn small {
        font-size: 0.875rem;
        color: #6c757d;
        font-weight: 400;
        line-height: 1.4;
    }

    .report-btn:active {
        transform: translateY(-1px);
    }

    @media (max-width: 768px) {
        .reports-buttons {
            grid-template-columns: 1fr;
        }
        
        .reports-section {
            padding: 1.5rem;
        }
    }
    .delay-1 { animation-delay: 0.1s; }
    .delay-2 { animation-delay: 0.2s; }
    .delay-3 { animation-delay: 0.3s; }
    .delay-4 { animation-delay: 0.4s; }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Simular carga de datos
        setTimeout(() => {
            document.querySelectorAll('.stat-card').forEach(card => {
                card.style.opacity = '1';
            });
        }, 300);

        // Activar elementos al hacer clic
        document.querySelectorAll('.stat-card').forEach(card => {
            card.addEventListener('click', function() {
                document.querySelectorAll('.stat-card').forEach(c => {
                    c.classList.remove('active');
                });
                this.classList.add('active');
            });
        });

        // Gráfico de Torta - Incidencias por Tipo
        const categoriasData = <?php echo json_encode($categoriasConPorcentaje); ?>;
        if (categoriasData && categoriasData.length > 0) {
            const ctx = document.getElementById('chartTorta').getContext('2d');
            const labels = categoriasData.map(item => item.nombre);
            const data = categoriasData.map(item => item.count);
            const colors = ['#427a35', '#5cb85c', '#316428', '#214e1b', '#6fa56f', '#8db88d'];
            
            new Chart(ctx, {
                type: 'pie',
                data: {
                    labels: labels,
                    datasets: [{
                        data: data,
                        backgroundColor: colors.slice(0, data.length),
                        borderColor: '#ffffff',
                        borderWidth: 2,
                        hoverBorderWidth: 3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 20,
                                usePointStyle: true,
                                font: {
                                    size: 12
                                }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = ((context.parsed / total) * 100).toFixed(1);
                                    return context.label + ': ' + context.parsed + ' (' + percentage + '%)';
                                }
                            }
                        }
                    },
                    animation: {
                        animateRotate: true,
                        duration: 1000
                    }
                }
            });
        } else {
            // Si no hay datos, mostrar mensaje
            document.getElementById('noDataMessage').style.display = 'block';
        }

        // Gráfico de Estados - Distribución de estados de denuncias
        const estadosData = <?php echo json_encode($estadosConPorcentaje); ?>;
        if (estadosData && estadosData.length > 0) {
            const ctxEstados = document.getElementById('chartEstados').getContext('2d');
            const labelsEstados = estadosData.map(item => item.nombre);
            const dataEstados = estadosData.map(item => item.count);
            const colorsEstados = estadosData.map(item => item.color);
            
            new Chart(ctxEstados, {
                type: 'doughnut',
                data: {
                    labels: labelsEstados,
                    datasets: [{
                        data: dataEstados,
                        backgroundColor: colorsEstados,
                        borderColor: '#ffffff',
                        borderWidth: 2,
                        hoverBorderWidth: 3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 15,
                                usePointStyle: true,
                                font: {
                                    size: 11
                                }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = ((context.parsed / total) * 100).toFixed(1);
                                    return context.label + ': ' + context.parsed + ' (' + percentage + '%)';
                                }
                            }
                        }
                    },
                    animation: {
                        animateRotate: true,
                        duration: 1200
                    }
                }
            });
        } else {
            // Si no hay datos, mostrar mensaje
            document.getElementById('noDataEstadosMessage').style.display = 'block';
        }

        //Filtros
        document.addEventListener('DOMContentLoaded', () => {
            const searchInput = document.getElementById('search-title');
            const statusFilter = document.getElementById('status-filter');
            const statCards = document.querySelectorAll('.stat-card');

            function applyFilters() {
                const searchText = searchInput.value.toLowerCase();
                const statusValue = statusFilter.value;

                statCards.forEach(card => {
                    const title = card.querySelector('.stat-title').textContent.toLowerCase();
                    // Filtrar por título
                    const matchesSearch = title.includes(searchText);
                    // Filtrar por estado
                    let matchesEstado = statusValue === 'all' || title === statusValue;
                    // Mostrar u ocultar la carta
                    if (matchesSearch && matchesEstado) {
                        card.classList.remove('hidden');
                    } else {
                        card.classList.add('hidden');
                    }
                });
            }

            searchInput.addEventListener('input', applyFilters);
            statusFilter.addEventListener('change', applyFilters);
            applyFilters();
        });

        // Función para aplicar filtros (botón)
        window.aplicarFiltros = function() {
            const searchText = document.getElementById('search-title').value.toLowerCase();
            const statusValue = document.getElementById('status-filter').value;
            const dateStart = document.getElementById('date-start').value;
            const dateEnd = document.getElementById('date-end').value;

            // Filtrar las tarjetas de estadísticas
            const cards = document.querySelectorAll('.stat-card');
            cards.forEach(card => {
                const title = card.querySelector('.stat-title').textContent.toLowerCase();
                const matchesSearch = title.includes(searchText);
                let matchesEstado = statusValue === 'all' || title === statusValue;
                if (matchesSearch && matchesEstado) {
                    card.classList.remove('hidden');
                } else {
                    card.classList.add('hidden');
                }
            });
        };

        // Eliminar lógica de descarga de PDF y actualizar filtro de estados
        // Actualizar filtro de estados en el dashboard si existe
        const statusFilter = document.getElementById('status-filter');
        if (statusFilter) {
            statusFilter.innerHTML = '';
            const estados = ['Resueltas', 'Pendientes', 'En Proceso', 'En Revisión', 'Rechazadas', 'Suspendidas'];
            const optionAll = document.createElement('option');
            optionAll.value = 'all';
            optionAll.textContent = 'Todos los Estados';
            statusFilter.appendChild(optionAll);
            estados.forEach(e => {
                const opt = document.createElement('option');
                opt.value = e.toLowerCase();
                opt.textContent = e;
                statusFilter.appendChild(opt);
            });
        }
    });
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . 'views/Master.php';
?>
