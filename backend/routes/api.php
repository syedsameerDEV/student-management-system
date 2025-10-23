<?php


//add near top of your PHP API entry point
header("Access-Control-Allow-Origin: http://localhost:5173"); // or "*" during dev
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// --- DEV: show errors and return JSON on fatal errors/exceptions ---
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// re-enable global exception handler so uncaught exceptions are returned as JSON
set_exception_handler(function($e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'status' => false,
        'message' => 'Internal Server Error',
        'error' => $e->getMessage()
    ]);
    exit;
});

set_error_handler(function($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

// Use top-level require_once so included files (especially config/db.php) define variables/classes in global scope
require_once "../config/db.php";
require_once "../controllers/authController.php"; // changed to match actual filename
require_once "../controllers/StudentController.php";
require_once "../utils/helper.php"; // JWT functions

// Add this function before the try block
function getAuthorizationHeaderValue() {
    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        foreach ($headers as $name => $value) {
            if (strtolower($name) === 'authorization') {
                return $value;
            }
        }
    }
    
    if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        return $_SERVER['HTTP_AUTHORIZATION'];
    }
    
    if (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        return $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    }
    
    return null;
}

// Wrap main routing logic to catch unexpected exceptions
try {
    header('Content-Type: application/json');

    // Improved request data handling
    $data = [];
    
    // Get JSON body if Content-Type is application/json
    if (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
        $jsonData = json_decode(file_get_contents("php://input"), true);
        if ($jsonData) {
            $data = $jsonData;
        }
    } else {
        // Get POST data if not JSON
        $data = $_POST;
    }
    
    // Merge query parameters
    $data = array_merge($_GET, $data);

    $action = strtolower($data['action'] ?? '');
    $resource = $data['resource'] ?? '';

    // --------------------
    // AUTH ROUTES (public)
    // --------------------
    if ($resource === 'auth' || in_array($action, ['signup', 'login'])) {
        $auth = new AuthController($pdo);
        
        if ($action === 'signup') {
            // Validate required fields
            if (empty($data['username']) || empty($data['email']) || empty($data['password'])) {
                echo json_encode([
                    "status" => false,
                    "message" => "Required fields: username, email, password",
                    "received" => array_keys($data) // Debug: show what fields were received
                ]);
                exit;
            }
            echo json_encode($auth->signup($data));
            exit;
        } 
        if ($action === 'login') {
            echo json_encode($auth->login($data));
            exit;
        }
        echo json_encode(["status" => false, "message" => "Invalid auth action"]);
        exit;
    }

    // --------------------
    // PROTECTED ROUTES
    // --------------------
    // Only check Authorization for non-auth routes
    $authHeader = getAuthorizationHeaderValue();
    if (empty($authHeader)) {
        http_response_code(401);
        echo json_encode(["status" => false, "message" => "Authorization header missing"]);
        exit;
    }

    $token   = preg_replace('/^[Bb]earer\s+/', '', $authHeader);
    $decoded = verifyJWT($token);

    if (! $decoded) {
        http_response_code(401);
        echo json_encode(["status" => false, "message" => "Invalid or expired token"]);
        exit;
    }

    // Token valid → proceed with student CRUD
    $studentCtrl = new StudentController($pdo);

    switch ($action) {
        case 'get':
            echo json_encode($studentCtrl->getAll());
            break;

        case 'add':
            // Validate required fields
            if (empty($data['name']) || empty($data['email']) || empty($data['roll_no']) || empty($data['course'])) {
                echo json_encode([
                    "status" => false,
                    "message" => "Required fields: name, email, roll_no, course"
                ]);
                exit;
            }
            
            $studentData = [
                'name' => $data['name'],
                'email' => $data['email'],
                'roll_no' => $data['roll_no'],
                'course' => $data['course'],
                'year' => $data['year'] ?? date('Y'),
                'created_by' => $decoded->user_id,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            echo json_encode($studentCtrl->add($studentData, $decoded->user_id));
            break;

        case 'update':
            echo json_encode($studentCtrl->update($data));
            break;

        case 'delete':
            $id = $_GET['id'] ?? null;
            echo json_encode($studentCtrl->delete($id));
            break;

        default:
            echo json_encode(["status" => false, "message" => "Invalid action"]);
            break;
    }
} catch (Throwable $e) {
    // Any runtime exception will be caught here and returned as JSON
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'status' => false,
        'message' => 'Internal Server Error',
        'error' => $e->getMessage()
    ]);
    exit;
}

