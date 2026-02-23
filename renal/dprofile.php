<?php

header('Content-Type: application/json; charset=utf-8');



// Prevent any output before JSON

ob_start();



function respond($data) {

    ob_end_clean();

    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

    exit;

}



try {

    // Database connection - adjust path to your config

    require_once 'config.php';

    

    // Ensure connection exists

    if (!isset($conn) || !$conn) {

        respond(["success" => false, "message" => "Database connection failed"]);

    }

    

    // GET: Fetch doctor profile by DID

    if ($_SERVER["REQUEST_METHOD"] === "GET") {

        $did = isset($_GET["did"]) ? trim($_GET["did"]) : "";

        

        if (empty($did)) {

            respond(["success" => false, "message" => "Doctor ID (did) required"]);

        }



        $query = "SELECT did, name, email, gender, specialization, hospital, phone FROM doctors WHERE did = ?";



        $stmt = $conn->prepare($query);

        if (!$stmt) {

            respond(["success" => false, "message" => "Query preparation failed: " . $conn->error]);

        }



        $stmt->bind_param("s", $did);

        if (!$stmt->execute()) {

            respond(["success" => false, "message" => "Query execution failed: " . $stmt->error]);

        }



        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {

            respond(["success" => true, "data" => $row]);

        } else {

            respond(["success" => false, "message" => "Profile not found"]);

        }

    }



    // POST: Update profile by DID

    if ($_SERVER["REQUEST_METHOD"] === "POST") {

        $input = json_decode(file_get_contents("php://input"), true);

        

        if (!$input || !is_array($input)) {

            $input = $_POST;

        }



        $did = isset($input["did"]) ? trim($input["did"]) : "";

        $name = isset($input["name"]) ? trim($input["name"]) : "";

        $email = isset($input["email"]) ? trim($input["email"]) : "";

        $gender = isset($input["gender"]) ? trim($input["gender"]) : "";

        $specialization = isset($input["specialization"]) ? trim($input["specialization"]) : "";

        $hospital = isset($input["hospital"]) ? trim($input["hospital"]) : "";

        $phone = isset($input["phone"]) ? trim($input["phone"]) : "";

        

        // Validation

        if (empty($did)) {

            respond(["success" => false, "message" => "Doctor ID (did) is required"]);

        }

        if (empty($name)) {

            respond(["success" => false, "message" => "Name is required"]);

        }

        if (empty($email)) {

            respond(["success" => false, "message" => "Email is required"]);

        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            respond(["success" => false, "message" => "Invalid email format"]);

        }

        if (empty($phone)) {

            respond(["success" => false, "message" => "Phone is required"]);

        }

        if (empty($specialization)) {

            respond(["success" => false, "message" => "Specialization is required"]);

        }

        if (empty($hospital)) {

            respond(["success" => false, "message" => "Hospital is required"]);

        }

        if (empty($gender)) {

            respond(["success" => false, "message" => "Gender is required"]);

        }



        // Verify doctor exists

        $checkQuery = "SELECT did FROM doctors WHERE did = ?";

        $checkStmt = $conn->prepare($checkQuery);

        if (!$checkStmt) {

            respond(["success" => false, "message" => "Check query preparation failed"]);

        }



        $checkStmt->bind_param("s", $did);

        if (!$checkStmt->execute()) {

            respond(["success" => false, "message" => "Check query execution failed"]);

        }



        $checkResult = $checkStmt->get_result();

        if ($checkResult->num_rows === 0) {

            $checkStmt->close();

            respond(["success" => false, "message" => "Doctor profile not found"]);

        }



        $checkStmt->close();



        // Update profile

        $updateQuery = "UPDATE doctors SET name=?, email=?, gender=?, specialization=?, hospital=?, phone=? WHERE did=?";

        $stmt = $conn->prepare($updateQuery);

        if (!$stmt) {

            respond(["success" => false, "message" => "Update query preparation failed: " . $conn->error]);

        }



        if (!$stmt->bind_param("sssssss", $name, $email, $gender, $specialization, $hospital, $phone, $did)) {

            respond(["success" => false, "message" => "Parameter binding failed: " . $stmt->error]);

        }



        if (!$stmt->execute()) {

            respond(["success" => false, "message" => "Update execution failed: " . $stmt->error]);

        }



        if ($stmt->affected_rows > 0) {

            respond(["success" => true, "message" => "Profile updated successfully"]);

        } else {

            respond(["success" => false, "message" => "No changes made. Please check your data."]);

        }

    }



    // DELETE: Delete doctor account

    if ($_SERVER["REQUEST_METHOD"] === "DELETE") {

        $input = json_decode(file_get_contents("php://input"), true);

        

        if (!$input || !is_array($input)) {

            respond(["success" => false, "message" => "Invalid request format"]);

        }



        $did = isset($input["did"]) ? trim($input["did"]) : "";

        

        if (empty($did)) {

            respond(["success" => false, "message" => "Doctor ID (did) is required"]);

        }



        // Verify doctor exists

        $checkQuery = "SELECT did FROM doctors WHERE did = ?";

        $checkStmt = $conn->prepare($checkQuery);

        if (!$checkStmt) {

            respond(["success" => false, "message" => "Check query preparation failed"]);

        }



        $checkStmt->bind_param("s", $did);

        if (!$checkStmt->execute()) {

            respond(["success" => false, "message" => "Check query execution failed"]);

        }



        $checkResult = $checkStmt->get_result();

        if ($checkResult->num_rows === 0) {

            $checkStmt->close();

            respond(["success" => false, "message" => "Doctor not found. Nothing to delete."]);

        }



        $checkStmt->close();



        // Start transaction

        $conn->begin_transaction();



        try {

            $deleteQuery = "DELETE FROM doctors WHERE did = ?";

            $deleteStmt = $conn->prepare($deleteQuery);

            

            if (!$deleteStmt) {

                throw new Exception("Delete query preparation failed: " . $conn->error);

            }



            $deleteStmt->bind_param("s", $did);

            

            if (!$deleteStmt->execute()) {

                throw new Exception("Delete execution failed: " . $deleteStmt->error);

            }



            $deletedRows = $deleteStmt->affected_rows;

            $deleteStmt->close();



            $conn->commit();

            

            respond([

                "success" => true,

                "message" => "Doctor account deleted successfully",

                "debug" => [

                    "did" => $did,

                    "rows_deleted" => $deletedRows,

                    "timestamp" => date("Y-m-d H:i:s")

                ]

            ]);



        } catch (Exception $e) {

            $conn->rollback();

            respond(["success" => false, "message" => $e->getMessage()]);

        }

    }



    // If no valid method

    respond(["success" => false, "message" => "Unsupported request method: " . $_SERVER["REQUEST_METHOD"]]);



} catch (Exception $e) {

    ob_end_clean();

    http_response_code(500);

    echo json_encode([

        "success" => false,

        "message" => "Server error: " . $e->getMessage()

    ]);

    exit;

}

?>