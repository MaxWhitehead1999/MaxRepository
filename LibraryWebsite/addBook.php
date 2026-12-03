<?php
// adds Books to book database table, only accessible to librarians
require_once __DIR__ . "/requireRole.php";
requireRole("librarian");

require __DIR__ . "/database.php";

// Only allow POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Invalid request method.");
}

// Retrieve information from the HTML form
$title = trim($_POST["title"] ?? "");
$subtitle = trim($_POST["subtitle"] ?? "");
$author = trim($_POST["author"] ?? "");
$edition = trim($_POST["edition"] ?? "");
$publisher = trim($_POST["publisher"] ?? "");
$publication_date = trim($_POST["publication_date"] ?? "");
$isbn = trim($_POST["isbn"] ?? "");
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
if ($title === "" || $author === "" || $isbn === "") {
    http_response_code(400);
    exit("Title, author and ISBN are required.");
}

if ($page_number === false ||
    ($page_number !== null && $page_number < 1)) {

    http_response_code(400);
    exit("Invalid page number.");
}

// SQL statement
$sql = "INSERT INTO books (
    isbn,
    title,
    subtitle,
    author,
    edition,
    publisher,
    publication_date,
    format,
    dewey_decimal_number,
    genre,
    audience,
    page_number
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

try {

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "sssssssssssi",
        $isbn,
        $title,
        $subtitle,
        $author,
        $edition,
        $publisher,
        $publication_date,
        $format,
        $dewey_decimal_number,
        $genre,
        $audience,
        $page_number
    );

    $stmt->execute();

    $stmt->close();

    header("Location: search.html", true, 303);
    exit;

} catch (mysqli_sql_exception $e) {

    if ($e->getCode() === 1062) {
        http_response_code(409);
        exit("A book with this ISBN already exists.");
    }

    error_log($e->getMessage());

    http_response_code(500);
    exit("Unable to add book.");
}