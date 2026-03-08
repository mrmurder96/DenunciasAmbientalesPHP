<?php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../utils/db.php';

use Dompdf\Dompdf;
use Dompdf\Options;

class ExportPDFController {
    private $db;
    private $usuario;
    
    public function __construct($usuario = null) {
        $this->db = getDB();
        $this->usuario = $usuario;
    }
    
    /**
     * Exportar tabla de denuncias a PDF
     */
    public function exportarDenunciasPDF($filtros = []) {
        // Verificar permisos según rol
        $esAdmin = $this->usuario && $this->usuario['idRol'] == 1;
        $esEntidad = $this->usuario && $this->usuario['idRol'] == 2;
        
        $whereClause = ['denuncias.estado' => 'A'];
        
        // Si es entidad encargada, filtrar por denuncias asignadas
        if ($esEntidad) {
            $whereClause['denuncias.asignadoA'] = $this->usuario['idUsuario'];
        }
        
        // Aplicar filtros adicionales
        $whereClause = array_merge($whereClause, $filtros);
        
        $denuncias = $this->db->select('denuncias', [
            '[>]denunciantes' => ['idDenunciante' => 'idDenunciante'],
            '[>]subcategoriasdenuncias' => ['idSubcategoria' => 'idSubcategoria'],
            '[>]categoriasdenuncias' => ['subcategoriasdenuncias.idCategoria' => 'idCategoria'],
            '[>]usuarios' => ['asignadoA' => 'idUsuario']
        ], [
            'denuncias.idDenuncia',
            'denuncias.codigoSeguimiento',
            'denuncias.titulo',
            'denuncias.descripcion',
            'denuncias.fechaPresentacion',
            'denuncias.estadoDenuncia',
            'denuncias.lugarDescripcion',
            'denunciantes.nombreCompleto',
            'denunciantes.correo',
            'subcategoriasdenuncias.nombreSubcategoria',
            'categoriasdenuncias.nombreCategoria',
            'usuarios.nombres(asignadoNombres)',
            'usuarios.apellidos(asignadoApellidos)'
        ], $whereClause);
        
        $html = $this->generarHTMLDenuncias($denuncias, $esAdmin ? 'Administrador' : 'Entidad Encargada');
        
        $this->generarPDF($html, 'denuncias_' . date('Y-m-d_H-i-s') . '.pdf');
    }
    
    /**
     * Exportar tabla de usuarios a PDF (Solo Admin)
     */
    public function exportarUsuariosPDF() {
        if (!$this->usuario || $this->usuario['idRol'] != 1) {
            throw new Exception('Solo los administradores pueden exportar usuarios');
        }
        
        $usuarios = $this->db->select('usuarios', [
            '[>]roles' => ['idRol' => 'idRol']
        ], [
            'usuarios.idUsuario',
            'usuarios.nombres',
            'usuarios.apellidos',
            'usuarios.correo',
            'usuarios.estado',
            'roles.nombreRol'
        ], [
            'usuarios.estado[!]' => 'D'
        ]);
        
        $html = $this->generarHTMLUsuarios($usuarios);
        $this->generarPDF($html, 'usuarios_' . date('Y-m-d_H-i-s') . '.pdf');
    }
    
    /**
     * Exportar tabla de seguimientos a PDF
     */
    public function exportarSeguimientosPDF($idDenuncia = null) {
        $whereClause = [];
        
        if ($idDenuncia) {
            $whereClause['seguimientodenuncias.idDenuncia'] = $idDenuncia;
            
            // Verificar permisos para la denuncia específica
            if ($this->usuario && $this->usuario['idRol'] == 2) {
                $denuncia = $this->db->get('denuncias', ['asignadoA'], ['idDenuncia' => $idDenuncia]);
                if (!$denuncia || $denuncia['asignadoA'] != $this->usuario['idUsuario']) {
                    throw new Exception('No tiene permisos para exportar este seguimiento');
                }
            }
        } else if ($this->usuario && $this->usuario['idRol'] == 2) {
            // Si es entidad, solo sus denuncias
            $whereClause['denuncias.asignadoA'] = $this->usuario['idUsuario'];
        }
        
        $seguimientos = $this->db->select('seguimientodenuncias', [
            '[>]denuncias' => ['idDenuncia' => 'idDenuncia'],
            '[>]usuarios' => ['actualizadoPor' => 'idUsuario']
        ], [
            'seguimientodenuncias.idSeguimiento',
            'seguimientodenuncias.nuevoEstado',
            'seguimientodenuncias.comentario',
            'seguimientodenuncias.fechaActualizacion',
            'denuncias.codigoSeguimiento',
            'denuncias.titulo',
            'usuarios.nombres',
            'usuarios.apellidos'
        ], $whereClause);
        
        $html = $this->generarHTMLSeguimientos($seguimientos);
        $this->generarPDF($html, 'seguimientos_' . date('Y-m-d_H-i-s') . '.pdf');
    }
    
