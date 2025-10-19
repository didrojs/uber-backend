<?php
require_once '../../config/database.php';
require_once '../../config/cors.php';
require_once '../../utils/JWTHandler.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(array("message" => "Method not allowed"));
    exit();
}

$database = new Database();
$db = $database->getConnection();

$data = json_decode(file_get_contents("php://input"));

if (empty($data->email) || empty($data->password) || empty($data->full_name) || empty($data->phone) || empty($data->user_type)) {
    http_response_code(400);
    echo json_encode(array("message" => "Missing required fields"));
    exit();
}

$query = "SELECT id FROM users WHERE email = :email";
$stmt = $db->prepare($query);
$stmt->bindParam(":email", $data->email);
$stmt->execute();

if ($stmt->rowCount() > 0) {
    http_response_code(400);
    echo json_encode(array("message" => "Email already exists"));
    exit();
}

$query = "INSERT INTO users (email, password_hash, full_name, phone, user_type) 
          VALUES (:email, :password_hash, :full_name, :phone, :user_type)";
$stmt = $db->prepare($query);

$password_hash = password_hash($data->password, PASSWORD_BCRYPT);

$stmt->bindParam(":email", $data->email);
$stmt->bindParam(":password_hash", $password_hash);
$stmt->bindParam(":full_name", $data->full_name);
$stmt->bindParam(":phone", $data->phone);
$stmt->bindParam(":user_type", $data->user_type);

if ($stmt->execute()) {
    $user_id = $db->lastInsertId();
    
    if ($data->user_type === 'driver') {
        $query = "INSERT INTO drivers (user_id) VALUES (:user_id)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();
    }
    
    $token = JWTHandler::generateToken($user_id, $data->email, $data->user_type);
    
    http_response_code(201);
    echo json_encode(array(
        "message" => "User registered successfully",
        "token" => $token,
        "user" => array(
            "id" => $user_id,
            "email" => $data->email,
            "full_name" => $data->full_name,
            "user_type" => $data->user_type
        )
    ));
} else {
    http_response_code(503);
    echo json_encode(array("message" => "Unable to register user"));
}
?>