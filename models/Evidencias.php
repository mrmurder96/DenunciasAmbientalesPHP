<?php
class Evidencias {
    private $conn;
    public function __construct() {
        $this->conn = new mysqli('localhost', 'root', '', 'basedatosdenunciasambientales');
        if ($this->conn->connect_error) {
            die('Error de conexión a la base de datos: ' . $this->conn->connect_error);
        }
    }

    public function getAll() {
        $result = $this->conn->query("SELECT * FROM evidencias");
        $rows = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
            $result->free();
        }
        return $rows;
    }

    public function getByDenunciaId($denunciaId) {
        $stmt = $this->conn->prepare("SELECT 
            idEvidencia,
            idDenuncia,
            tipoEvidencia,
            rutaArchivo,
            fechaCarga as fechaSubida,
            estado
            FROM evidencias 
            WHERE idDenuncia = ? 
            ORDER BY fechaCarga DESC");
        $stmt->bind_param("i", $denunciaId);
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = [];
        while ($row = $result->fetch_assoc()) {
            // Extraer nombre del archivo de la ruta
            $row['nombreArchivo'] = basename($row['rutaArchivo']);
            
            // Determinar tipo de archivo basado en extensión
            $extension = strtolower(pathinfo($row['nombreArchivo'], PATHINFO_EXTENSION));
            if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                $row['tipoArchivo'] = 'image/' . ($extension === 'jpg' ? 'jpeg' : $extension);
            } elseif (in_array($extension, ['mp4', 'avi', 'mov', 'wmv'])) {
                $row['tipoArchivo'] = 'video/' . $extension;
            } else {
                $row['tipoArchivo'] = 'application/octet-stream';
            }
            
            $rows[] = $row;
        }
        $stmt->close();
        return $rows;
    }

    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM evidencias WHERE idEvidencia = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        return $row;
    }

    public function create($data) {
        // Corregir campos tipo -> tipoEvidencia, ruta -> rutaArchivo
        if (isset($data['tipo'])) {
            $data['tipoEvidencia'] = $data['tipo'];
            unset($data['tipo']);
        }
        if (isset($data['ruta'])) {
            $data['rutaArchivo'] = $data['ruta'];
            unset($data['ruta']);
        }
        $stmt = $this->conn->prepare("INSERT INTO evidencias (idDenuncia, tipoEvidencia, rutaArchivo, fechaCarga, estado) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param(
            "issss",
            $data['idDenuncia'],
            $data['tipoEvidencia'],
            $data['rutaArchivo'],
            $data['fechaCarga'],
            $data['estado']
        );
        $stmt->execute();
        $insertId = $stmt->insert_id;
        $stmt->close();
        return $insertId;
    }

    public function update($id, $data) {
        $sets = [];
        $params = [];
        $types = '';
        foreach ($data as $key => $value) {
            $sets[] = "$key = ?";
            $params[] = $value;
            $types .= 's';
        }
        $params[] = $id;
        $types .= 'i';
        $sql = "UPDATE evidencias SET " . implode(', ', $sets) . " WHERE idEvidencia = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }

    public function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM evidencias WHERE idEvidencia = ?");
        $stmt->bind_param("i", $id);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }

    public function __destruct() {
        if ($this->conn) {
            $this->conn->close();
        }
    }
}
