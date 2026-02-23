<?php
//diagnosis.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header("Content-Type: application/json");
require_once 'config.php';

$data = json_decode(file_get_contents("php://input"), true);

// ✅ VALIDATE REQUIRED FIELDS
if (
    !isset($data['pid']) ||
    !isset($data['diagnosis_notes']) ||
    !isset($data['diagnosis_confirmed'])
) {
    echo json_encode([
        "success" => false,
        "message" => "Missing required fields",
        "received" => $data
    ]);
    exit;
}

$pid = trim($data['pid']);
$diagnosis_notes = trim($data['diagnosis_notes']);
$diagnosis_confirmed = (int)$data['diagnosis_confirmed'];

if ($pid === "") {
    echo json_encode([
        "success" => false,
        "message" => "PID cannot be empty"
    ]);
    exit;
}

// ✅ ADDED: Validate that notes are not empty
if ($diagnosis_notes === "") {
    echo json_encode([
        "success" => false,
        "message" => "Diagnosis notes cannot be empty"
    ]);
    exit;
}

// ✅ ADDED: Validate minimum length
if (strlen($diagnosis_notes) < 5) {
    echo json_encode([
        "success" => false,
        "message" => "Diagnosis notes must be at least 5 characters"
    ]);
    exit;
}

// ✅ ADDED: Log for debugging
error_log("Diagnosis submission - PID: $pid, Notes length: " . strlen($diagnosis_notes));

/* ✅ UPDATE USING PID */
$sql = "UPDATE history
        SET diagnosis_notes = ?, diagnosis_confirmed = ?
        WHERE pid = ?";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode([
        "success" => false,
        "message" => "Prepare failed",
        "error" => $conn->error
    ]);
    exit;
}

$stmt->bind_param(
    "sis",
    $diagnosis_notes,
    $diagnosis_confirmed,
    $pid
);

$stmt->execute();

/* ✅ CHECK RESULT */
if ($stmt->affected_rows > 0) {
    echo json_encode([
        "success" => true,
        "message" => "Diagnosis saved successfully",
        "pid" => $pid,
        "diagnosis_confirmed" => $diagnosis_confirmed
    ]);
} else {
    // Check if the record exists
    $check_sql = "SELECT id FROM history WHERE pid = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("s", $pid);
    $check_stmt->execute();
    $check_stmt->store_result();
    
    if ($check_stmt->num_rows == 0) {
        $message = "No patient record found with PID: $pid";
    } else {
        $message = "Diagnosis already submitted or no changes made";
    }
    $check_stmt->close();
    
    echo json_encode([
        "success" => false,
        "message" => $message,
        "pid" => $pid
    ]);
}

$stmt->close();
$conn->close();
?>