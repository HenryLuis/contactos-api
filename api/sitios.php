<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

include_once '../config/database.php';

class Sitio {
    private $conn;
    private $table_name = "sitios";

    public $id;
    public $nombre;
    public $token;
    public $descripcion;
    public $email_contacto;
    public $url;
    public $fecha_creacion;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Generar token único
    private function generarToken() {
        return bin2hex(random_bytes(32));
    }

    // Crear nuevo sitio
    public function crear() {
        $query = "INSERT INTO " . $this->table_name . " 
                 SET nombre=:nombre, token=:token, descripcion=:descripcion, 
                     email_contacto=:email_contacto, url=:url";

        $stmt = $this->conn->prepare($query);

        // Sanitizar datos
        $this->nombre = htmlspecialchars(strip_tags($this->nombre));
        $this->descripcion = htmlspecialchars(strip_tags($this->descripcion));
        $this->email_contacto = htmlspecialchars(strip_tags($this->email_contacto));
        $this->url = htmlspecialchars(strip_tags($this->url));
        $this->token = $this->generarToken();

        // Vincular parámetros
        $stmt->bindParam(":nombre", $this->nombre);
        $stmt->bindParam(":token", $this->token);
        $stmt->bindParam(":descripcion", $this->descripcion);
        $stmt->bindParam(":email_contacto", $this->email_contacto);
        $stmt->bindParam(":url", $this->url);

        if($stmt->execute()) {
            return $this->token;
        }
        return false;
    }

    // Listar todos los sitios
    public function listar() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY fecha_creacion DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Obtener sitio por token
    public function obtenerPorToken($token) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE token = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $token);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $this->id = $row['id'];
            $this->nombre = $row['nombre'];
            $this->token = $row['token'];
            $this->descripcion = $row['descripcion'];
            $this->email_contacto = $row['email_contacto'];
            $this->url = $row['url'];
            $this->fecha_creacion = $row['fecha_creacion'];
            return true;
        }
        return false;
    }

    // Validar token
    public function validarToken($token) {
        $query = "SELECT id FROM " . $this->table_name . " WHERE token = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $token);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }
}

// Procesar solicitud
$database = new Database();
$db = $database->getConnection();
$sitio = new Sitio($db);

$method = $_SERVER['REQUEST_METHOD'];

switch($method) {
    case 'GET':
        if(isset($_GET['token'])) {
            // Obtener información de un sitio específico
            if($sitio->obtenerPorToken($_GET['token'])) {
                http_response_code(200);
                echo json_encode(array(
                    "id" => $sitio->id,
                    "nombre" => $sitio->nombre,
                    "token" => $sitio->token,
                    "descripcion" => $sitio->descripcion,
                    "email_contacto" => $sitio->email_contacto,
                    "url" => $sitio->url,
                    "fecha_creacion" => $sitio->fecha_creacion
                ));
            } else {
                http_response_code(404);
                echo json_encode(array("message" => "Sitio no encontrado."));
            }
        } else {
            // Listar todos los sitios
            $stmt = $sitio->listar();
            $num = $stmt->rowCount();

            if($num > 0) {
                $sitios_arr = array();
                $sitios_arr["sitios"] = array();

                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    extract($row);
                    $sitio_item = array(
                        "id" => $id,
                        "nombre" => $nombre,
                        "token" => $token,
                        "descripcion" => $descripcion,
                        "email_contacto" => $email_contacto,
                        "url" => $url,
                        "fecha_creacion" => $fecha_creacion
                    );
                    array_push($sitios_arr["sitios"], $sitio_item);
                }

                http_response_code(200);
                echo json_encode($sitios_arr);
            } else {
                http_response_code(404);
                echo json_encode(array("message" => "No se encontraron sitios."));
            }
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents("php://input"));

        if(!empty($data->nombre) && !empty($data->descripcion) && !empty($data->email_contacto)) {
            $sitio->nombre = $data->nombre;
            $sitio->descripcion = $data->descripcion;
            $sitio->email_contacto = $data->email_contacto;
            $sitio->url = $data->url ?? '';

            $token = $sitio->crear();

            if($token) {
                http_response_code(201);
                echo json_encode(array(
                    "message" => "Sitio creado correctamente.",
                    "token" => $token
                ));
            } else {
                http_response_code(503);
                echo json_encode(array("message" => "Error al crear el sitio."));
            }
        } else {
            http_response_code(400);
            echo json_encode(array("message" => "Datos incompletos."));
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(array("message" => "Método no permitido."));
        break;
}
?>