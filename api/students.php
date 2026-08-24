<?php
/**
 * School Management System - Students API
 */

require_once __DIR__ . '/../includes/api_bootstrap.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check authentication
if (!isAjaxRequest() || !validateCSRFToken($_POST['csrf_token'] ?? '')) {
    sendErrorResponse('CSRF token validation failed', 403);
}

if (!isLoggedIn()) {
    sendErrorResponse('Unauthorized', 401);
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'add':
        addStudent();
        break;
    case 'update':
        updateStudent();
        break;
    case 'delete':
        deleteStudent();
        break;
    case 'get':
        getStudent();
        break;
    case 'getEnrollment':
        getEnrollment();
        break;
    case 'list':
        listStudents();
        break;
    default:
        sendErrorResponse('Invalid action', 400);
}

function addStudent() {
    // Validate input
    $full_name = sanitizeInput($_POST['full_name'] ?? '');
    $gender = sanitizeInput($_POST['gender'] ?? '');
    $date_of_birth = sanitizeInput($_POST['date_of_birth'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $address = sanitizeInput($_POST['address'] ?? '');
    $city = sanitizeInput($_POST['city'] ?? '');
    $enrollment_status = sanitizeInput($_POST['enrollment_status'] ?? 'مسجل');
    $parent_guardian_name = sanitizeInput($_POST['parent_name'] ?? '');
    $parent_guardian_phone = sanitizeInput($_POST['parent_phone'] ?? '');
    $emergency_contact_name = sanitizeInput($_POST['emergency_contact_name'] ?? '');
    $emergency_contact_phone = sanitizeInput($_POST['emergency_contact_phone'] ?? '');
    $class_id = intval($_POST['class_id'] ?? 0);

    if (empty($full_name) || empty($gender) || empty($date_of_birth)) {
        sendErrorResponse('Missing required fields', 400);
    }

    $student_id = generateStudentId();

    $query = "INSERT INTO students (student_id, full_name, gender, date_of_birth, phone, email, address, city, enrollment_status, parent_guardian_name, parent_guardian_phone, emergency_contact_name, emergency_contact_phone) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = executeQuery($query, [
        $student_id, $full_name, $gender, $date_of_birth, $phone, $email, $address, $city, $enrollment_status, $parent_guardian_name, $parent_guardian_phone, $emergency_contact_name, $emergency_contact_phone
    ]);

    if ($stmt) {
        $studentId = getLastInsertId();
        
        // Create enrollment record if class_id is provided
        if ($class_id > 0) {
            $enrollmentQuery = "INSERT INTO enrollments (student_id, class_id, enrollment_date, status) VALUES (?, ?, NOW(), ?)";
            $enrollmentStmt = executeQuery($enrollmentQuery, [$studentId, $class_id, $enrollment_status]);
            
            if (!$enrollmentStmt) {
                error_log('Failed to create enrollment for student: student_id=' . $studentId . ', class_id=' . $class_id);
            }
        }
        
        logAuditAction('INSERT', 'students', $studentId, null, ['student_id' => $student_id, 'full_name' => $full_name]);
        sendSuccessResponse(['id' => $studentId, 'student_id' => $student_id], 'Student added successfully');
    } else {
        sendErrorResponse('Failed to add student', 500);
    }
}

