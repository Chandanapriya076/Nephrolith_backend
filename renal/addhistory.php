<?php
header("Content-Type: application/json");
include "config.php";

if ($conn->connect_error) {
    echo json_encode([
        "status" => "error",
        "message" => "Database connection failed"
    ]);
    exit;
}

$doctor             = $_POST['doctor'] ?? null;
$stone_count        = $_POST['stone_count'] ?? null;
$stone_sizes        = $_POST['stone_sizes'] ?? null;
$stone_locations    = $_POST['stone_locations'] ?? null;
$pid                = $_POST['pid'] ?? null;
$diagnosis_notes    = $_POST['diagnosis_notes'] ?? null;
$diagnosis_confirmed= $_POST['diagnosis_confirmed'] ?? null;

// ✅ FIXED: Handle image upload from FILES
$image = null;
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = __DIR__ . '/upload/';
    
    // Create upload directory if it doesn't exist
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $tmpName   = $_FILES['image']['tmp_name'];
    $origName  = $_FILES['image']['name'];
    $ext       = pathinfo($origName, PATHINFO_EXTENSION);
    
    // Generate format: profile_<uniqid>_profile.<ext>
    // Example: profile_68d21c5f9779a_profile.jpg
    $uniqId    = uniqid();
    $fileName  = "profile_" . $uniqId . "_profile." . $ext;
    $destPath  = $uploadDir . $fileName;

    if (!move_uploaded_file($tmpName, $destPath)) {
        echo json_encode([
            "status"  => "error",
            "message" => "Failed to upload image"
        ]);
        exit;
    }

    // Store in DB as: upload/profile_68d21c5f9779a_profile.jpg
    $image = "upload/" . $fileName;
    
    // Log for debugging
    error_log("✅ Image uploaded: " . $image);
} else {
    echo json_encode([
        "status"  => "error",
        "message" => "No image file provided or upload error: " . ($_FILES['image']['error'] ?? 'Unknown')
    ]);
    exit;
}

if (!$pid) {
    echo json_encode([
        "status" => "error",
        "message" => "Patient ID (pid) is required"
    ]);
    exit;
}

$sql = "INSERT INTO history (doctor, stone_count, stone_sizes, stone_locations, image, pid, diagnosis_notes, diagnosis_confirmed)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode([
        "status" => "error",
        "message" => "Prepare failed: " . $conn->error
    ]);
    exit;
}

$stmt->bind_param(
    "ssssssss",
    $doctor,
    $stone_count,
    $stone_sizes,
    $stone_locations,
    $image,
    $pid,
    $diagnosis_notes,
    $diagnosis_confirmed
);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "History data added successfully",
        "image_path" => $image
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Execute failed: " . $stmt->error
    ]);
}

$stmt->close();
$conn->close();
?>