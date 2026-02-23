<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET");
header("Access-Control-Allow-Headers: Content-Type");

include "config.php"; // DB connection

// Get JSON input
$input = json_decode(file_get_contents("php://input"), true);

$email    = $input["email"]    ?? $_POST["email"]    ?? "";
$phone    = $input["phone"]    ?? $_POST["phone"]    ?? "";
$password = $input["password"] ?? $_POST["password"] ?? "";

// Trim whitespace
$email = trim($email);
$phone = trim($phone);

// Validation
if (empty($email) && empty($phone)) {
    echo json_encode(["status" => "error", "message" => "Email or Phone is required"]);
    exit;
}

if (empty($password)) {
    echo json_encode(["status" => "error", "message" => "Password is required"]);
    exit;
}

// Identify login type (email or phone)
$loginID = !empty($email) ? $email : $phone;

// Prepare SQL query to get doctor record
$stmt = $conn->prepare("SELECT did, name, email, specialization, hospital, phone, gender, password, created_at 
                        FROM doctors 
                        WHERE email = ? OR phone = ?");

if (!$stmt) {
    echo json_encode(["status" => "error", "message" => "Database preparation error"]);
    exit;
}

$stmt->bind_param("ss", $loginID, $loginID);
$stmt->execute();
$result = $stmt->get_result();

// Check if doctor exists
if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    echo json_encode(["status" => "error", "message" => "Account not found"]);
    exit;
}

$row = $result->fetch_assoc();

// Verify password (plain text comparison)
// ⚠️ SECURITY NOTE: In production, use password_hash() and password_verify()
if ($password !== $row["password"]) {
    $stmt->close();
    $conn->close();
    echo json_encode(["status" => "error", "message" => "Incorrect password"]);
    exit;
}

// SUCCESS - Return doctor data
$response = [
    "status" => "success",
    "message" => "Login Successful",
    "data" => [
        "did"            => $row["did"],
        "name"           => $row["name"],
        "email"          => $row["email"],
        "specialization" => $row["specialization"],
        "hospital"       => $row["hospital"],
        "phone"          => $row["phone"],
        "gender"         => $row["gender"],
        "created_at"     => $row["created_at"]
    ]
];

echo json_encode($response);

$stmt->close();
$conn->close();
exit;
?>
