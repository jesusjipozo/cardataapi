<?php
// api.php
// =================================================================
// 1. CONFIGURACIÓN Y CONEXIÓN
// =================================================================

// Configurar cabeceras CORS (para permitir acceso desde cualquier aplicación)
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

// Obtener variables de entorno de Railway
$host = getenv('MYSQL_HOST');
$user = getenv('MYSQL_USER');
$pass = getenv('MYSQL_PASSWORD');
$db = getenv('MYSQL_DATABASE');
$port = getenv('MYSQL_PORT') ?: 3306; // Usar 3306 si la variable no está seteada

$pdo = null;
try {
    // Conexión a la base de datos MySQL usando PDO
    $dsn = "mysql:host=$host;dbname=$db;port=$port;charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {
    // Manejo de error de conexión
    http_response_code(500);
    echo json_encode(['error' => 'Error de conexión a la base de datos.']);
    exit();
}

// =================================================================
// 2. ENRUTAMIENTO (Routing)
// =================================================================

// Separar la URI para identificar el recurso (ej. /marcas, /modelos/1)
$request_uri = explode('/', trim($_SERVER['REQUEST_URI'], '/'));
$resource = array_shift($request_uri); // Nombre de la tabla/recurso (ej. 'marcas')
$id = array_shift($request_uri);      // ID del recurso (ej. '1')

// Solo procesamos peticiones GET (lectura/consulta)
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405); // Método no permitido
    echo json_encode(['error' => 'Método no soportado. Solo se permiten consultas GET.']);
    exit();
}

// Lógica de Endpoints para Consulta (GET)
switch ($resource) {
    case 'marcas':
        handleGetResource($pdo, 'marca', $id, 'nombre');
        break;

    case 'modelos':
        handleGetResource($pdo, 'modelo', $id, 'nombre');
        break;

    case 'variantes':
        handleGetResource($pdo, 'variante', $id, 'nombre');
        break;

    case 'motores':
        handleGetResource($pdo, 'motor', $id, 'nombre');
        break;
    
    // Si la ruta no coincide con un recurso válido
    default:
        http_response_code(404);
        echo json_encode(['error' => 'Recurso no encontrado.']);
        break;
}

// =================================================================
// 3. FUNCIONES DE MANEJO DE PETICIONES
// =================================================================

/**
 * Función genérica para obtener todos los recursos o un recurso por ID.
 */
function handleGetResource($pdo, $tableName, $id = null, $orderBy = 'id') {
    try {
        if ($id) {
            // Obtener un solo registro por ID
            $stmt = $pdo->prepare("SELECT * FROM $tableName WHERE id = ?");
            $stmt->execute([$id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($result) {
                echo json_encode($result);
            } else {
                http_response_code(404);
                echo json_encode(['error' => ucfirst($tableName) . ' con ID ' . $id . ' no encontrado.']);
            }
        } else {
            // Obtener todos los registros
            $stmt = $pdo->query("SELECT * FROM $tableName ORDER BY $orderBy");
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($results);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Error al consultar ' . $tableName . '.']);
    }
}
?>