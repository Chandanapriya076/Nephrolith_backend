<?php
//plogin.php
// Error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET");
header("Access-Control-Allow-Headers: Content-Type");

// Include database connection
include "config.php";

// Get JSON input
$input = json_decode(file_get_contents("php://input"), true);

// Handle both JSON and form data
$email    = $input["email"]    ?? $_POST["email"]    ?? "";
$phone    = $input["phone"]    ?? $_POST["phone"]    ?? "";
$password = $input["password"] ?? $_POST["password"] ?? "";

// Trim whitespace
$email = trim($email);
$phone = trim($phone);

// Validation
if (empty($email) && empty($phone)) {
    echo json_encode([
        "status" => "error", 
        "message" => "Email or Phone is required"
    ]);
    exit;
}

if (empty($password)) {
    echo json_encode([
        "status" => "error", 
        "message" => "Password is required"
    ]);
    exit;
}

// Identify login type
$loginID = !empty($email) ? $email : $phone;

// Prepare SQL query
$stmt = $conn->prepare("SELECT pid, name, age, gender, phone, email, address, work, password, created_at 
                        FROM patients 
                        WHERE email = ? OR phone = ?");

if (!$stmt) {
    echo json_encode([
        "status" => "error", 
        "message" => "Database preparation error"
    ]);
    exit;
}

$stmt->bind_param("ss", $loginID, $loginID);
$stmt->execute();
$result = $stmt->get_result();

// Check if user exists
if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    echo json_encode([
        "status" => "error", 
        "message" => "Account not found"
    ]);
    exit;
}

$row = $result->fetch_assoc();

// Verify password (plain text comparison)
if ($password !== $row["password"]) {
    $stmt->close();
    $conn->close();
    echo json_encode([
        "status" => "error", 
        "message" => "Incorrect password"
    ]);
    exit;
}

// SUCCESS - Return user data
$response = [
    "status" => "success",
    "message" => "Login Successful",
    "data" => [
        "pid"        => $row["pid"],
        "name"       => $row["name"],
        "age"        => (int)$row["age"],  // Cast to integer
        "gender"     => $row["gender"],
        "phone"      => $row["phone"],
        "email"      => $row["email"],
        "address"    => $row["address"],
        "work"       => $row["work"],
        "created_at" => $row["created_at"]
    ]
];

echo json_encode($response);

$stmt->close();
$conn->close();
exit;
?>
