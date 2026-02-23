<?php
// report.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

include "config.php";

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit(0);
}

// Get PID from JSON body
$rawInput = file_get_contents("php://input");
$input = json_decode($rawInput, true);

$pid = null;
if (is_array($input) && isset($input['pid'])) {
    $pid = trim($input['pid']);
}

if (empty($pid)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "error" => "PID parameter is required",
        "received_pid" => $pid,
        "raw_input" => $rawInput
    ]);
    exit;
}

try {
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // doctor_email removed from SELECT because column was dropped
    $stmt = $conn->prepare("
        SELECT id, pid, email, filename, status, stone_count,
               stone_sizes, stone_locations, annotated_image,
               diagnosis_notes, diagnosis_confirmed, created_at
        FROM stone_history
        WHERE pid = ?
        ORDER BY created_at DESC
    ");
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("s", $pid);
    $stmt->execute();
    $result = $stmt->get_result();

    $records = [];
    while ($row = $result->fetch_assoc()) {
        $records[] = [
            "id" => (int)($row['id'] ?? 0),
            "pid" => $row['pid'] ?? "",
            "email" => $row['email'] ?? "",
            "filename" => $row['filename'] ?? "",
            "status" => $row['status'] ?? "",
            "stone_count" => (int)($row['stone_count'] ?? 0),
            "stone_sizes" => !empty($row['stone_sizes'])
                ? array_map('trim', explode(",", $row['stone_sizes']))
                : [],
            "stone_locations" => !empty($row['stone_locations'])
                ? array_map('trim', explode(",", $row['stone_locations']))
                : [],
            "annotated_image" => $row['annotated_image'] ?? "",
            // doctor_email removed; always send null so Swift model can keep the field optional
            "doctor_email" => null,
            "diagnosis_notes" => $row['diagnosis_notes'] ?? null,
            "diagnosis_confirmed" => isset($row['diagnosis_confirmed'])
                ? (int)$row['diagnosis_confirmed']
                : 0,
            "created_at" => $row['created_at'] ?? date('Y-m-d H:i:s')
        ];
    }

    $stmt->close();
    $conn->close();

    http_response_code(200);
    echo json_encode([
        "success" => true,
        "history" => $records,
        "count" => count($records),
        "debug_pid_searched" => $pid
    ]);

} catch (Exception $e) {
    error_log("Report API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => $e->getMessage(),
        "pid" => $pid ?? "unknown"
    ]);
}
?>
