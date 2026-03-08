<?php
require_once __DIR__ . '/../utils/db.php';
class Reportes {
    private $db;
    public function __construct() {
        $this->db = getDB();
    }
    public function getAll() { return $this->db->select('reportes', '*'); }
    public function getById($id) { return $this->db->get('reportes', '*', ['idReporte' => $id]); }
    public function create($data) { return $this->db->insert('reportes', $data); }
    public function update($id, $data) { return $this->db->update('reportes', $data, ['idReporte' => $id]); }
    public function delete($id) { return $this->db->delete('reportes', ['idReporte' => $id]); }
}
