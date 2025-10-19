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

if (empty($data->email) || empty($data->password)) {
    http_response_code(400);
    echo json_encode(array("message" => "Email and password required"));
    exit();
}

$query = "SELECT id, email, password_hash, full_name, user_type, status FROM users WHERE email = :email";
$stmt = $db->prepare($query);
$stmt->bindParam(":email", $data->email);
$stmt->execute();

if ($stmt->rowCount() > 0) {
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($row['status'] !== 'active') {
        http_response_code(403);
        echo json_encode(array("message" => "Account is " . $row['status']));
        exit();
    }
    
    if (password_verify($data->password, $row['password_hash'])) {
        $token = JWTHandler::generateToken($row['id'], $row['email'], $row['user_type']);
        
        http_response_code(200);
        echo json_encode(array(
            "message" => "Login successful",
            "token" => $token,
            "user" => array(
                "id" => $row['id'],
                "email" => $row['email'],
                "full_name" => $row['full_name'],
                "user_type" => $row['user_type']
            )
        ));
    } else {
        http_response_code(401);
        echo json_encode(array("message" => "Invalid credentials"));
    }
} else {
    http_response_code(401);
    echo json_encode(array("message" => "Invalid credentials"));
}
?>