<?php

header("Content-Type: application/json");

require_once __DIR__ . "/requireRole.php";
requireRole("admin");

require __DIR__ . "/database.php";

$sql = "SELECT
            id,
            first_name,
            last_name,
            email,
            role
        FROM accounts
        WHERE role IN ('user', 'librarian')
        ORDER BY id ASC";

$result = $conn->query($sql);

$accounts = [];

while ($row = $result->fetch_assoc()) {

    $accounts[] = $row;
}

echo json_encode($accounts);

$conn->close();