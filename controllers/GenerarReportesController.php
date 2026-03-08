<?php
// Integrador/controllers/GenerarReportesController.php
// PDF y reportes eliminados
// Puedes agregar aquí cualquier otra lógica que necesites para el backend.

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__) . '/');
}

require_once BASE_PATH . 'utils/db.php';
require_once BASE_PATH . 'vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

class GenerarReportesController {
    private $db;
    public function __construct() {
        $this->db = getDB();
    }

    // Genera el PDF general de todas las denuncias y estadísticas
    public function generarReporteGeneral() {
        $denuncias = $this->db->select('denuncias', [
            '[>]categoriasdenuncias' => ['idSubcategoria' => 'idCategoria'],
            '[>]denunciantes' => ['idDenunciante' => 'idDenunciante'],
            '[>]subcategoriasdenuncias' => ['idSubcategoria' => 'idSubcategoria']
        ], [
            'denuncias.idDenuncia',
            'denuncias.codigoSeguimiento',
            'denuncias.titulo',
            'denuncias.descripcion',
            'denuncias.fechaPresentacion',
            'denuncias.estadoDenuncia',
            'denuncias.lugarDescripcion',
            'categoriasdenuncias.nombreCategoria',
            'subcategoriasdenuncias.nombreSubcategoria',
            'denunciantes.nombreCompleto'
        ], [
            'denuncias.estado[!]' => 'I',
            'ORDER' => ['denuncias.fechaPresentacion' => 'DESC']
        ]);

        $stats = [
            'total' => count($denuncias),
            'pendientes' => $this->db->count('denuncias', ['estadoDenuncia' => 'Pendiente']),
            'proceso' => $this->db->count('denuncias', ['estadoDenuncia' => 'En Proceso']),
            'resueltas' => $this->db->count('denuncias', ['estadoDenuncia' => 'Resuelto']),
            'rechazadas' => $this->db->count('denuncias', ['estadoDenuncia' => 'Rechazado']),
            'revision' => $this->db->count('denuncias', ['estadoDenuncia' => 'En Revisión']),
            'suspendidas' => $this->db->count('denuncias', ['estadoDenuncia' => 'Suspendido']),
        ];

        $options = new Options();
        $options->set('defaultFont', 'Arial');
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $dompdf = new Dompdf($options);
        $html = $this->generarHTMLGeneral($denuncias, $stats);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $filename = 'reporte_general_denuncias.pdf';
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo $dompdf->output();
        exit;
    }

    // HTML para el PDF general
    private function generarHTMLGeneral($denuncias, $stats) {
        ob_start();
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Reporte General de Denuncias</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 0; padding: 20px; }
                .header { text-align: center; border-bottom: 2px solid #427a35; padding-bottom: 20px; margin-bottom: 30px; }
                .title { color: #427a35; font-size: 24px; margin: 0; }
                .subtitle { color: #666; font-size: 14px; margin: 5px 0; }
                .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin: 20px 0; }
                .stat-box { background: #f8f9fa; padding: 15px; border-radius: 8px; text-align: center; border-left: 4px solid #427a35; }
                .stat-number { font-size: 24px; font-weight: bold; color: #427a35; }
                .stat-label { font-size: 12px; color: #666; margin-top: 5px; }
                .table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 10px; }
                .table th { background: #427a35; color: white; padding: 8px 6px; text-align: left; font-size: 9px; }
                .table td { padding: 6px; border-bottom: 1px solid #ddd; font-size: 9px; }
                .table tr:nth-child(even) { background: #f8f9fa; }
                .estado-pendiente { background: #ffc107; color: white; padding: 3px 8px; border-radius: 12px; font-size: 10px; }
                .estado-proceso { background: #17a2b8; color: white; padding: 3px 8px; border-radius: 12px; font-size: 10px; }
                .estado-resuelto { background: #28a745; color: white; padding: 3px 8px; border-radius: 12px; font-size: 10px; }
                .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd; font-size: 10px; color: #666; text-align: center; }
            </style>
        </head>
        <body>
            <div class="header">
                <h1 class="title">📊 REPORTE GENERAL DE DENUNCIAS</h1>
                <p class="subtitle">Sistema de Gestión de Incidencias Ambientales</p>
                <p class="subtitle"><strong>Generado:</strong> <?php echo date('d/m/Y H:i:s'); ?></p>
            </div>
            <div class="stats-grid">
                <div class="stat-box">
                    <div class="stat-number"><?php echo $stats['total']; ?></div>
                    <div class="stat-label">Total Denuncias</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo $stats['pendientes']; ?></div>
                    <div class="stat-label">Pendientes</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo $stats['proceso']; ?></div>
                    <div class="stat-label">En Proceso</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo $stats['resueltas']; ?></div>
                    <div class="stat-label">Resueltas</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo $stats['rechazadas']; ?></div>
                    <div class="stat-label">Rechazadas</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo $stats['revision']; ?></div>
                    <div class="stat-label">En Revisión</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo $stats['suspendidas']; ?></div>
                    <div class="stat-label">Suspendidas</div>
                </div>
            </div>
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Código</th>
                        <th>Título</th>
                        <th>Fecha</th>
                        <th>Categoría</th>
                        <th>Subcategoría</th>
                        <th>Descripción</th>
                        <th>Ubicación</th>
                        <th>Denunciante</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($denuncias as $denuncia): ?>
                        <?php
                        $estadoClass = 'estado-pendiente';
                        if ($denuncia['estadoDenuncia'] === 'En Proceso') {
                            $estadoClass = 'estado-proceso';
                        } elseif ($denuncia['estadoDenuncia'] === 'Resuelto') {
                            $estadoClass = 'estado-resuelto';
                        }
                        ?>
                        <tr>
                            <td>#<?php echo str_pad($denuncia['idDenuncia'], 4, '0', STR_PAD_LEFT); ?></td>
                            <td><?php echo htmlspecialchars($denuncia['codigoSeguimiento'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($denuncia['titulo'] ?? 'Sin título'); ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($denuncia['fechaPresentacion'])); ?></td>
                            <td><?php echo htmlspecialchars($denuncia['nombreCategoria'] ?? 'Sin Categoría'); ?></td>
                            <td><?php echo htmlspecialchars($denuncia['nombreSubcategoria'] ?? 'Sin Subcategoría'); ?></td>
                            <td><?php echo htmlspecialchars(substr($denuncia['descripcion'], 0, 60) . (strlen($denuncia['descripcion']) > 60 ? '...' : '')); ?></td>
                            <td><?php echo htmlspecialchars($denuncia['lugarDescripcion'] ?? 'No especificada'); ?></td>
                            <td><?php echo htmlspecialchars($denuncia['nombreCompleto'] ?? 'Anónimo'); ?></td>
                            <td><span class="<?php echo $estadoClass; ?>"><?php echo $denuncia['estadoDenuncia']; ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="footer">
                <p>📧 Sistema de Gestión de Incidencias Ambientales | Reporte generado automáticamente el <?php echo date('d/m/Y H:i:s'); ?></p>
            </div>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }
}

// Endpoint para manejar la petición del botón PDF
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'descargar_dashboard') {
    $controller = new GenerarReportesController();
    $controller->generarReporteGeneral();
}
?>
