<?php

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

// Retrieve account ID
$data = json_decode(file_get_contents("php://input"), true);

$account_id = filter_var(
    $data["account_id"] ?? null,
    FILTER_VALIDATE_INT
);

if (!$account_id || $account_id < 1) {

    sendResponse(400, false, "Invalid account ID.");
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $conn->begin_transaction();

    // Retrieve and lock the account role
    $stmt = $conn->prepare(
        "SELECT role FROM accounts
         WHERE id = ?
         FOR UPDATE"
    );

    $stmt->bind_param("i", $account_id);
    $stmt->execute();
    $stmt->bind_result($role);

    $found = $stmt->fetch();

    $stmt->close();

    // Check whether account exists
    if (!$found) {

        $conn->rollback();

        sendResponse(404, false, "Account not found.");
    }

    // Prevent administrator deletion
    if (!in_array($role, ["user", "librarian"], true)) {

        $conn->rollback();

        sendResponse(
            403,
            false,
            "Administrator accounts cannot be deleted."
        );
    }

    // Delete associated checkout records
    $stmt = $conn->prepare(
        "DELETE FROM checkouts WHERE user_id = ?"
    );

    $stmt->bind_param("i", $account_id);
    $stmt->execute();
    $stmt->close();

    // Delete the account
    $stmt = $conn->prepare(
        "DELETE FROM accounts
         WHERE id = ?
         AND role IN ('user', 'librarian')"
    );

    $stmt->bind_param("i", $account_id);
    $stmt->execute();

    if ($stmt->affected_rows !== 1) {

        $stmt->close();
        $conn->rollback();

        sendResponse(409, false, "Account could not be deleted.");
    }

    $stmt->close();

    // Save database changes
    $conn->commit();

    sendResponse(
        200,
        true,
        "Account successfully deleted."
    );

} catch (mysqli_sql_exception $e) {

    $conn->rollback();

    error_log($e->getMessage());

    sendResponse(500, false, "Unable to delete account.");
}