function updateStudent() {
    $id = intval($_POST['id'] ?? 0);
    if ($id <= 0) {
        sendErrorResponse('Invalid student ID', 400);
    }

    // Accept all updatable student fields
    $full_name = sanitizeInput($_POST['full_name'] ?? '');
    $gender = sanitizeInput($_POST['gender'] ?? '');
    $date_of_birth = sanitizeInput($_POST['date_of_birth'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $address = sanitizeInput($_POST['address'] ?? '');
    $city = sanitizeInput($_POST['city'] ?? '');
    $enrollment_status = sanitizeInput($_POST['enrollment_status'] ?? 'مسجل');
    $parent_guardian_name = sanitizeInput($_POST['parent_name'] ?? '');
    $parent_guardian_phone = sanitizeInput($_POST['parent_phone'] ?? '');
    $emergency_contact_name = sanitizeInput($_POST['emergency_contact_name'] ?? '');
    $emergency_contact_phone = sanitizeInput($_POST['emergency_contact_phone'] ?? '');

    $query = "UPDATE students SET full_name = ?, gender = ?, date_of_birth = ?, phone = ?, email = ?, address = ?, city = ?, enrollment_status = ?, parent_guardian_name = ?, parent_guardian_phone = ?, emergency_contact_name = ?, emergency_contact_phone = ? WHERE id = ?";

    $params = [$full_name, $gender ?: null, $date_of_birth ?: null, $phone ?: null, $email ?: null, $address ?: null, $city ?: null, $enrollment_status, $parent_guardian_name ?: null, $parent_guardian_phone ?: null, $emergency_contact_name ?: null, $emergency_contact_phone ?: null, $id];

    $stmt = executeQuery($query, $params);

    if ($stmt) {
        // Handle enrollment assignment/changes if class_id provided
        $class_id = intval($_POST['class_id'] ?? 0);

        // If a class_id was provided, ensure the student has a corresponding enrollment record
        if ($class_id > 0) {
            // Get the most recent enrollment for this student
            $existingEnrollment = fetchOne('SELECT * FROM enrollments WHERE student_id = ? ORDER BY enrollment_date DESC LIMIT 1', [$id]);

            if (!$existingEnrollment) {
                // Create a new enrollment record
                $enrollmentQuery = "INSERT INTO enrollments (student_id, class_id, enrollment_date, status) VALUES (?, ?, NOW(), ?)";
                executeQuery($enrollmentQuery, [$id, $class_id, $enrollment_status]);
            } else {
                // If the enrollment refers to a different class or the status changed, add a new record
                if (intval($existingEnrollment['class_id']) !== $class_id || ($existingEnrollment['status'] ?? '') !== $enrollment_status) {
                    // Optionally mark the previous enrollment as withdrawn
                    if (empty($existingEnrollment['withdrawal_date'])) {
                        executeQuery('UPDATE enrollments SET withdrawal_date = NOW(), status = ? WHERE id = ?', ['منسحب', $existingEnrollment['id']]);
                    }

                    $enrollmentQuery = "INSERT INTO enrollments (student_id, class_id, enrollment_date, status) VALUES (?, ?, NOW(), ?)";
                    executeQuery($enrollmentQuery, [$id, $class_id, $enrollment_status]);
                } else {
                    // Status might be updated; make sure enrollment status reflects the student's enrollment_status
                    if (($existingEnrollment['status'] ?? '') !== $enrollment_status) {
                        executeQuery('UPDATE enrollments SET status = ? WHERE id = ?', [$enrollment_status, $existingEnrollment['id']]);
                    }
                }
            }
        }

        // Return the refreshed record so frontend can reflect changes immediately
        $updated = fetchOne('SELECT * FROM students WHERE id = ?', [$id]);
        logAuditAction('UPDATE', 'students', $id, null, ['updated' => $updated]);
        sendSuccessResponse($updated, 'Student updated successfully');
        return;
    }
    sendErrorResponse('Failed to update student', 500);
}

function deleteStudent() {
    $id = intval($_POST['id'] ?? 0);
    if ($id <= 0) {
        sendErrorResponse('Invalid student ID', 400);
    }

    $query = "DELETE FROM students WHERE id = ?";
    $stmt = executeQuery($query, [$id]);

    if ($stmt && getAffectedRows($stmt) > 0) {
        logAuditAction('DELETE', 'students', $id);
        sendSuccessResponse([], 'Student deleted successfully');
    } else {
        sendErrorResponse('Failed to delete student', 500);
    }
}

function getStudent() {
    $id = intval($_GET['id'] ?? 0);
    if ($id <= 0) {
        sendErrorResponse('Invalid student ID', 400);
    }

    $query = "SELECT * FROM students WHERE id = ?";
    $student = fetchOne($query, [$id]);

    if ($student) {
        sendSuccessResponse($student);
    } else {
        sendErrorResponse('Student not found', 404);
    }
}

function listStudents() {
    $query = "SELECT * FROM students ORDER BY created_at DESC";
    $students = fetchAll($query);
    sendSuccessResponse($students);
}

function getEnrollment() {
    $id = intval($_GET['id'] ?? 0);
    if ($id <= 0) {
        sendErrorResponse('Invalid student ID', 400);
    }

    $query = "SELECT * FROM enrollments WHERE student_id = ? ORDER BY enrollment_date DESC LIMIT 1";
    $enrollment = fetchOne($query, [$id]);

    if ($enrollment) {
        sendSuccessResponse($enrollment);
    } else {
        sendSuccessResponse(['class_id' => null]);
    }
}
