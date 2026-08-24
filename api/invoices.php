<?php
/**
 * School Management System - Invoices API
 */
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
        $service_type = sanitizeInput($_POST['service_type'] ?? '');
        $total_amount = floatval($_POST['total_amount'] ?? 0);
        $notes = sanitizeInput($_POST['notes'] ?? '');
        $status = sanitizeInput($_POST['status'] ?? '');
        
        if ($student_id <= 0 || empty($service_type) || $total_amount <= 0) {
            sendErrorResponse('Missing required fields', 400);
        }
        
        // Validate student exists
        $student = fetchOne('SELECT id FROM students WHERE id = ?', [$student_id]);
        if (!$student) {
            sendErrorResponse('Student not found', 404);
        }
        
        // Generate invoice number
        $lastInvoice = fetchOne("SELECT MAX(CAST(SUBSTRING(invoice_number, -6) AS UNSIGNED)) as max_num FROM invoices");
        $nextNum = ($lastInvoice['max_num'] ?? 0) + 1;
        $invoice_number = 'INV-' . date('Y') . '-' . str_pad($nextNum, 6, '0', STR_PAD_LEFT);

        // Compute subtotal/tax/total — assume posted total_amount is subtotal
        $subtotal = $total_amount;
        $tax_amount = round($subtotal * 0.10, 2); // 10% tax for school fees
        $total = round($subtotal + $tax_amount, 2);

          // If caller provided a valid status in allowed list, use that; else default to 'مسودة'
          $allowedStatuses = ['مسودة', 'صادرة', 'مدفوعة', 'مدفوعة_جزئياً', 'ملغاة', 'مؤجلة'];
          $statusToUse = in_array($status, $allowedStatuses) ? $status : 'مسودة';

          $query = "INSERT INTO invoices (student_id, service_type, invoice_number, subtotal, tax_amount, total_amount, notes, status) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
          $stmt = executeQuery($query, [$student_id, $service_type, $invoice_number, $subtotal, $tax_amount, $total, $notes, $statusToUse]);
        
        if ($stmt) {
            logAuditAction('INSERT', 'invoices', getLastInsertId(), null, ['invoice_number' => $invoice_number]);
            sendSuccessResponse(['id' => getLastInsertId(), 'invoice_number' => $invoice_number], 'Invoice created successfully');
        } else {
            sendErrorResponse('Failed to create invoice', 500);
        }
        break;
    
    case 'update':
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) sendErrorResponse('Invalid ID', 400);
        
        // Allow updating status, notes, and other fields
        $status = sanitizeInput($_POST['status'] ?? '');
        $notes = sanitizeInput($_POST['notes'] ?? '');
        $service_type = sanitizeInput($_POST['service_type'] ?? '');
        $student_id = intval($_POST['student_id'] ?? 0);
        $total_amount = floatval($_POST['total_amount'] ?? 0);
        
        // Build update query based on what's provided
        $updates = [];
        $params = [];
        
        if (!empty($status)) {
            $allowedStatuses = ['مسودة', 'صادرة', 'مدفوعة', 'مدفوعة_جزئياً', 'ملغاة', 'مؤجلة'];
            if (!in_array($status, $allowedStatuses)) {
                sendErrorResponse('Invalid status value', 400);
            }
            $updates[] = 'status = ?';
            $params[] = $status;
        }
        if (!empty($service_type)) {
            $updates[] = 'service_type = ?';
            $params[] = $service_type;
        }
        if (!empty($notes)) {
            $updates[] = 'notes = ?';
            $params[] = $notes;
        }
        if ($total_amount > 0) {
            $subtotal = $total_amount;
            $tax_amount = round($subtotal * 0.10, 2);
            $total = round($subtotal + $tax_amount, 2);
            $updates[] = 'subtotal = ?, tax_amount = ?, total_amount = ?';
            $params[] = $subtotal;
            $params[] = $tax_amount;
            $params[] = $total;
        }
        
        if (empty($updates)) {
            sendErrorResponse('No fields to update', 400);
        }
        
        $params[] = $id;
        $query = "UPDATE invoices SET " . implode(', ', $updates) . " WHERE id = ?";
        $stmt = executeQuery($query, $params);
        
        if ($stmt && getAffectedRows($stmt) > 0) {
            logAuditAction('UPDATE', 'invoices', $id, null, ['status' => $status]);
            sendSuccessResponse([], 'Invoice updated successfully');
        } else {
            sendErrorResponse('Failed to update invoice', 500);
        }
        break;
    
    case 'delete':
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) sendErrorResponse('Invalid ID', 400);
        
        // Fetch invoice before deletion for audit log
        $invoice = fetchOne('SELECT * FROM invoices WHERE id = ?', [$id]);
        if (!$invoice) {
            sendErrorResponse('Invoice not found', 404);
        }
        
        $query = "DELETE FROM invoices WHERE id = ?";
        $stmt = executeQuery($query, [$id]);
        
        if ($stmt && getAffectedRows($stmt) > 0) {
            logAuditAction('DELETE', 'invoices', $id, $invoice, null);
            sendSuccessResponse([], 'Invoice deleted successfully');
        } else {
            sendErrorResponse('Failed to delete invoice', 500);
        }
        break;
    case 'get':
        $id = intval($_GET['id'] ?? 0);
        if ($id <= 0) sendErrorResponse('Invalid ID', 400);

        $invoice = fetchOne('SELECT i.*, s.full_name as student_name FROM invoices i LEFT JOIN students s ON i.student_id = s.id WHERE i.id = ?', [$id]);
        if (!$invoice) sendErrorResponse('Invoice not found', 404);

        $items = fetchAll('SELECT * FROM invoice_items WHERE invoice_id = ?', [$id]);
        $invoice['items'] = $items;
        sendSuccessResponse($invoice);
        break;

    case 'list':
        $rows = fetchAll('SELECT i.*, s.full_name as student_name FROM invoices i LEFT JOIN students s ON i.student_id = s.id ORDER BY i.created_at DESC');
        sendSuccessResponse($rows);
        break;
    
    default:
        sendErrorResponse('Invalid action', 400);
}
