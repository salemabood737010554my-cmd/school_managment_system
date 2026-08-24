<?php
require_once __DIR__ . '/../includes/api_bootstrap.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAjaxRequest() || !validateCSRFToken($_POST['csrf_token'] ?? '')) {
    sendErrorResponse('CSRF token validation failed', 403);
}
if (!isLoggedIn()) sendErrorResponse('Unauthorized', 401);

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'add':
        // Align posted fields with DB schema
        $book_title = sanitizeInput($_POST['book_title'] ?? '');
        $author = sanitizeInput($_POST['author'] ?? '');
        $book_isbn = sanitizeInput($_POST['book_isbn'] ?? '');
        $publisher = sanitizeInput($_POST['publisher'] ?? '');
        $publication_year = intval($_POST['publication_year'] ?? 0);
        $category = sanitizeInput($_POST['category'] ?? '');
        $total_copies = intval($_POST['total_copies'] ?? 1);
        $available_copies = intval($_POST['available_copies'] ?? 1);
        $reorder_level = intval($_POST['reorder_level'] ?? 5);
        $replacement_cost = floatval($_POST['replacement_cost'] ?? 0);

        if (empty($book_title)) {
            sendErrorResponse('Book title is required', 400);
        }

        if ($total_copies < 0 || $available_copies < 0 || $replacement_cost < 0) {
            sendErrorResponse('Total copies, available copies, and replacement cost must be non-negative', 400);
        }

        if ($available_copies > $total_copies) {
            sendErrorResponse('Available copies cannot exceed total copies', 400);
        }

        $query = "INSERT INTO library_books (book_title, author, book_isbn, publisher, publication_year, category, total_copies, available_copies, reorder_level, replacement_cost) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = executeQuery($query, [$book_title, $author, $book_isbn, $publisher, $publication_year, $category, $total_copies, $available_copies, $reorder_level, $replacement_cost]);
        
        if ($stmt) {
            logAuditAction('INSERT', 'library_books', getLastInsertId(), null, ['book_title' => $book_title]);
            sendSuccessResponse(['id' => getLastInsertId()], 'Book added successfully');
        } else {
            error_log('Failed to insert book: ' . json_encode([$book_title, $total_copies, $available_copies, $replacement_cost]));
            sendErrorResponse('Failed to add book', 500);
        }
        break;
    
    case 'delete':
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) sendErrorResponse('Invalid ID', 400);

        global $pdo;
        try {
            $pdo->beginTransaction();

            $query = "DELETE FROM library_books WHERE id = ?";
            $stmt = executeQuery($query, [$id]);
            if (!$stmt || getAffectedRows($stmt) === 0) {
                $pdo->rollBack();
                sendErrorResponse('Failed to delete book', 500);
            }

            logAuditAction('DELETE', 'library_books', $id);
            $pdo->commit();
            sendSuccessResponse([], 'Book deleted successfully');
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Database Error while deleting book: ' . $e->getMessage());
            sendErrorResponse('Failed to delete book', 500);
        }
        break;
    case 'get':
        $id = intval($_GET['id'] ?? 0);
        if ($id <= 0) sendErrorResponse('Invalid ID', 400);

        $book = fetchOne('SELECT * FROM library_books WHERE id = ?', [$id]);
        if ($book) sendSuccessResponse($book);
        sendErrorResponse('Book not found', 404);
        break;

    case 'update':
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) sendErrorResponse('Invalid ID', 400);

        // Check if book exists
        $existingBook = fetchOne('SELECT * FROM library_books WHERE id = ?', [$id]);
        if (!$existingBook) {
            sendErrorResponse('Book not found', 404);
        }

        $book_title = sanitizeInput($_POST['book_title'] ?? '');
        $author = sanitizeInput($_POST['author'] ?? '');
        $book_isbn = sanitizeInput($_POST['book_isbn'] ?? '');
        $publisher = sanitizeInput($_POST['publisher'] ?? '');
        $publication_year = intval($_POST['publication_year'] ?? 0);
        $category = sanitizeInput($_POST['category'] ?? '');
        $total_copies = intval($_POST['total_copies'] ?? 1);
        $available_copies = intval($_POST['available_copies'] ?? 1);
        $reorder_level = intval($_POST['reorder_level'] ?? 5);
        $replacement_cost = floatval($_POST['replacement_cost'] ?? 0);

        if (empty($book_title)) sendErrorResponse('Book title is required', 400);

        if ($total_copies < 0 || $available_copies < 0 || $replacement_cost < 0) {
            sendErrorResponse('Total copies, available copies, and replacement cost must be non-negative', 400);
        }

        if ($available_copies > $total_copies) {
            sendErrorResponse('Available copies cannot exceed total copies', 400);
        }

        $query = "UPDATE library_books SET book_title = ?, author = ?, book_isbn = ?, publisher = ?, publication_year = ?, category = ?, total_copies = ?, available_copies = ?, reorder_level = ?, replacement_cost = ? WHERE id = ?";
        $stmt = executeQuery($query, [$book_title, $author, $book_isbn, $publisher, $publication_year, $category, $total_copies, $available_copies, $reorder_level, $replacement_cost, $id]);

        if ($stmt) {
            logAuditAction('UPDATE', 'library_books', $id, null, ['book_title' => $book_title]);
            sendSuccessResponse([], 'Book updated successfully');
        } else {
            error_log('Failed to update book: ' . json_encode([$id, $book_title]));
            sendErrorResponse('Failed to update book', 500);
        }
        break;

    case 'list':
        $books = fetchAll('SELECT * FROM library_books ORDER BY book_title ASC');
        sendSuccessResponse($books);
        break;
    
    default:
        sendErrorResponse('Invalid action', 400);
}
