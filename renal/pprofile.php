<?php

//pprofile.php - UPDATED WITH DELETE ACCOUNT FEATURE
header("Content-Type: application/json");
include "config.php";


function respond($arr) {
    echo json_encode($arr);
    exit;
}


if ($_SERVER["REQUEST_METHOD"] === "GET") {
    $pid = trim($_GET["pid"] ?? "");
    if (empty($pid)) {
        respond(["status" => "error", "message" => "PID is required"]);
    }
    $stmt = $conn->prepare("SELECT name, age, gender, phone, email, address FROM patients WHERE pid = ?");
    $stmt->bind_param("s", $pid);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        respond(["status" => "success", "data" => $row]);
    } else {
        respond(["status" => "error", "message" => "Profile not found"]);
    }
    $stmt->close();
    $conn->close();
    exit;
}


// POST: update profile using pid
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $input = json_decode(file_get_contents("php://input"), true);


    $pid     = trim($input["pid"] ?? $_POST["pid"] ?? "");
    $action  = trim($input["action"] ?? $_POST["action"] ?? "");

    if (empty($pid)) {
        respond(["status" => "error", "message" => "PID is required"]);
    }

    // ✅ DELETE ACCOUNT ACTION
    if ($action === "delete_account") {
        // Start transaction for data integrity
        $conn->begin_transaction();

        try {
            // 1. Delete patient medical records (if any)
            $stmt = $conn->prepare("DELETE FROM stone_history WHERE pid = ?");
            $stmt->bind_param("s", $pid);
            $stmt->execute();
            $stmt->close();

            // 2. Delete patient reports/scans (if any)
            $stmt = $conn->prepare("DELETE FROM patients WHERE pid = ?");
            $stmt->bind_param("s", $pid);
            $stmt->execute();
            $stmt->close();

            // 3. Delete patient results
            $stmt = $conn->prepare("DELETE FROM stone_history WHERE pid = ?");
            $stmt->bind_param("s", $pid);
            $stmt->execute();
            $stmt->close();

            // 4. Delete patient profile
            $stmt = $conn->prepare("DELETE FROM patients WHERE pid = ?");
            $stmt->bind_param("s", $pid);
            $stmt->execute();
            $stmt->close();

            // Commit transaction
            $conn->commit();

            respond([
                "status" => "success",
                "message" => "Account and all associated data deleted successfully"
            ]);

        } catch (Exception $e) {
            // Rollback on error
            $conn->rollback();
            respond([
                "status" => "error",
                "message" => "Failed to delete account: " . $e->getMessage()
            ]);
        }
        $conn->close();
        exit;
    }

    // ✅ REGULAR PROFILE UPDATE (existing functionality)
    $name    = trim($input["name"] ?? $_POST["name"] ?? "");
    $age     = trim($input["age"]  ?? $_POST["age"]  ?? "");
    $gender  = trim($input["gender"] ?? $_POST["gender"] ?? "");
    $phone   = trim($input["phone"] ?? $_POST["phone"] ?? "");
    $email   = trim($input["email"] ?? $_POST["email"] ?? "");
    $address = trim($input["address"] ?? $_POST["address"] ?? "");

    // (Optional: Add more field validation here as needed)

    $stmt = $conn->prepare("UPDATE patients SET name=?, age=?, gender=?, phone=?, email=?, address=? WHERE pid=?");
    $stmt->bind_param("sisssss", $name, $age, $gender, $phone, $email, $address, $pid);

    if ($stmt->execute()) {
        respond(["status" => "success", "message" => "Profile updated successfully"]);
    } else {
        respond(["status" => "error", "message" => "Failed to update profile"]);
    }
    $stmt->close();
    $conn->close();
    exit;
}


respond(["status" => "error", "message" => "Unsupported request method"]);
?>