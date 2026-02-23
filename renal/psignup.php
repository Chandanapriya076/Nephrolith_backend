<?php
header("Content-Type: application/json");
include "config.php";  // DB connection

function getInput($key, $json) {
    return $json[$key] ?? ($_POST[$key] ?? "");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $input = file_get_contents("php://input");
    $json = json_decode($input, true) ?? [];

    // Collect fields
    $name     = getInput("name", $json);
    $age      = getInput("age", $json);
    $gender   = getInput("gender", $json);
    $phone    = getInput("phone", $json);
    $email    = getInput("email", $json);
    $address  = getInput("address", $json);
    $work     = getInput("work", $json);
    $password = getInput("password", $json);

    /* REQUIRED VALIDATION:
       - Either Email OR Phone must exist
       - Password required
    */
    if (empty($password)) {
        echo json_encode(["status" => "error", "message" => "password is required"]);
        exit;
    }

    if (empty($email) && empty($phone)) {
        echo json_encode(["status" => "error", "message" => "email or phone number is required"]);
        exit;
    }

    // Duplicate email check
    if (!empty($email)) {
        $checkEmail = $conn->prepare("SELECT * FROM patients WHERE email = ?");
        $checkEmail->bind_param("s", $email);
        $checkEmail->execute();
        if ($checkEmail->get_result()->num_rows > 0) {
            echo json_encode(["status" => "error", "message" => "email already exists"]);
            exit;
        }
    }

    // Duplicate phone check
    if (!empty($phone)) {
        $checkPhone = $conn->prepare("SELECT * FROM patients WHERE phone = ?");
        $checkPhone->bind_param("s", $phone);
        $checkPhone->execute();
        if ($checkPhone->get_result()->num_rows > 0) {
            echo json_encode(["status" => "error", "message" => "phone already exists"]);
            exit;
        }
    }

    // Generate PID
    $pidQuery = mysqli_query($conn, "SELECT pid FROM patients ORDER BY internal_id DESC LIMIT 1");
    if (mysqli_num_rows($pidQuery) > 0) {
        $row = mysqli_fetch_assoc($pidQuery);
        $number = intval(substr($row["pid"], 3)) + 1;
        $pid = "PID" . str_pad($number, 3, "0", STR_PAD_LEFT);
    } else {
        $pid = "PID001";
    }

    // Insert record
    $stmt = $conn->prepare("INSERT INTO patients (pid, name, age, gender, phone, email, address, work, password)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssissssss", $pid, $name, $age, $gender, $phone, $email, $address, $work, $password);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Signup successful", "pid" => $pid]);
    } else {
        echo json_encode(["status" => "error", "message" => "Failed to register"]);
    }
    exit;
}

/* ---------------- GET REQUEST ---------------- */
if ($_SERVER["REQUEST_METHOD"] == "GET") {

    if (!isset($_GET["pid"])) {
        echo json_encode(["status" => "error", "message" => "pid is required"]);
        exit;
    }

    $pid = $_GET["pid"];
    $stmt = $conn->prepare("SELECT pid, name, age, gender, phone, email, address, work, created_at FROM patients WHERE pid = ?");
    $stmt->bind_param("s", $pid);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();

    if ($data) {
        echo json_encode(["status" => "success", "data" => $data]);
    } else {
        echo json_encode(["status" => "error", "message" => "patient not found"]);
    }
    exit;
}

echo json_encode(["status" => "error", "message" => "Invalid request method"]);
?>
