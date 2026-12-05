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

    if (($_SESSION["role"] ?? "") !== $requiredRole) {
        http_response_code(403);
        exit("Access denied.");
    }
}