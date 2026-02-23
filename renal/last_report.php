<?php
// last_report.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

include "config.php";

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit(0);
}

// ----------------------------
// Get PID from JSON OR form-data
// ----------------------------
$pid = null;

// JSON input
$rawInput = file_get_contents("php://input");
$input = json_decode($rawInput, true);
if (is_array($input) && isset($input['pid'])) {
    $pid = trim($input['pid']);
}

// Form-data fallback
if (empty($pid) && isset($_POST['pid'])) {
    $pid = trim($_POST['pid']);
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

    // Fetch latest record for the PID (no status column)
    $stmt = $conn->prepare("
        SELECT stone_count, stone_sizes, stone_locations
        FROM history
        WHERE pid = ?
        ORDER BY id DESC
        LIMIT 1
    ");
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("s", $pid);
    $stmt->execute();
    $result = $stmt->get_result();

    $lastReport = null;
    if ($row = $result->fetch_assoc()) {
        $lastReport = [
            "size" => !empty($row['stone_sizes'])
                ? array_map('trim', explode(",", $row['stone_sizes']))
                : [],
            "count" => (int)($row['stone_count'] ?? 0),
            "location" => !empty($row['stone_locations'])
                ? array_map('trim', explode(",", $row['stone_locations']))
                : []
        ];
    }

    $stmt->close();
    $conn->close();

    http_response_code(200);
    echo json_encode([
        "success" => true,
        "last_report" => $lastReport,
        "debug_pid_searched" => $pid
    ]);

} catch (Exception $e) {
    error_log("Last Report API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => $e->getMessage(),
        "pid" => $pid ?? "unknown"
    ]);
}
?>
