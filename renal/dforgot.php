<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET");
header("Access-Control-Allow-Headers: Content-Type");

include "config.php"; // DB connection

// Get JSON input
$input = json_decode(file_get_contents("php://input"), true);

// Determine mode: "verify" or "reset"
$mode     = $input["mode"]      ?? "";
$email    = trim($input["email"] ?? "");
$phone    = trim($input["phone"] ?? "");
$password = $input["password"]   ?? "";

// ---- VERIFICATION ----
// Accepts: { "mode": "verify", "email": "..." } OR { "mode": "verify", "phone": "..." }
if ($mode === "verify") {
    if (empty($email) && empty($phone)) {
        echo json_encode(["status" => "error", "message" => "Email or phone required"]);
        exit;
    }

    // Validate email format if provided
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(["status" => "error", "message" => "Invalid email format"]);
        exit;
    }

    // Validate phone format if provided
    if (!empty($phone) && (strlen($phone) != 10 || !ctype_digit($phone))) {
        echo json_encode(["status" => "error", "message" => "Invalid phone format"]);
        exit;
    }

    // Check if doctor exists by email or phone
    $query = "";
    $value = "";
    
    if (!empty($email)) {
        $email = strtolower($email);
        $query = "SELECT did, name, email FROM doctors WHERE email = ?";
        $value = $email;
    } else {
        $query = "SELECT did, name, email FROM doctors WHERE phone = ?";
        $value = $phone;
    }

    $stmt = $conn->prepare($query);
    if (!$stmt) {
        echo json_encode(["status" => "error", "message" => "Database error"]);
        exit;
    }

    $stmt->bind_param("s", $value);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $doctor = $result->fetch_assoc();
        echo json_encode([
            "status" => "success",
            "message" => "Doctor account found",
            "did" => $doctor["did"],
            "name" => $doctor["name"],
            "email" => $doctor["email"]
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "No registered doctor found"]);
    }
    $stmt->close();
    $conn->close();
    exit;
}

// ---- RESET PASSWORD ----
// Accepts: { "mode": "reset", "email": "...", "phone": "...", "password": "..." }
elseif ($mode === "reset") {
    if (empty($password) || (empty($email) && empty($phone))) {
        echo json_encode(["status" => "error", "message" => "Email/phone and password required"]);
        exit;
    }

    // Validate password
    if (strlen($password) < 6) {
        echo json_encode(["status" => "error", "message" => "Password must be at least 6 characters"]);
        exit;
    }

    // Validate email or phone
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(["status" => "error", "message" => "Invalid email format"]);
        exit;
    }

    if (!empty($phone) && (strlen($phone) != 10 || !ctype_digit($phone))) {
        echo json_encode(["status" => "error", "message" => "Invalid phone format"]);
        exit;
    }

    // Find doctor by email or phone
    $query = "";
    $value = "";

    if (!empty($email)) {
        $email = strtolower($email);
        $query = "SELECT did FROM doctors WHERE email = ?";
        $value = $email;
    } else {
        $query = "SELECT did FROM doctors WHERE phone = ?";
        $value = $phone;
    }

    $check = $conn->prepare($query);
    if (!$check) {
        echo json_encode(["status" => "error", "message" => "Database error"]);
        exit;
    }

    $check->bind_param("s", $value);
    $check->execute();
    $check->store_result();

    if ($check->num_rows === 0) {
        $check->close();
        echo json_encode(["status" => "error", "message" => "Doctor account not found"]);
        exit;
    }
    $check->close();

    // ✅ Update password
    if (!empty($email)) {
        $update = $conn->prepare("UPDATE doctors SET password = ? WHERE email = ?");
        $update->bind_param("ss", $password, $email);
    } else {
        $update = $conn->prepare("UPDATE doctors SET password = ? WHERE phone = ?");
        $update->bind_param("ss", $password, $phone);
    }

    if ($update->execute()) {
        echo json_encode([
            "status" => "success",
            "message" => "Password reset successfully"
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "Failed to update password"
        ]);
    }

    $update->close();
    $conn->close();
    exit;
}

// ---- INVALID MODE ----
else {
    echo json_encode(["status" => "error", "message" => "Invalid mode. Use 'verify' or 'reset'"]);
    exit;
}
?>
