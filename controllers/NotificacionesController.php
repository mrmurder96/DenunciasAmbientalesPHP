<?php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../utils/db.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

class NotificacionesController {
    private $db;
    private $mailer;
    
    public function __construct() {
        $this->db = getDB();
        $this->configurarMailer();
    }
    
    /**
     * Configurar PHPMailer
     */
    private function configurarMailer() {
        $this->mailer = new PHPMailer(true);
        
        // Cargar configuración
        $config = include __DIR__ . '/../config/email.php';
        
        try {
            // Configuración del servidor SMTP
            $this->mailer->isSMTP();
            $this->mailer->Host = $config['smtp']['host'];
            $this->mailer->SMTPAuth = $config['smtp']['auth'];
            $this->mailer->Username = $config['smtp']['username'];
            $this->mailer->Password = $config['smtp']['password'];
            $this->mailer->SMTPSecure = $config['smtp']['encryption'] === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : PHPMailer::ENCRYPTION_SMTPS;
            $this->mailer->Port = $config['smtp']['port'];
            $this->mailer->CharSet = $config['options']['charset'];
            $this->mailer->Timeout = $config['options']['timeout'];
            
            // Debug si está habilitado
            if ($config['options']['debug'] > 0) {
                $this->mailer->SMTPDebug = $config['options']['debug'];
                $this->mailer->Debugoutput = 'html';
            }
            
            // Configuración del remitente
            $this->mailer->setFrom($config['from']['email'], $config['from']['name']);
            
        } catch (Exception $e) {
            error_log("Error configurando mailer: " . $e->getMessage());
        }
    }
    
