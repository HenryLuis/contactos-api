<?php
// Headers FIRST, before any output
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Manejar preflight requests de CORS
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Incluir archivos - RUTA CORREGIDA para la nueva estructura
include_once '../config/database.php';
include_once '../models/mensaje.php';

try {
    $database = new Database();
    $db = $database->getConnection();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["message" => "Error de conexión a la base de datos"]);
    exit;
}

$mensaje = new Mensaje($db);
$method = $_SERVER['REQUEST_METHOD'];

switch($method) {
    case 'GET':
        handleGet($mensaje);
        break;
    case 'POST':
        handlePost($mensaje, $db);
        break;
    case 'PUT':
        handlePut($mensaje);
        break;
    case 'DELETE':
        handleDelete($mensaje);
        break;
    default:
        http_response_code(405);
        echo json_encode(["message" => "Método no permitido"]);
        break;
}

function handleGet($mensaje) {
    $params = [
        'pagina' => isset($_GET['pagina']) ? intval($_GET['pagina']) : 1,
        'por_pagina' => isset($_GET['por_pagina']) ? intval($_GET['por_pagina']) : 10,
        'busqueda' => $_GET['busqueda'] ?? "",
        'sitio_id' => isset($_GET['sitio_id']) ? intval($_GET['sitio_id']) : null,
        'estado' => $_GET['estado'] ?? "",
        'id' => isset($_GET['id']) ? intval($_GET['id']) : null
    ];

    try {
        if ($params['id']) {
            // Obtener mensaje específico
            $stmt = $mensaje->obtenerPorId($params['id']);
            if ($stmt->rowCount() > 0) {
                $mensaje_data = $stmt->fetch(PDO::FETCH_ASSOC);
                echo json_encode(["mensajes" => [$mensaje_data]]);
            } else {
                http_response_code(404);
                echo json_encode(["message" => "Mensaje no encontrado"]);
            }
        } else {
            // Usar método simple para evitar errores de SQL
            $stmt = $mensaje->leerSimple($params['pagina'], $params['por_pagina']);
            $mensajes = [];
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $mensajes[] = $row;
            }
            
            $total = $mensaje->totalRegistros();
            
            echo json_encode([
                "mensajes" => $mensajes,
                "paginacion" => [
                    "pagina_actual" => $params['pagina'],
                    "registros_por_pagina" => $params['por_pagina'],
                    "total_registros" => $total,
                    "total_paginas" => ceil($total / $params['por_pagina'])
                ]
            ]);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(["message" => "Error al obtener mensajes: " . $e->getMessage()]);
    }
}

function handlePost($mensaje, $db) {
    // Obtener datos del POST
    $input = json_decode(file_get_contents("php://input"), true);
    
    // Si no hay datos JSON, intentar con form-data
    if (!$input) {
        $input = [
            'token' => $_POST['token'] ?? '',
            'nombre' => $_POST['nombre'] ?? '',
            'email' => $_POST['email'] ?? '',
            'telefono' => $_POST['telefono'] ?? '',
            'mensaje' => $_POST['mensaje'] ?? ''
        ];
    }
    
    if (!$input) {
        http_response_code(400);
        echo json_encode(["message" => "Datos inválidos"]);
        return;
    }
    
    $required = ['token', 'nombre', 'email', 'mensaje'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            http_response_code(400);
            echo json_encode(["message" => "Campo requerido faltante: $field"]);
            return;
        }
    }
    
    try {
        // Verificar token y obtener sitio_id
        $stmt = $db->prepare("SELECT id FROM sitios WHERE token = ?");
        $stmt->execute([$input['token']]);
        $sitio = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$sitio) {
            http_response_code(401);
            echo json_encode(["message" => "Token inválido"]);
            return;
        }
        
        $mensaje->sitio_id = $sitio['id'];
        $mensaje->nombre = $input['nombre'];
        $mensaje->email = $input['email'];
        $mensaje->telefono = $input['telefono'] ?? '';
        $mensaje->mensaje = $input['mensaje'];
        
        if ($mensaje->crear()) {
            http_response_code(201);
            echo json_encode(["message" => "Mensaje creado correctamente"]);
        } else {
            http_response_code(500);
            echo json_encode(["message" => "Error al crear mensaje"]);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(["message" => "Error: " . $e->getMessage()]);
    }
}

function handlePut($mensaje) {
    $input = json_decode(file_get_contents("php://input"), true);
    
    if (empty($input['id']) || empty($input['estado'])) {
        http_response_code(400);
        echo json_encode(["message" => "ID y estado requeridos"]);
        return;
    }
    
    try {
        $mensaje->id = $input['id'];
        $mensaje->estado = $input['estado'];
        
        if ($mensaje->actualizarEstado()) {
            echo json_encode(["message" => "Estado actualizado correctamente"]);
        } else {
            http_response_code(500);
            echo json_encode(["message" => "Error al actualizar estado"]);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(["message" => "Error: " . $e->getMessage()]);
    }
}

function handleDelete($mensaje) {
    $input = json_decode(file_get_contents("php://input"), true);
    
    if (empty($input['id'])) {
        http_response_code(400);
        echo json_encode(["message" => "ID requerido"]);
        return;
    }
    
    try {
        $mensaje->id = $input['id'];
        
        if ($mensaje->eliminar()) {
            echo json_encode(["message" => "Mensaje eliminado correctamente"]);
        } else {
            http_response_code(500);
            echo json_encode(["message" => "Error al eliminar mensaje"]);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(["message" => "Error: " . $e->getMessage()]);
    }
}
?>