<?php
require_once '../models/RecuperacionContrasena.php';
require_once '../controllers/CorreoController.php';

class RecuperaContrasenaController {
    private $db;
    private $recuperacionModel;
    public function __construct($db) {
        $this->db = $db;
        $this->recuperacionModel = new RecuperacionContrasena($db);
    }
    public function solicitarRecuperacion($nombreUsuario) {
        $usuario = $this->db->get('usuarios', '*', ['nombreUsuario' => $nombreUsuario]);
        if (!$usuario) {
            return ['error' => 'Usuario no encontrado'];
        }
        $token = bin2hex(random_bytes(32));
        $expiracion = date('Y-m-d H:i:s', strtotime('+1 hour'));
        $this->recuperacionModel->crearToken($usuario['idUsuario'], $token, $expiracion);
        $enlace = 'http://localhost:8080/Integrador/views/recupera_contrasena.php?token=' . $token;
        $correoController = new CorreoController();
        $enviado = $correoController->enviarCorreoRecuperacion($usuario['correo'], $usuario['nombres'], $enlace);
        if (!$enviado) {
            return ['error' => 'No se pudo enviar el correo. Intente más tarde.'];
        }
        return ['success' => 'Correo enviado'];
    }

    public function validarToken($token) {
        $registro = $this->recuperacionModel->obtenerPorToken($token);
        if (!$registro) {
            return ['error' => 'Token inválido o expirado'];
        }
        return ['success' => 'Token válido', 'idUsuario' => $registro['idUsuario']];
    }
    public function cambiarContrasena($idUsuario, $nuevaContrasena, $token = null) {
        $hash = password_hash($nuevaContrasena, PASSWORD_BCRYPT);
        $this->db->update('usuarios', ['contrasena' => $hash], ['idUsuario' => $idUsuario]);
        // Si se pasa el token, marcarlo como usado
        if ($token) {
            $registro = $this->recuperacionModel->obtenerPorToken($token);
            if ($registro && isset($registro['id'])) {
                $this->recuperacionModel->marcarUsado($registro['id']);
            }
        }
        return ['success' => 'Contraseña actualizada'];
    }
}
