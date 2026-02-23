<?php
// get_pending_reviews.php - UPDATED to match new CaseItem structure
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

include "config.php";

try {
    if (!$conn || $conn->connect_error) {
        throw new Exception("Database connection failed");
    }

    // 🔹 Fetch data from history table JOINED with patients table
    $query = "SELECT 
                h.id,
                h.doctor,
                h.stone_count,
                h.stone_sizes,
                h.stone_locations,
                h.image,
                h.pid,
                h.diagnosis_notes,
                h.diagnosis_confirmed,
                p.name as patient_name,
                p.age,
                p.gender,
                p.email as patient_email
              FROM history h
              LEFT JOIN patients p ON h.pid = p.pid
              ORDER BY h.id DESC";

    $result = $conn->query($query);

    if (!$result) {
        throw new Exception("Query failed: " . $conn->error);
    }

    $cases = [];

    while ($row = $result->fetch_assoc()) {
        // Parse stone sizes & locations safely
        $sizes = !empty($row['stone_sizes'])
            ? array_filter(array_map('trim', explode(',', $row['stone_sizes'])))
            : [];

        $locations = !empty($row['stone_locations'])
            ? array_filter(array_map('trim', explode(',', $row['stone_locations'])))
            : [];

        $cases[] = [
            // Core Case Fields
            'id' => (string)$row['id'],
            'patientEmail' => (string)$row['patient_email'],
            'patientName' => (string)$row['patient_name'],
            'age' => (int)$row['age'],
            'gender' => (string)$row['gender'],
            'doctor' => (string)$row['doctor'],
            'stoneCount' => (int)$row['stone_count'],
            'stoneSizes' => $sizes,
            'stoneLocations' => $locations,
            'image' => (string)$row['image'],
            'pid' => (string)$row['pid'],
            'diagnosisNotes' => (string)$row['diagnosis_notes'],
            'diagnosisConfirmed' => (int)$row['diagnosis_confirmed']
        ];
    }

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'cases' => $cases,
        'count' => count($cases)
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'cases' => [],
        'error' => $e->getMessage()
    ]);
}

if (isset($conn)) {
    $conn->close();
}
?>