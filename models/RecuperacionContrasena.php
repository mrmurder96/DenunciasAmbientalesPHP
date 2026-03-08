<?php
// Modelo para recuperación de contraseña
class RecuperacionContrasena {
    private $db;
    public function __construct($db) {
        $this->db = $db;
    }
    public function crearToken($idUsuario, $token, $expiracion) {
        return $this->db->insert('recuperacion_contrasena', [
            'idUsuario' => $idUsuario,
            'token' => $token,
            'fechaExpiracion' => $expiracion,
        ]);
    }
    public function obtenerPorToken($token) {
        return $this->db->get('recuperacion_contrasena', '*', [
            'token' => $token,
            'usado' => 0,
            'fechaExpiracion[>]' => date('Y-m-d H:i:s'),
        ]);
    }
    public function marcarUsado($id) {
        return $this->db->update('recuperacion_contrasena', ['usado' => 1], ['id' => $id]);
    }
}
