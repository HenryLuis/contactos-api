<?php
class Mensaje {
    private $conn;
    private $table_name = "mensajes";

    public $id;
    public $sitio_id;
    public $nombre;
    public $email;
    public $telefono;
    public $mensaje;
    public $fecha_envio;
    public $estado;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function crear() {
        $query = "INSERT INTO " . $this->table_name . " 
                 SET sitio_id=:sitio_id, nombre=:nombre, email=:email, 
                     telefono=:telefono, mensaje=:mensaje, estado='nuevo'";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":sitio_id", $this->sitio_id);
        $stmt->bindParam(":nombre", $this->nombre);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":telefono", $this->telefono);
        $stmt->bindParam(":mensaje", $this->mensaje);
        
        return $stmt->execute();
    }

    public function leer($pagina = 1, $registros_por_pagina = 10, $busqueda = "", $sitio_id = null, $estado = "") {
        $desde = ($pagina - 1) * $registros_por_pagina;
        
        $query = "SELECT m.*, s.nombre as sitio_nombre 
                  FROM " . $this->table_name . " m 
                  LEFT JOIN sitios s ON m.sitio_id = s.id 
                  WHERE 1=1";
        
        $params = [];
        $types = "";
        
        if (!empty($busqueda)) {
            $query .= " AND (m.nombre LIKE ? OR m.email LIKE ? OR m.mensaje LIKE ?)";
            $search_param = "%{$busqueda}%";
            $params[] = $search_param;
            $params[] = $search_param;
            $params[] = $search_param;
            $types .= "sss";
        }
        
        if ($sitio_id) {
            $query .= " AND m.sitio_id = ?";
            $params[] = $sitio_id;
            $types .= "i";
        }
        
        if (!empty($estado)) {
            $query .= " AND m.estado = ?";
            $params[] = $estado;
            $types .= "s";
        }
        
        $query .= " ORDER BY m.fecha_envio DESC LIMIT ?, ?";
        $params[] = (int)$desde;
        $params[] = (int)$registros_por_pagina;
        $types .= "ii";
        
        $stmt = $this->conn->prepare($query);
        
        // Vincular parámetros correctamente
        foreach ($params as $key => $value) {
            $param_type = PDO::PARAM_STR;
            if ($types[$key] === 'i') {
                $param_type = PDO::PARAM_INT;
            }
            $stmt->bindValue($key + 1, $value, $param_type);
        }
        
        $stmt->execute();
        return $stmt;
    }

    // Método alternativo más simple
    public function leerSimple($pagina = 1, $registros_por_pagina = 10) {
        $desde = ($pagina - 1) * $registros_por_pagina;
        
        $query = "SELECT m.*, s.nombre as sitio_nombre 
                  FROM " . $this->table_name . " m 
                  LEFT JOIN sitios s ON m.sitio_id = s.id 
                  ORDER BY m.fecha_envio DESC 
                  LIMIT :desde, :registros_por_pagina";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':desde', $desde, PDO::PARAM_INT);
        $stmt->bindParam(':registros_por_pagina', $registros_por_pagina, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt;
    }

    public function obtenerPorId($id) {
        $query = "SELECT m.*, s.nombre as sitio_nombre 
                  FROM " . $this->table_name . " m 
                  LEFT JOIN sitios s ON m.sitio_id = s.id 
                  WHERE m.id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$id]);
        return $stmt;
    }

    public function totalRegistros($busqueda = "", $sitio_id = null, $estado = "") {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name . " m WHERE 1=1";
        $params = [];
        
        if (!empty($busqueda)) {
            $query .= " AND (m.nombre LIKE ? OR m.email LIKE ? OR m.mensaje LIKE ?)";
            $search_param = "%{$busqueda}%";
            $params[] = $search_param;
            $params[] = $search_param;
            $params[] = $search_param;
        }
        
        if ($sitio_id) {
            $query .= " AND m.sitio_id = ?";
            $params[] = $sitio_id;
        }
        
        if (!empty($estado)) {
            $query .= " AND m.estado = ?";
            $params[] = $estado;
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['total'];
    }

    public function actualizarEstado() {
        $query = "UPDATE " . $this->table_name . " SET estado = ? WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([$this->estado, $this->id]);
    }

    public function eliminar() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([$this->id]);
    }
}
?>