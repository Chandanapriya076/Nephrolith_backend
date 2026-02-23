<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET");
header("Access-Control-Allow-Headers: Content-Type");

include "config.php"; // DB connection

// Get JSON input
$input = json_decode(file_get_contents("php://input"), true);

$name           = $input["name"]           ?? $_POST["name"]           ?? "";
$email          = $input["email"]          ?? $_POST["email"]          ?? "";
$specialization = $input["specialization"] ?? $_POST["specialization"] ?? "";
$hospital       = $input["hospital"]       ?? $_POST["hospital"]       ?? "";
$phone          = $input["phone"]          ?? $_POST["phone"]          ?? "";
$gender         = $input["gender"]         ?? $_POST["gender"]         ?? "";
$password       = $input["password"]       ?? $_POST["password"]       ?? "";

// Trim whitespace
$name           = trim($name);
$email          = trim(strtolower($email));
$specialization = trim($specialization);
$hospital       = trim($hospital);
$phone          = trim($phone);
$gender         = trim($gender);

// ✅ Validation
if (empty($name)) {
    echo json_encode(["status" => "error", "message" => "Name is required"]);
    exit;
}

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(["status" => "error", "message" => "Valid email is required"]);
    exit;
}

if (empty($specialization)) {
    echo json_encode(["status" => "error", "message" => "Specialization is required"]);
    exit;
}

if (empty($hospital)) {
    echo json_encode(["status" => "error", "message" => "Hospital name is required"]);
    exit;
}

if (empty($phone) || strlen($phone) != 10 || !ctype_digit($phone)) {
    echo json_encode(["status" => "error", "message" => "Valid 10-digit phone number is required"]);
    exit;
}

// Check if phone starts with 6, 7, 8, or 9
if (!in_array($phone[0], ['6', '7', '8', '9'])) {
    echo json_encode(["status" => "error", "message" => "Phone number must start with 6, 7, 8, or 9"]);
    exit;
}

if (empty($gender) || !in_array($gender, ['Male', 'Female', 'Other'])) {
    echo json_encode(["status" => "error", "message" => "Valid gender is required"]);
    exit;
}

if (empty($password) || strlen($password) < 6) {
    echo json_encode(["status" => "error", "message" => "Password must be at least 6 characters"]);
    exit;
}

// ✅ Check if email already exists
$checkEmail = $conn->prepare("SELECT did FROM doctors WHERE email = ?");
$checkEmail->bind_param("s", $email);
$checkEmail->execute();
$checkEmail->store_result();

if ($checkEmail->num_rows > 0) {
    $checkEmail->close();
    echo json_encode(["status" => "error", "message" => "Email already registered"]);
    exit;
}
$checkEmail->close();

// ✅ Check if phone already exists
$checkPhone = $conn->prepare("SELECT did FROM doctors WHERE phone = ?");
$checkPhone->bind_param("s", $phone);
$checkPhone->execute();
$checkPhone->store_result();

if ($checkPhone->num_rows > 0) {
    $checkPhone->close();
    echo json_encode(["status" => "error", "message" => "Phone number already registered"]);
    exit;
}
$checkPhone->close();

// ✅ Generate unique Doctor ID (DID)
$did = "D" . time() . rand(0, 100);

// ✅ Insert into database
$stmt = $conn->prepare("INSERT INTO doctors (did, name, email, specialization, hospital, phone, gender, password) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

if (!$stmt) {
    echo json_encode(["status" => "error", "message" => "Database preparation error"]);
    exit;
}

$stmt->bind_param("ssssssss", $did, $name, $email, $specialization, $hospital, $phone, $gender, $password);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Doctor account created successfully",
        "did" => $did
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to create account: " . $stmt->error
    ]);
}

$stmt->close();
$conn->close();
exit;
?>