    /**
     * Enviar notificación cuando cambia el estado de seguimiento
     */
    public function notificarCambioSeguimiento($idSeguimiento, $idDenuncia) {
        try {
            // Obtener datos del seguimiento
            $seguimiento = $this->db->get('seguimientodenuncias', [
                'idSeguimiento',
                'nuevoEstado',
                'comentario',
                'fechaActualizacion'
            ], ['idSeguimiento' => $idSeguimiento]);
            
            // Obtener datos de la denuncia
            $denuncia = $this->db->get('denuncias', [
                '[>]denunciantes' => ['idDenunciante' => 'idDenunciante'],
                '[>]subcategoriasdenuncias' => ['idSubcategoria' => 'idSubcategoria'],
                '[>]categoriasdenuncias' => ['subcategoriasdenuncias.idCategoria' => 'idCategoria'],
                '[>]usuarios' => ['asignadoA' => 'idUsuario']
            ], [
                'denuncias.idDenuncia',
                'denuncias.codigoSeguimiento',
                'denuncias.titulo',
                'denuncias.descripcion',
                'denuncias.estadoDenuncia',
                'denunciantes.nombreCompleto',
                'denunciantes.correo(denuncianteCorreo)',
                'categoriasdenuncias.nombreCategoria',
                'usuarios.correo(entidadCorreo)',
                'usuarios.nombres(entidadNombres)',
                'usuarios.apellidos(entidadApellidos)'
            ], ['denuncias.idDenuncia' => $idDenuncia]);
            
            if (!$seguimiento || !$denuncia) {
                throw new Exception('No se encontraron los datos necesarios para la notificación');
            }
            
            // Determinar tipo de denuncia (ambiental o corrupción)
            $esAmbiental = strpos(strtolower($denuncia['nombreCategoria']), 'ambient') !== false ||
                           strpos(strtolower($denuncia['nombreCategoria']), 'ecolog') !== false ||
                           strpos(strtolower($denuncia['nombreCategoria']), 'contamin') !== false;
            
            // Notificar al denunciante
            $this->enviarNotificacionDenunciante($denuncia, $seguimiento, $esAmbiental);
            
            // Notificar a la entidad encargada
            $this->enviarNotificacionEntidad($denuncia, $seguimiento, $esAmbiental);
            
            return true;
            
        } catch (Exception $e) {
            error_log("Error enviando notificaciones: " . $e->getMessage());
            return false;
        }
    }

/**
 * Enviar notificación al denunciante
 */
private function enviarNotificacionDenunciante($denuncia, $seguimiento, $esAmbiental) {
    if (empty($denuncia['denuncianteCorreo'])) {
        return false;
    }
    
    $this->mailer->clearAddresses();
    $this->mailer->addAddress($denuncia['denuncianteCorreo'], $denuncia['nombreCompleto']);
    
    if ($esAmbiental) {
        $this->mailer->Subject = '🌱 Actualización de su Denuncia Ambiental - ' . $denuncia['codigoSeguimiento'];
        $htmlBody = $this->generarHTMLDenuncianteAmbiental($denuncia, $seguimiento);
    } else {
        $this->mailer->Subject = '⚖️ Actualización de su Denuncia Anti-Corrupción - ' . $denuncia['codigoSeguimiento'];
        $htmlBody = $this->generarHTMLDenuncianteCorrupcion($denuncia, $seguimiento);
    }
    
    $this->mailer->isHTML(true);
    $this->mailer->Body = $htmlBody;
    $this->mailer->AltBody = strip_tags($htmlBody);
    
    return $this->mailer->send();
}

/**
 * Enviar notificación a la entidad encargada
 */
private function enviarNotificacionEntidad($denuncia, $seguimiento, $esAmbiental) {
    if (empty($denuncia['entidadCorreo'])) {
        return false;
    }
    
    $this->mailer->clearAddresses();
    $this->mailer->addAddress($denuncia['entidadCorreo'], $denuncia['entidadNombres'] . ' ' . $denuncia['entidadApellidos']);
    
    if ($esAmbiental) {
        $this->mailer->Subject = '🌿 Seguimiento Actualizado - Denuncia Ambiental ' . $denuncia['codigoSeguimiento'];
        $htmlBody = $this->generarHTMLEntidadAmbiental($denuncia, $seguimiento);
    } else {
        $this->mailer->Subject = '🔍 Seguimiento Actualizado - Denuncia Anti-Corrupción ' . $denuncia['codigoSeguimiento'];
        $htmlBody = $this->generarHTMLEntidadCorrupcion($denuncia, $seguimiento);
    }
    
    $this->mailer->isHTML(true);
    $this->mailer->Body = $htmlBody;
    $this->mailer->AltBody = strip_tags($htmlBody);
    
    return $this->mailer->send();
}

/**
 * Generar HTML para denunciante - Denuncia Ambiental
 */
private function generarHTMLDenuncianteAmbiental($denuncia, $seguimiento) {
    return '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Actualización de Denuncia Ambiental</title>
        <style>
            body { font-family: "Segoe UI", Arial, sans-serif; line-height: 1.6; margin: 0; padding: 0; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
            .container { max-width: 600px; margin: 20px auto; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
            .header { background: linear-gradient(135deg, #48cc6c 0%, #37a661 100%); color: white; padding: 30px; text-align: center; }
            .header h1 { margin: 0; font-size: 28px; font-weight: 300; }
            .header .icon { font-size: 50px; margin-bottom: 15px; }
            .content { padding: 30px; }
            .status-card { background: #f8fffa; border: 2px solid #48cc6c; border-radius: 10px; padding: 20px; margin: 20px 0; text-align: center; }
            .status-card h2 { color: #37a661; margin: 0 0 10px 0; font-size: 24px; }
            .status-card .status { font-size: 18px; font-weight: bold; color: #2d5016; }
            .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin: 20px 0; }
            .info-item { background: #f9f9f9; padding: 15px; border-radius: 8px; border-left: 4px solid #48cc6c; }
            .info-label { font-weight: bold; color: #666; font-size: 12px; text-transform: uppercase; margin-bottom: 5px; }
            .info-value { color: #333; font-size: 14px; }
            .comment-section { background: #fff7e6; border: 1px solid #ffc107; border-radius: 10px; padding: 20px; margin: 20px 0; }
            .comment-section h3 { color: #e65100; margin: 0 0 10px 0; }
            .footer { background: #37a661; color: white; padding: 25px; text-align: center; }
            .footer a { color: #b3ffcc; text-decoration: none; }
            .btn { display: inline-block; background: #48cc6c; color: white; padding: 12px 24px; border-radius: 25px; text-decoration: none; font-weight: bold; margin: 15px 0; }
            .btn:hover { background: #37a661; }
            @media (max-width: 600px) { .info-grid { grid-template-columns: 1fr; } .container { margin: 10px; border-radius: 10px; } }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <div class="icon">🌱</div>
                <h1>DENUNCIA AMBIENTAL</h1>
                <p>Actualización de Estado</p>
            </div>
            
            <div class="content">
                <div class="status-card">
                    <h2>Nuevo Estado de su Denuncia</h2>
                    <div class="status">' . htmlspecialchars($seguimiento['nuevoEstado']) . '</div>
                </div>
                
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Código de Seguimiento</div>
                        <div class="info-value">' . htmlspecialchars($denuncia['codigoSeguimiento']) . '</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Fecha de Actualización</div>
                        <div class="info-value">' . date('d/m/Y H:i', strtotime($seguimiento['fechaActualizacion'])) . '</div>
                    </div>
                    <div class="info-item" style="grid-column: 1 / -1;">
                        <div class="info-label">Título de la Denuncia</div>
                        <div class="info-value">' . htmlspecialchars($denuncia['titulo']) . '</div>
                    </div>
                </div>
                
                ' . (!empty($seguimiento['comentario']) ? '
                <div class="comment-section">
                    <h3>📝 Comentarios de la Entidad Encargada</h3>
                    <p>' . nl2br(htmlspecialchars($seguimiento['comentario'])) . '</p>
                </div>
                ' : '') . '
                
                <div style="text-align: center; margin: 30px 0;">
                    <a href="#" class="btn">Ver Detalles Completos</a>
                </div>
                
                <div style="background: #e8f5e8; padding: 20px; border-radius: 10px; margin: 20px 0;">
                    <h3 style="color: #37a661; margin: 0 0 15px 0;">🌍 Compromiso Ambiental</h3>
                    <p style="margin: 0; color: #666;">Gracias por contribuir a la protección del medio ambiente. Su denuncia está siendo procesada con la máxima atención para garantizar un futuro sostenible.</p>
                </div>
            </div>
            
            <div class="footer">
                <h3>Sistema de Denuncias Ambientales</h3>
                <p>📧 Para consultas: <a href="mailto:soporte@denuncias-ambientales.gov">soporte@denuncias-ambientales.gov</a></p>
                <p>🌐 Web: <a href="#">www.denuncias-ambientales.gov</a></p>
                <small>Este es un mensaje automático, por favor no responder a este correo.</small>
            </div>
        </div>
    </body>
    </html>';
}

/**
 * Generar HTML para denunciante - Denuncia Anti-Corrupción
 */
private function generarHTMLDenuncianteCorrupcion($denuncia, $seguimiento) {
    return '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Actualización de Denuncia Anti-Corrupción</title>
        <style>
            body { font-family: "Segoe UI", Arial, sans-serif; line-height: 1.6; margin: 0; padding: 0; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
            .container { max-width: 600px; margin: 20px auto; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
            .header { background: linear-gradient(135deg, #dc3545 0%, #b02a37 100%); color: white; padding: 30px; text-align: center; }
            .header h1 { margin: 0; font-size: 28px; font-weight: 300; }
            .header .icon { font-size: 50px; margin-bottom: 15px; }
            .content { padding: 30px; }
            .status-card { background: #fff5f5; border: 2px solid #dc3545; border-radius: 10px; padding: 20px; margin: 20px 0; text-align: center; }
            .status-card h2 { color: #b02a37; margin: 0 0 10px 0; font-size: 24px; }
            .status-card .status { font-size: 18px; font-weight: bold; color: #721c24; }
            .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin: 20px 0; }
            .info-item { background: #f9f9f9; padding: 15px; border-radius: 8px; border-left: 4px solid #dc3545; }
            .info-label { font-weight: bold; color: #666; font-size: 12px; text-transform: uppercase; margin-bottom: 5px; }
            .info-value { color: #333; font-size: 14px; }
            .comment-section { background: #fff7e6; border: 1px solid #ffc107; border-radius: 10px; padding: 20px; margin: 20px 0; }
            .comment-section h3 { color: #e65100; margin: 0 0 10px 0; }
            .footer { background: #b02a37; color: white; padding: 25px; text-align: center; }
            .footer a { color: #ffb3ba; text-decoration: none; }
            .btn { display: inline-block; background: #dc3545; color: white; padding: 12px 24px; border-radius: 25px; text-decoration: none; font-weight: bold; margin: 15px 0; }
            .btn:hover { background: #b02a37; }
            .confidential { background: #fff3cd; border: 1px solid #ffc107; padding: 15px; border-radius: 10px; margin: 20px 0; text-align: center; }
            @media (max-width: 600px) { .info-grid { grid-template-columns: 1fr; } .container { margin: 10px; border-radius: 10px; } }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <div class="icon">⚖️</div>
                <h1>DENUNCIA ANTI-CORRUPCIÓN</h1>
                <p>Actualización de Estado</p>
            </div>
            
            <div class="content">
                <div class="status-card">
                    <h2>Nuevo Estado de su Denuncia</h2>
                    <div class="status">' . htmlspecialchars($seguimiento['nuevoEstado']) . '</div>
                </div>
                
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Código de Seguimiento</div>
                        <div class="info-value">' . htmlspecialchars($denuncia['codigoSeguimiento']) . '</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Fecha de Actualización</div>
                        <div class="info-value">' . date('d/m/Y H:i', strtotime($seguimiento['fechaActualizacion'])) . '</div>
                    </div>
                    <div class="info-item" style="grid-column: 1 / -1;">
                        <div class="info-label">Título de la Denuncia</div>
                        <div class="info-value">' . htmlspecialchars($denuncia['titulo']) . '</div>
                    </div>
                </div>
                
                ' . (!empty($seguimiento['comentario']) ? '
                <div class="comment-section">
                    <h3>📝 Comentarios de la Entidad Encargada</h3>
                    <p>' . nl2br(htmlspecialchars($seguimiento['comentario'])) . '</p>
                </div>
                ' : '') . '
                
                <div class="confidential">
                    <h3 style="color: #e65100; margin: 0 0 10px 0;">🔒 INFORMACIÓN CONFIDENCIAL</h3>
                    <p style="margin: 0; color: #666; font-size: 14px;">Esta comunicación contiene información confidencial. Si no es el destinatario previsto, está prohibida su difusión.</p>
                </div>
                
                <div style="text-align: center; margin: 30px 0;">
                    <a href="#" class="btn">Acceder al Sistema</a>
                </div>
                
                <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin: 20px 0; border-left: 4px solid #dc3545;">
                    <h3 style="color: #b02a37; margin: 0 0 15px 0;">🛡️ Protección del Denunciante</h3>
                    <p style="margin: 0; color: #666;">Su identidad está protegida bajo las leyes de protección al denunciante. Continuamos procesando su caso con la máxima confidencialidad.</p>
                </div>
            </div>
            
            <div class="footer">
                <h3>Sistema Anti-Corrupción</h3>
                <p>📧 Para consultas: <a href="mailto:soporte@anticorrupcion.gov">soporte@anticorrupcion.gov</a></p>
                <p>🌐 Web: <a href="#">www.anticorrupcion.gov</a></p>
                <small>⚠️ Este es un mensaje automático y confidencial, por favor no responder a este correo.</small>
            </div>
        </div>
    </body>
    </html>';
}

/**
 * Generar HTML para entidad - Denuncia Ambiental
 */
private function generarHTMLEntidadAmbiental($denuncia, $seguimiento) {
    return '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Seguimiento Actualizado - Denuncia Ambiental</title>
        <style>
            body { font-family: "Segoe UI", Arial, sans-serif; line-height: 1.6; margin: 0; padding: 0; background: #f5f7fa; }
            .container { max-width: 650px; margin: 20px auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
            .header { background: #28a745; color: white; padding: 25px; text-align: center; }
            .header h1 { margin: 0; font-size: 24px; }
            .content { padding: 30px; }
            .alert { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 8px; margin: 20px 0; }
            .info-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
            .info-table th, .info-table td { padding: 12px; text-align: left; border-bottom: 1px solid #dee2e6; }
            .info-table th { background: #f8f9fa; font-weight: bold; color: #495057; }
            .badge { display: inline-block; padding: 4px 8px; background: #28a745; color: white; border-radius: 12px; font-size: 12px; }
            .footer { background: #f8f9fa; padding: 20px; text-align: center; color: #6c757d; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>🌿 Seguimiento Actualizado</h1>
                <p>Denuncia Ambiental - ' . htmlspecialchars($denuncia['codigoSeguimiento']) . '</p>
            </div>
            
            <div class="content">
                <div class="alert">
                    <strong>📋 Seguimiento registrado exitosamente</strong><br>
                    Se ha actualizado el estado de la denuncia y se ha notificado al denunciante.
                </div>
                
                <table class="info-table">
                    <tr>
                        <th>Código de Seguimiento</th>
                        <td>' . htmlspecialchars($denuncia['codigoSeguimiento']) . '</td>
                    </tr>
                    <tr>
                        <th>Nuevo Estado</th>
                        <td><span class="badge">' . htmlspecialchars($seguimiento['nuevoEstado']) . '</span></td>
                    </tr>
                    <tr>
                        <th>Título de Denuncia</th>
                        <td>' . htmlspecialchars($denuncia['titulo']) . '</td>
                    </tr>
                    <tr>
                        <th>Fecha de Actualización</th>
                        <td>' . date('d/m/Y H:i', strtotime($seguimiento['fechaActualizacion'])) . '</td>
                    </tr>
                    ' . (!empty($seguimiento['comentario']) ? '
                    <tr>
                        <th>Comentarios</th>
                        <td>' . nl2br(htmlspecialchars($seguimiento['comentario'])) . '</td>
                    </tr>
                    ' : '') . '
                </table>
                
                <p><strong>📧 Notificación enviada:</strong> Se ha informado automáticamente al denunciante sobre esta actualización.</p>
            </div>
            
            <div class="footer">
                <p><strong>Sistema de Denuncias Ambientales</strong> - Notificación automática</p>
                <small>Este correo es generado automáticamente por el sistema.</small>
            </div>
        </div>
    </body>
    </html>';
}

/**
 * Generar HTML para entidad - Denuncia Anti-Corrupción
 */
private function generarHTMLEntidadCorrupcion($denuncia, $seguimiento) {
    return '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Seguimiento Actualizado - Denuncia Anti-Corrupción</title>
        <style>
            body { font-family: "Segoe UI", Arial, sans-serif; line-height: 1.6; margin: 0; padding: 0; background: #f5f7fa; }
            .container { max-width: 650px; margin: 20px auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
            .header { background: #dc3545; color: white; padding: 25px; text-align: center; }
            .header h1 { margin: 0; font-size: 24px; }
            .content { padding: 30px; }
            .alert { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 8px; margin: 20px 0; }
            .info-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
            .info-table th, .info-table td { padding: 12px; text-align: left; border-bottom: 1px solid #dee2e6; }
            .info-table th { background: #f8f9fa; font-weight: bold; color: #495057; }
            .badge { display: inline-block; padding: 4px 8px; background: #dc3545; color: white; border-radius: 12px; font-size: 12px; }
            .confidential { background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 8px; margin: 20px 0; text-align: center; }
            .footer { background: #f8f9fa; padding: 20px; text-align: center; color: #6c757d; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>⚖️ Seguimiento Actualizado</h1>
                <p>Denuncia Anti-Corrupción - ' . htmlspecialchars($denuncia['codigoSeguimiento']) . '</p>
            </div>
            
            <div class="content">
                <div class="confidential">
                    <strong>🔒 DOCUMENTO CONFIDENCIAL</strong><br>
                    <small>Esta información está protegida bajo las leyes de confidencialidad</small>
                </div>
                
                <div class="alert">
                    <strong>📋 Seguimiento registrado exitosamente</strong><br>
                    Se ha actualizado el estado de la denuncia y se ha notificado al denunciante de forma segura.
                </div>
                
                <table class="info-table">
                    <tr>
                        <th>Código de Seguimiento</th>
                        <td>' . htmlspecialchars($denuncia['codigoSeguimiento']) . '</td>
                    </tr>
                    <tr>
                        <th>Nuevo Estado</th>
                        <td><span class="badge">' . htmlspecialchars($seguimiento['nuevoEstado']) . '</span></td>
                    </tr>
                    <tr>
                        <th>Título de Denuncia</th>
                        <td>' . htmlspecialchars($denuncia['titulo']) . '</td>
                    </tr>
                    <tr>
                        <th>Fecha de Actualización</th>
                        <td>' . date('d/m/Y H:i', strtotime($seguimiento['fechaActualizacion'])) . '</td>
                    </tr>
                    ' . (!empty($seguimiento['comentario']) ? '
                    <tr>
                        <th>Comentarios</th>
                        <td>' . nl2br(htmlspecialchars($seguimiento['comentario'])) . '</td>
                    </tr>
                    ' : '') . '
                </table>
                
                <p><strong>📧 Notificación enviada:</strong> Se ha informado de manera confidencial al denunciante sobre esta actualización.</p>
            </div>
            
            <div class="footer">
                <p><strong>Sistema Anti-Corrupción</strong> - Notificación automática</p>
                <small>⚠️ Este correo es confidencial y generado automáticamente por el sistema.</small>
            </div>
        </div>
    </body>
    </html>';
}
}
?>
