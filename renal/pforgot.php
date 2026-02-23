<?php
header("Content-Type: application/json");
include "config.php";

// Get JSON input
$input = json_decode(file_get_contents("php://input"), true);

// Determine mode: "verify" or "reset"
$mode     = $input["mode"]      ?? "";
$email    = trim($input["email"] ?? "");
$phone    = trim($input["phone"] ?? "");
$password = $input["password"]   ?? "";

// ---- VERIFICATION ----
// Accepts: { "mode": "verify", "email": "...", "phone": "..." }
if ($mode === "verify") {
    if (empty($email) && empty($phone)) {
        echo json_encode(["status" => "error", "message" => "Email or phone required"]);
        exit;
    }
    // Check if patient exists by email or phone
    $query = "";
    $value = "";
    if (!empty($email)) {
        $query = "SELECT pid FROM patients WHERE email = ?";
        $value = $email;
    } else {
        $query = "SELECT pid FROM patients WHERE phone = ?";
        $value = $phone;
    }
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $value);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        echo json_encode(["status" => "success", "message" => "Account exists"]);
    } else {
        echo json_encode(["status" => "error", "message" => "No registered patient found"]);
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
    if (strlen($password) < 6) {
        echo json_encode(["status" => "error", "message" => "Password must be at least 6 characters"]);
        exit;
    }

    // Find patient by email or phone
    $query = "";
    $value = "";
    if (!empty($email)) {
        $query = "SELECT pid FROM patients WHERE email = ?";
        $value = $email;
    } else {
        $query = "SELECT pid FROM patients WHERE phone = ?";
        $value = $phone;
    }
    $check = $conn->prepare($query);
    $check->bind_param("s", $value);
    $check->execute();
    $check->store_result();

    if ($check->num_rows === 0) {
        $check->close();
        echo json_encode(["status" => "error", "message" => "Account not found"]);
        exit;
    }
    $check->close();

    // Update password
    if (!empty($email)) {
        $update = $conn->prepare("UPDATE patients SET password = ? WHERE email = ?");
        $update->bind_param("ss", $password, $email);
    } else {
        $update = $conn->prepare("UPDATE patients SET password = ? WHERE phone = ?");
        $update->bind_param("ss", $password, $phone);
    }

    if ($update->execute()) {
        echo json_encode(["status" => "success", "message" => "Password updated"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Failed to update password"]);
    }
    $update->close();
    $conn->close();
    exit;
}

// ---- INVALID MODE ----
else {
    echo json_encode(["status" => "error", "message" => "Invalid mode"]);
    exit;
}
?>
