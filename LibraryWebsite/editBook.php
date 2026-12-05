<?php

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

// Retrieve book ID
$book_id = filter_var(
    $_POST["book_id"] ?? null,
    FILTER_VALIDATE_INT
);

if (!$book_id || $book_id < 1) {

    sendResponse(400, false, "Invalid book ID.");
}

// Retrieve updated book information
$title = trim($_POST["title"] ?? "");
$isbn = trim($_POST["isbn"] ?? "");
$subtitle = trim($_POST["subtitle"] ?? "");
$author = trim($_POST["author"] ?? "");
$edition = trim($_POST["edition"] ?? "");
$publisher = trim($_POST["publisher"] ?? "");
$publication_date = trim($_POST["publication_date"] ?? "");
$format = trim($_POST["format"] ?? "");
$dewey_decimal_number = trim($_POST["dewey_decimal_number"] ?? "");
$genre = trim($_POST["genre"] ?? "");
$audience = trim($_POST["audience"] ?? "");

// Validate page number
$pageInput = $_POST["page_number"] ?? "";

$page_number = $pageInput === ""
    ? null
    : filter_var($pageInput, FILTER_VALIDATE_INT);

// Validate required fields
if ($title === "" || $isbn === "" || $author === "") {

    sendResponse(
        400,
        false,
        "Title, ISBN and author are required."
    );
}

if ($page_number === false ||
    ($page_number !== null && $page_number < 1)) {

    sendResponse(400, false, "Invalid page number.");
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    // Verify that the book exists
    $check = $conn->prepare(
        "SELECT id FROM books WHERE id = ?"
    );

    $check->bind_param("i", $book_id);
    $check->execute();
    $check->store_result();

    if ($check->num_rows === 0) {

        $check->close();

        sendResponse(404, false, "Book not found.");
    }

    $check->close();

    // Update the existing book
    $sql = "UPDATE books SET
        title = ?,
        isbn = ?,
        subtitle = ?,
        author = ?,
        edition = ?,
        publisher = ?,
        publication_date = ?,
        format = ?,
        dewey_decimal_number = ?,
        genre = ?,
        audience = ?,
        page_number = ?
        WHERE id = ?";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "sssssssssssii",
        $title,
        $isbn,
        $subtitle,
        $author,
        $edition,
        $publisher,
        $publication_date,
        $format,
        $dewey_decimal_number,
        $genre,
        $audience,
        $page_number,
        $book_id
    );

    $stmt->execute();

    $stmt->close();

    sendResponse(
        200,
        true,
        "Book successfully updated."
    );

} catch (mysqli_sql_exception $e) {

    if ($e->getCode() === 1062) {

        sendResponse(
            409,
            false,
            "Another book already uses this ISBN."
        );
    }

    error_log($e->getMessage());

    sendResponse(
        500,
        false,
        "Unable to update book."
    );
}