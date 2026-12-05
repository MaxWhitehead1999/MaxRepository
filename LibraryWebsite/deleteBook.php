<?php
// script handles deletion of book from the database, including checked out and overdue books, 
// only librairan roles can delete books, returns JSON resonse on success or failure.
header("Content-Type: application/json");

require_once __DIR__ . "/requireRole.php";
requireRole("librarian");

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

// Retrieve the book ID
$data = json_decode(file_get_contents("php://input"), true);

$book_id = filter_var(
    $data["book_id"] ?? null,
    FILTER_VALIDATE_INT
);

// Validate book ID
if (!$book_id || $book_id < 1) {

    sendResponse(400, false, "Invalid book ID.");
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    // Start database transaction
    $conn->begin_transaction();

    // Delete associated checkout records
    $stmt = $conn->prepare(
        "DELETE FROM checkouts WHERE book_id = ?"
    );

    $stmt->bind_param("i", $book_id);
    $stmt->execute();
    $stmt->close();


    // Delete the book itself
    $stmt = $conn->prepare(
        "DELETE FROM books WHERE id = ?"
    );

    $stmt->bind_param("i", $book_id);
    $stmt->execute();

    // Check whether the book existed
    if ($stmt->affected_rows === 0) {

        $stmt->close();
        $conn->rollback();

        sendResponse(404, false, "Book not found.");
    }

    $stmt->close();

    // Permanently save both database changes
    $conn->commit();

    sendResponse(
        200,
        true,
        "Book successfully deleted."
    );

} catch (mysqli_sql_exception $e) {

    // Undo changes if deletion fails
    $conn->rollback();

    error_log($e->getMessage());

    sendResponse(
        500,
        false,
        "Unable to delete book."
    );
}