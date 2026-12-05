<?php
// grants permission to access certain pages based on user role, if the user is not logged in or does not have the required role,
// it will return an error message and exit the script.

if (session_status() === PHP_SESSION_NONE) {

    session_start();
}

function requireRole($requiredRole) {

    if (!isset($_SESSION["user_id"])) {

        http_response_code(401);
        exit("You must log in first.");
    }

    require __DIR__ . "/database.php";

    $user_id = $_SESSION["user_id"];

    $stmt = $conn->prepare(
        "SELECT role FROM accounts WHERE id = ?"
    );

    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($currentRole);

    $found = $stmt->fetch();

    $stmt->close();

    // Account no longer exists
    if (!$found) {

        $_SESSION = [];
        session_destroy();

        http_response_code(401);
        exit("Account no longer exists.");
    }

    // Refresh session role
    $_SESSION["role"] = $currentRole;

    // Check required role
    if ($currentRole !== $requiredRole) {

        http_response_code(403);
        exit("Access denied.");
    }
}