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
        $student_id = intval($_POST['student_id'] ?? 0);
        $book_id = intval($_POST['book_id'] ?? 0);
        $due_date = sanitizeInput($_POST['due_date'] ?? '');
        $notes = sanitizeInput($_POST['notes'] ?? '');

        if ($student_id <= 0 || $book_id <= 0 || empty($due_date)) {
            error_log('Missing required fields: student_id=' . $student_id . ', book_id=' . $book_id . ', due_date=' . $due_date);
            sendErrorResponse('Missing required fields', 400);
        }

        // Check book availability
        $book = fetchOne("SELECT available_copies FROM library_books WHERE id = ?", [$book_id]);
        if (!$book) {
            error_log('Book not found: book_id=' . $book_id);
            sendErrorResponse('Book not found', 404);
        }
        if ($book['available_copies'] <= 0) {
            error_log('Book not available: book_id=' . $book_id . ', available=' . $book['available_copies']);
            sendErrorResponse('Book not available', 400);
        }

        // Check student exists
        $student = fetchOne("SELECT id FROM students WHERE id = ?", [$student_id]);
        if (!$student) {
            error_log('Student not found: student_id=' . $student_id);
            sendErrorResponse('Student not found', 404);
        }

        // Get current teacher ID from session
        $teacher_id = null;
        if (!empty($_SESSION['user_id'])) {
            $teacher = fetchOne('SELECT id FROM teachers WHERE user_id = ?', [$_SESSION['user_id']]);
            $teacher_id = $teacher['id'] ?? null;
        }
        
        // teacher_id can be null if no teacher is logged in
        // This is now allowed in the database schema

        // Insert loan record
        $query = "INSERT INTO book_loans (student_id, teacher_id, book_id, loan_date, due_date, status, notes) VALUES (?, ?, ?, NOW(), ?, ?, ?)";
        $stmt = executeQuery($query, [$student_id, $teacher_id, $book_id, $due_date, 'معار', $notes]);
        
        if (!$stmt) {
            global $pdo;
            $error = $pdo->errorInfo();
            error_log('Database error during loan insert: ' . json_encode([
                'student_id' => $student_id, 
                'teacher_id' => $teacher_id, 
                'book_id' => $book_id, 
                'due_date' => $due_date,
                'error' => $error[2] ?? 'Unknown error'
            ]));
        }

        if ($stmt) {
            $loan_id = getLastInsertId();
            // Decrease available copies
            $updateQuery = "UPDATE library_books SET available_copies = available_copies - 1 WHERE id = ?";
            $updateStmt = executeQuery($updateQuery, [$book_id]);
            
            if ($updateStmt) {
                logAuditAction('INSERT', 'book_loans', $loan_id, null, ['student_id' => $student_id, 'book_id' => $book_id]);
                sendSuccessResponse(['id' => $loan_id], 'Book loaned successfully');
            } else {
                // Rollback the loan if update fails
                error_log('Failed to update book availability: book_id=' . $book_id);
                executeQuery('DELETE FROM book_loans WHERE id = ?', [$loan_id]);
                sendErrorResponse('Failed to update book availability', 500);
            }
        } else {
            error_log('Failed to insert loan: student_id=' . $student_id . ', book_id=' . $book_id . ', due_date=' . $due_date);
            sendErrorResponse('Failed to create loan', 500);
        }
        break;
    case 'return':
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) sendErrorResponse('Invalid ID', 400);

        // Fetch the loan record
        $loan = fetchOne('SELECT * FROM book_loans WHERE id = ?', [$id]);
        if (!$loan) {
            sendErrorResponse('Loan record not found', 404);
        }

        // Update loan record and restore book copies
        global $pdo;
        try {
            $pdo->beginTransaction();

            $updateStmt = executeQuery('UPDATE book_loans SET return_date = NOW(), status = "تم_الإرجاع" WHERE id = ?', [$id]);
            if (!$updateStmt) {
                $pdo->rollBack();
                sendErrorResponse('Failed to update loan record', 500);
            }

            // Increase available copies back
            $bookStmt = executeQuery('UPDATE library_books SET available_copies = available_copies + 1 WHERE id = ?', [$loan['book_id']]);
            if (!$bookStmt) {
                $pdo->rollBack();
                sendErrorResponse('Failed to restore book copies', 500);
            }

            logAuditAction('UPDATE', 'book_loans', $id, $loan, ['status' => 'تم_الإرجاع']);
            $pdo->commit();
            sendSuccessResponse([], 'Book returned successfully');
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Error returning book: ' . $e->getMessage());
            sendErrorResponse('Failed to return book', 500);
        }
        break;

    case 'delete':
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) sendErrorResponse('Invalid ID', 400);

        // Fetch the loan record
        $loan = fetchOne('SELECT * FROM book_loans WHERE id = ?', [$id]);
        if (!$loan) {
            sendErrorResponse('Loan record not found', 404);
        }

        // Delete loan and restore book copies
        global $pdo;
        try {
            $pdo->beginTransaction();

            $delStmt = executeQuery('DELETE FROM book_loans WHERE id = ?', [$id]);
            if (!$delStmt || getAffectedRows($delStmt) === 0) {
                $pdo->rollBack();
                sendErrorResponse('Failed to delete loan record', 500);
            }

            // Increase available copies back
            $bookStmt = executeQuery('UPDATE library_books SET available_copies = available_copies + 1 WHERE id = ?', [$loan['book_id']]);
            if (!$bookStmt) {
                $pdo->rollBack();
                sendErrorResponse('Failed to restore book copies', 500);
            }

            logAuditAction('DELETE', 'book_loans', $id, $loan, null);
            $pdo->commit();
            sendSuccessResponse([], 'Loan record deleted and book copies restored');
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Error deleting loan: ' . $e->getMessage());
            sendErrorResponse('Failed to delete loan', 500);
        }
        break;
    case 'get':
        $id = intval($_GET['id'] ?? 0);
        if ($id <= 0) sendErrorResponse('Invalid ID', 400);

        $row = fetchOne('SELECT bl.*, lb.book_title, lb.book_isbn, s.full_name as student_name, u.full_name as teacher_name FROM book_loans bl LEFT JOIN library_books lb ON bl.book_id = lb.id LEFT JOIN students s ON bl.student_id = s.id LEFT JOIN teachers t ON bl.teacher_id = t.id LEFT JOIN users u ON t.user_id = u.id WHERE bl.id = ?', [$id]);
        if ($row) sendSuccessResponse($row);
        sendErrorResponse('Loan record not found', 404);
        break;

    case 'update':
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) sendErrorResponse('Invalid ID', 400);

        $due_date = sanitizeInput($_POST['due_date'] ?? '');
        $notes = sanitizeInput($_POST['notes'] ?? '');

        if (empty($due_date)) {
            sendErrorResponse('Due date is required', 400);
        }

        $stmt = executeQuery('UPDATE book_loans SET due_date = ?, notes = ? WHERE id = ?', [$due_date, $notes, $id]);
        if ($stmt && getAffectedRows($stmt) > 0) {
            logAuditAction('UPDATE', 'book_loans', $id, null, ['due_date' => $due_date, 'notes' => $notes]);
            sendSuccessResponse([], 'Loan record updated');
        }
        sendErrorResponse('Failed to update loan record', 500);
        break;

    case 'list':
        $rows = fetchAll('SELECT bl.*, lb.book_title, s.full_name as student_name, u.full_name as teacher_name FROM book_loans bl LEFT JOIN library_books lb ON bl.book_id = lb.id LEFT JOIN students s ON bl.student_id = s.id LEFT JOIN teachers t ON bl.teacher_id = t.id LEFT JOIN users u ON t.user_id = u.id ORDER BY bl.loan_date DESC');
        sendSuccessResponse($rows);
        break;
    
    default:
        sendErrorResponse('Invalid action', 400);
}
