<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once "../config/db_config.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Only POST method is allowed"]);
    exit();
}

// Read JSON input
$data = json_decode(file_get_contents("php://input"), true);

$full_name = trim($data["full_name"] ?? "");
$email     = trim($data["email"] ?? "");
$password  = $data["password"] ?? "";
$index_no  = trim($data["index_no"] ?? "");
$role      = "student";

// Basic validation
if (empty($full_name) || empty($email) || empty($password) || empty($index_no)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "All fields (full_name, email, password, index_no) are required"]);
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Invalid email format"]);
    exit();
}

// Check if email or index_no already exists
$check_stmt = $conn->prepare("SELECT id FROM users WHERE email = ? OR index_no = ?");
$check_stmt->bind_param("ss", $email, $index_no);
$check_stmt->execute();
$check_stmt->store_result();

if ($check_stmt->num_rows > 0) {
    http_response_code(409);
    echo json_encode(["status" => "error", "message" => "Email or Index Number already registered"]);
    $check_stmt->close();
    exit();
}
$check_stmt->close();

// Hash password securely
$password_hash = password_hash($password, PASSWORD_DEFAULT);

// Insert new user
$insert_stmt = $conn->prepare("INSERT INTO users (full_name, email, password_hash, role, index_no) VALUES (?, ?, ?, ?, ?)");
$insert_stmt->bind_param("sssss", $full_name, $email, $password_hash, $role, $index_no);

if ($insert_stmt->execute()) {
    http_response_code(201);
    echo json_encode([
        "status" => "success",
        "message" => "Student registered successfully",
        "user_id" => $insert_stmt->insert_id
    ]);
} else {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Registration failed: " . $insert_stmt->error]);
}

$insert_stmt->close();
$conn->close();
?>