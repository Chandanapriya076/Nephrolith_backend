<?php
// =====================================================
// gethistory.php
// Fetch patient history by PID (READ ONLY)
// =====================================================

// ---------- ERROR DEBUG (keep during development) ----------
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ---------- HEADERS ----------
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// ---------- PREFLIGHT ----------
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ---------- DB CONNECTION ----------
include "config.php"; // must define $conn (mysqli)

if (!$conn || $conn->connect_error) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Database connection failed"
    ]);
    exit;
}

// =====================================================
// FETCH PID (GET / POST / JSON)
// =====================================================

// 1️⃣ GET
$pid = $_GET['pid'] ?? null;

// 2️⃣ POST (FormData)
if (empty($pid)) {
    $pid = $_POST['pid'] ?? null;
}

// 3️⃣ JSON Body
if (empty($pid)) {
    $input = json_decode(file_get_contents("php://input"), true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $pid = $input['pid'] ?? null;
    }
}

// ---------- CLEAN PID (IMPORTANT FIX) ----------
$pid = trim((string)$pid);

// ---------- VALIDATION ----------
if (empty($pid)) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Patient ID (pid) is required"
    ]);
    exit;
}

// =====================================================
// FETCH HISTORY (NO INSERT)
// =====================================================
$sql = "SELECT *
        FROM history
        WHERE TRIM(pid) = ?
        ORDER BY id DESC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => $conn->error
    ]);
    exit;
}

$stmt->bind_param("s", $pid);
$stmt->execute();

$result = $stmt->get_result();
$history = [];

while ($row = $result->fetch_assoc()) {
    $history[] = $row;
}

// ---------- RESPONSE ----------
echo json_encode([
    "status"  => "success",
    "pid"     => $pid,
    "count"   => count($history),
    "history" => $history
]);

// ---------- CLOSE ----------
$stmt->close();
$conn->close();
?>