    /**
     * Exportar tabla de categorías a PDF (Solo Admin)
     */
    public function exportarCategoriasPDF() {
        if (!$this->usuario || $this->usuario['idRol'] != 1) {
            throw new Exception('Solo los administradores pueden exportar categorías');
        }
        $categorias = $this->db->select('categoriasdenuncias', [
            'idCategoria',
            'nombreCategoria',
            'estado'
        ], [
            'estado[!]' => 'D'
        ]);
        
        $html = $this->generarHTMLCategorias($categorias);
        $this->generarPDF($html, 'categorias_' . date('Y-m-d_H-i-s') . '.pdf');
    }
    
    /**
     * Generar HTML para denuncias
     */
    private function generarHTMLDenuncias($denuncias, $tipoUsuario) {
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <h1>Reporte de Denuncias Ambientales</h1>
            <style>
                body { font-family: Arial, sans-serif; font-size: 11px; margin: 0; padding: 20px; }
                .header { text-align: center; margin-bottom: 30px; border-bottom: 3px solid #2563eb; padding-bottom: 20px; }
                .header h1 { color: #1f2937; font-size: 24px; margin: 0; }
                .header h2 { color: #059669; font-size: 18px; margin: 5px 0; }
                .info-box { background: #f8fafc; padding: 15px; border-left: 4px solid #3b82f6; margin-bottom: 20px; }
                table { width: 100%; border-collapse: collapse; margin-top: 15px; }
                th { background: #1f2937; color: white; padding: 10px 8px; text-align: left; font-size: 10px; font-weight: bold; }
                td { padding: 8px; border-bottom: 1px solid #e5e7eb; font-size: 10px; }
                tr:nth-child(even) { background: #f9fafb; }
                .estado-pendiente { background: #fef3c7; color: #92400e; padding: 3px 8px; border-radius: 12px; font-size: 9px; }
                .estado-proceso { background: #dbeafe; color: #1e40af; padding: 3px 8px; border-radius: 12px; font-size: 9px; }
                .estado-resuelto { background: #d1fae5; color: #065f46; padding: 3px 8px; border-radius: 12px; font-size: 9px; }
                .codigo { font-family: monospace; background: #f1f5f9; padding: 2px 6px; border-radius: 4px; }
                .footer { margin-top: 30px; text-align: center; font-size: 9px; color: #6b7280; border-top: 1px solid #e5e7eb; padding-top: 15px; }
                .logo { width: 60px; height: 60px; background: #059669; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; color: white; font-size: 24px; margin-bottom: 10px; }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="logo">🌿</div>
                <h1>SISTEMA DE DENUNCIAS AMBIENTALES</h1>
                <h2>Reporte de Denuncias Registradas</h2>
            </div>
            
            <div class="info-box">
                <strong>Información del Reporte:</strong><br>
                📅 <strong>Fecha de Generación:</strong> ' . date('d/m/Y H:i:s') . '<br>
                👤 <strong>Generado por:</strong> ' . ($this->usuario['nombres'] ?? 'Sistema') . ' ' . ($this->usuario['apellidos'] ?? '') . '<br>
                🏷️ <strong>Tipo de Usuario:</strong> ' . $tipoUsuario . '<br>
                📊 <strong>Total de Registros:</strong> ' . count($denuncias) . '
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th style="width: 12%">Código</th>
                        <th style="width: 25%">Título</th>
                        <th style="width: 12%">Estado</th>
                        <th style="width: 10%">Fecha</th>
                        <th style="width: 15%">Categoría</th>
                        <th style="width: 15%">Denunciante</th>
                        <th style="width: 11%">Lugar</th>
                    </tr>
                </thead>
                <tbody>';
        
        foreach ($denuncias as $denuncia) {
            $estadoClass = 'estado-pendiente';
            if ($denuncia['estadoDenuncia'] == 'En Proceso') $estadoClass = 'estado-proceso';
            if ($denuncia['estadoDenuncia'] == 'Resuelto') $estadoClass = 'estado-resuelto';
            
            $html .= '<tr>
                        <td><span class="codigo">' . htmlspecialchars($denuncia['codigoSeguimiento']) . '</span></td>
                        <td>' . htmlspecialchars(substr($denuncia['titulo'], 0, 40)) . (strlen($denuncia['titulo']) > 40 ? '...' : '') . '</td>
                        <td><span class="' . $estadoClass . '">' . htmlspecialchars($denuncia['estadoDenuncia']) . '</span></td>
                        <td>' . date('d/m/Y', strtotime($denuncia['fechaPresentacion'])) . '</td>
                        <td>' . htmlspecialchars($denuncia['nombreCategoria']) . '</td>
                        <td>' . htmlspecialchars($denuncia['nombreCompleto']) . '</td>
                        <td>' . htmlspecialchars(substr($denuncia['lugarDescripcion'], 0, 20)) . '</td>
                    </tr>';
        }
        
        $html .= '
                </tbody>
            </table>
            
            <div class="footer">
                <p><strong>Sistema de Denuncias Ambientales</strong> - Reporte generado automáticamente</p>
                <p>Este documento contiene información confidencial y está destinado únicamente para uso oficial</p>
            </div>
        </body>
        </html>';
        
        return $html;
    }
    
    /**
     * Generar HTML para usuarios
     */
    private function generarHTMLUsuarios($usuarios) {
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Reporte de Usuarios del Sistema</title>
            <style>
                body { font-family: Arial, sans-serif; font-size: 12px; margin: 0; padding: 20px; }
                .header { text-align: center; margin-bottom: 30px; border-bottom: 3px solid #dc2626; padding-bottom: 20px; }
                .header h1 { color: #1f2937; font-size: 24px; margin: 0; }
                .header h2 { color: #dc2626; font-size: 18px; margin: 5px 0; }
                .info-box { background: #fef2f2; padding: 15px; border-left: 4px solid #dc2626; margin-bottom: 20px; }
                table { width: 100%; border-collapse: collapse; margin-top: 15px; }
                th { background: #1f2937; color: white; padding: 12px; text-align: left; font-weight: bold; }
                td { padding: 10px; border-bottom: 1px solid #e5e7eb; }
                tr:nth-child(even) { background: #f9fafb; }
                .rol-admin { background: #dbeafe; color: #1e40af; padding: 4px 8px; border-radius: 12px; font-size: 11px; }
                .rol-entidad { background: #d1fae5; color: #065f46; padding: 4px 8px; border-radius: 12px; font-size: 11px; }
                .estado-activo { color: #059669; font-weight: bold; }
                .estado-inactivo { color: #dc2626; font-weight: bold; }
                .footer { margin-top: 30px; text-align: center; font-size: 10px; color: #6b7280; border-top: 1px solid #e5e7eb; padding-top: 15px; }
                .logo { width: 60px; height: 60px; background: #dc2626; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; color: white; font-size: 24px; margin-bottom: 10px; }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="logo">👥</div>
                <h1>SISTEMA ANTI-CORRUPCIÓN</h1>
                <h2>Reporte de Usuarios Registrados</h2>
            </div>
            
            <div class="info-box">
                <strong>⚠️ DOCUMENTO CONFIDENCIAL</strong><br>
                📅 <strong>Fecha de Generación:</strong> ' . date('d/m/Y H:i:s') . '<br>
                👤 <strong>Generado por:</strong> ' . ($this->usuario['nombres'] ?? 'Sistema') . ' ' . ($this->usuario['apellidos'] ?? '') . '<br>
                📊 <strong>Total de Usuarios:</strong> ' . count($usuarios) . '<br>
                🔒 <strong>Nivel de Acceso:</strong> Solo Administradores
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre Completo</th>
                        <th>Correo Electrónico</th>
                        <th>Rol</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>';
        
        foreach ($usuarios as $usuario) {
            $rolClass = $usuario['nombreRol'] == 'Administrador' ? 'rol-admin' : 'rol-entidad';
            $estadoClass = $usuario['estado'] == 'A' ? 'estado-activo' : 'estado-inactivo';
            $estadoTexto = $usuario['estado'] == 'A' ? 'Activo' : 'Inactivo';
            
            $html .= '<tr>
                        <td>' . $usuario['idUsuario'] . '</td>
                        <td>' . htmlspecialchars($usuario['nombres'] . ' ' . $usuario['apellidos']) . '</td>
                        <td>' . htmlspecialchars($usuario['correo']) . '</td>
                        <td><span class="' . $rolClass . '">' . htmlspecialchars($usuario['nombreRol']) . '</span></td>
                        <td><span class="' . $estadoClass . '">' . $estadoTexto . '</span></td>
                    </tr>';
        }
        
        $html .= '
                </tbody>
            </table>
            
            <div class="footer">
                <p><strong>Sistema Anti-Corrupción</strong> - Reporte generado automáticamente</p>
                <p>⚠️ Este documento contiene información altamente confidencial - Uso restringido</p>
            </div>
        </body>
        </html>';
        
        return $html;
    }
    
    /**
     * Generar HTML para seguimientos
     */
    private function generarHTMLSeguimientos($seguimientos) {
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Reporte de Seguimiento de Denuncias</title>
            <style>
                body { font-family: Arial, sans-serif; font-size: 11px; margin: 0; padding: 20px; }
                .header { text-align: center; margin-bottom: 30px; border-bottom: 3px solid #7c3aed; padding-bottom: 20px; }
                .header h1 { color: #1f2937; font-size: 24px; margin: 0; }
                .header h2 { color: #7c3aed; font-size: 18px; margin: 5px 0; }
                .info-box { background: #faf5ff; padding: 15px; border-left: 4px solid #7c3aed; margin-bottom: 20px; }
                table { width: 100%; border-collapse: collapse; margin-top: 15px; }
                th { background: #1f2937; color: white; padding: 10px 8px; text-align: left; font-size: 10px; font-weight: bold; }
                td { padding: 8px; border-bottom: 1px solid #e5e7eb; font-size: 10px; }
                tr:nth-child(even) { background: #f9fafb; }
                .comentario { max-width: 200px; word-wrap: break-word; }
                .footer { margin-top: 30px; text-align: center; font-size: 9px; color: #6b7280; border-top: 1px solid #e5e7eb; padding-top: 15px; }
                .logo { width: 60px; height: 60px; background: #7c3aed; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; color: white; font-size: 24px; margin-bottom: 10px; }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="logo">📋</div>
                <h1>SISTEMA DE SEGUIMIENTO</h1>
                <h2>Registro de Actividades y Estados</h2>
            </div>
            
            <div class="info-box">
                <strong>Información del Seguimiento:</strong><br>
                📅 <strong>Fecha de Generación:</strong> ' . date('d/m/Y H:i:s') . '<br>
                👤 <strong>Generado por:</strong> ' . ($this->usuario['nombres'] ?? 'Sistema') . ' ' . ($this->usuario['apellidos'] ?? '') . '<br>
                📊 <strong>Total de Registros:</strong> ' . count($seguimientos) . '
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>ID Seguimiento</th>
                        <th>Código Denuncia</th>
                        <th>Título Denuncia</th>
                        <th>Estado</th>
                        <th>Comentarios</th>
                        <th>Fecha</th>
                        <th>Actualizado Por</th>
                    </tr>
                </thead>
                <tbody>';
        
        foreach ($seguimientos as $seg) {
            $idSeguimiento = $seg['idSeguimiento'] ?? '';
            $codigoSeguimiento = $seg['codigoSeguimiento'] ?? '';
            $titulo = $seg['titulo'] ?? '';
            $nuevoEstado = $seg['nuevoEstado'] ?? '';
            $comentario = $seg['comentario'] ?? '';
            $fechaActualizacion = $seg['fechaActualizacion'] ?? '';
            $nombres = $seg['nombres'] ?? '';
            $apellidos = $seg['apellidos'] ?? '';
            $html .= '<tr>
                        <td>' . $idSeguimiento . '</td>
                        <td><span style="font-family: monospace; background: #f1f5f9; padding: 2px 6px; border-radius: 4px;">' . htmlspecialchars($codigoSeguimiento) . '</span></td>
                        <td>' . htmlspecialchars(substr($titulo, 0, 30)) . (strlen($titulo) > 30 ? '...' : '') . '</td>
                        <td>' . htmlspecialchars($nuevoEstado) . '</td>
                        <td class="comentario">' . htmlspecialchars(substr($comentario, 0, 60)) . (strlen($comentario) > 60 ? '...' : '') . '</td>
                        <td>' . ($fechaActualizacion ? date('d/m/Y H:i', strtotime($fechaActualizacion)) : '') . '</td>
                        <td>' . htmlspecialchars($nombres . ' ' . $apellidos) . '</td>
                    </tr>';
        }
        
        $html .= '
                </tbody>
            </table>
            
            <div class="footer">
                <p><strong>Sistema de Seguimiento</strong> - Reporte generado automáticamente</p>
                <p>Este documento registra la trazabilidad completa de las acciones realizadas</p>
            </div>
        </body>
        </html>';
        
        return $html;
    }
    
    /**
     * Generar HTML para categorías
     */
    private function generarHTMLCategorias($categorias) {
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Reporte de Categorías de Denuncias</title>
            <style>
                body { font-family: Arial, sans-serif; font-size: 12px; margin: 0; padding: 20px; }
                .header { text-align: center; margin-bottom: 30px; border-bottom: 3px solid #059669; padding-bottom: 20px; }
                .header h1 { color: #1f2937; font-size: 24px; margin: 0; }
                .header h2 { color: #059669; font-size: 18px; margin: 5px 0; }
                .info-box { background: #ecfdf5; padding: 15px; border-left: 4px solid #059669; margin-bottom: 20px; }
                table { width: 100%; border-collapse: collapse; margin-top: 15px; }
                th { background: #1f2937; color: white; padding: 12px; text-align: left; font-weight: bold; }
                td { padding: 10px; border-bottom: 1px solid #e5e7eb; }
                tr:nth-child(even) { background: #f9fafb; }
                .estado-activo { background: #d1fae5; color: #065f46; padding: 4px 8px; border-radius: 12px; font-size: 11px; }
                .estado-inactivo { background: #fee2e2; color: #991b1b; padding: 4px 8px; border-radius: 12px; font-size: 11px; }
                .descripcion { max-width: 300px; word-wrap: break-word; }
                .footer { margin-top: 30px; text-align: center; font-size: 10px; color: #6b7280; border-top: 1px solid #e5e7eb; padding-top: 15px; }
                .logo { width: 60px; height: 60px; background: #059669; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; color: white; font-size: 24px; margin-bottom: 10px; }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="logo">📋</div>
                <h1>SISTEMA DE DENUNCIAS AMBIENTALES</h1>
                <h2>Reporte de Categorías de Denuncias</h2>
            </div>
            
            <div class="info-box">
                <strong>Información del Reporte:</strong><br>
                📅 <strong>Fecha de Generación:</strong> ' . date('d/m/Y H:i:s') . '<br>
                👤 <strong>Generado por:</strong> ' . ($this->usuario['nombres'] ?? 'Sistema') . ' ' . ($this->usuario['apellidos'] ?? '') . '<br>
                🏷️ <strong>Tipo de Usuario:</strong> Administrador<br>
                📊 <strong>Total de Categorías:</strong> ' . count($categorias) . '
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre de Categoría</th>
                        <th>Descripción</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>';
        
        foreach ($categorias as $categoria) {
            $estadoClass = $categoria['estado'] == 'A' ? 'estado-activo' : 'estado-inactivo';
            $estadoTexto = $categoria['estado'] == 'A' ? 'Activa' : 'Inactiva';
            
            $html .= '<tr>
                        <td>' . $categoria['idCategoria'] . '</td>
                        <td><strong>' . htmlspecialchars($categoria['nombreCategoria']) . '</strong></td>
                        <td class="descripcion">Sin descripción</td>
                        <td><span class="' . $estadoClass . '">' . $estadoTexto . '</span></td>
                    </tr>';
        }
        
        $html .= '
                </tbody>
            </table>
            
            <div class="footer">
                <p><strong>Sistema de Denuncias Ambientales</strong> - Reporte generado automáticamente</p>
                <p>Este documento contiene la configuración de categorías del sistema</p>
            </div>
        </body>
        </html>';
        
        return $html;
    }
    
    /**
     * Generar PDF
     */
    private function generarPDF($html, $filename) {
        $options = new Options();
        $options->set('defaultFont', 'Arial');
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');
        
        echo $dompdf->output();
        exit;
    }
}
?>
