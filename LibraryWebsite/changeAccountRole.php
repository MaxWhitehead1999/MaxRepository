<?php
// this script allows the admin to change the roles from user to librarian and vice versa. Admin roles cannot be changed as of now for securtirty reasons

header("Content-Type: application/json");

require_once __DIR__ . "/requireRole.php";
requireRole("admin");

require __DIR__ . "/database.php";

function sendResponse($status, $success, $message) {

    http_response_code($status);

    echo json_encode([
        "success" => $success,
        "message" => $message
    ]);

    exit;
}

// Only allow POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    sendResponse(405, false, "Invalid request method.");
}

// Require JSON requests
if (strtolower(trim(explode(";", $_SERVER["CONTENT_TYPE"] ?? "")[0]))
    !== "application/json") {

    sendResponse(415, false, "Invalid content type.");
}

// Retrieve submitted information
$data = json_decode(file_get_contents("php://input"), true);

$account_id = filter_var(
    $data["account_id"] ?? null,
    FILTER_VALIDATE_INT
);

$role = $data["role"] ?? "";

// Validate account ID
if (!$account_id || $account_id < 1) {

    sendResponse(400, false, "Invalid account ID.");
}

// Only allow user and librarian roles
if (!in_array($role, ["user", "librarian"], true)) {

    sendResponse(400, false, "Invalid account role.");
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    // Protect administrator accounts
    $stmt = $conn->prepare(
        "SELECT role FROM accounts WHERE id = ?"
    );

    $stmt->bind_param("i", $account_id);
    $stmt->execute();
    $stmt->bind_result($currentRole);

    $found = $stmt->fetch();

    $stmt->close();

    if (!$found) {

        sendResponse(404, false, "Account not found.");
    }

    if ($currentRole === "admin") {

        sendResponse(
            403,
            false,
            "Administrator roles cannot be changed."
        );
    }

    // Update account role
    $stmt = $conn->prepare(
        "UPDATE accounts
         SET role = ?
         WHERE id = ?
         AND role IN ('user', 'librarian')"
    );

    $stmt->bind_param("si", $role, $account_id);

    $stmt->execute();
    $stmt->close();

    sendResponse(
        200,
        true,
        "Account role successfully updated."
    );

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    sendResponse(500, false, "Unable to update account role.");
}