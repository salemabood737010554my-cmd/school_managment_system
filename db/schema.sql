-- UTF-8 Encoding

-- ============================================
-- 1. ROLES TABLE (الأدوار)
-- ============================================
CREATE TABLE IF NOT EXISTS `roles` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL UNIQUE,
    `description` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 2. USERS TABLE (المستخدمون)
-- ============================================
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(100) NOT NULL UNIQUE,
    `email` VARCHAR(100) UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(255) NOT NULL,
    `role_id` INT NOT NULL,
    `is_active` TINYINT(1) DEFAULT 1,
    `last_login` DATETIME,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE RESTRICT,
    INDEX `idx_username` (`username`),
    INDEX `idx_role_id` (`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 3. CLASSES TABLE (الفصول/الصفوف الدراسية) - بديل لـ DEPARTMENTS
-- ============================================
CREATE TABLE IF NOT EXISTS `classes` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE,
    `description` TEXT,
    `head_teacher_id` INT, -- كان head_doctor_id
    `grade_level` VARCHAR(50), -- مستوى الصف
    `location` VARCHAR(100),
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 4. TEACHERS TABLE (المعلمون والموظفون) - بديل لـ STAFF
-- ============================================
CREATE TABLE IF NOT EXISTS `teachers` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL UNIQUE,
    `class_id` INT, -- كان department_id
    `subject_specialization` VARCHAR(100), -- كان specialization
    `employee_id` VARCHAR(100) UNIQUE, -- كان license_number
    `phone` VARCHAR(20),
    `working_hours` VARCHAR(50),
    `employment_date` DATE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE SET NULL, -- تغيير من RESTRICT
    INDEX `idx_class_id` (`class_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 5. STUDENTS TABLE (الطلاب) - بديل لـ PATIENTS
-- ============================================
CREATE TABLE IF NOT EXISTS `students` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `student_id` VARCHAR(20) NOT NULL UNIQUE, -- كان patient_id
    `full_name` VARCHAR(255) NOT NULL,
    `gender` ENUM('ذكر', 'أنثى') NOT NULL,
    `date_of_birth` DATE NOT NULL,
    `national_id` VARCHAR(50) UNIQUE,
    `phone` VARCHAR(20),
    `email` VARCHAR(100),
    `address` TEXT,
    `city` VARCHAR(50),
    `parent_guardian_name` VARCHAR(255), -- كان blood_type
    `parent_guardian_phone` VARCHAR(20), -- كان allergies
    `emergency_contact_name` VARCHAR(255),
    `emergency_contact_phone` VARCHAR(20),
    `enrollment_status` ENUM('مسجل', 'منسحب', 'متخرج') DEFAULT 'مسجل', -- كان admission_status
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_student_id` (`student_id`),
    INDEX `idx_national_id` (`national_id`),
    INDEX `idx_phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 6. ACADEMIC RECORDS TABLE (السجلات الأكاديمية) - بديل لـ MEDICAL RECORDS
-- ============================================
CREATE TABLE IF NOT EXISTS `academic_records` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL, -- كان patient_id
    `teacher_id` INT, -- كان staff_id
    `record_type` ENUM('درجة', 'واجب', 'ملاحظة', 'سلوك') NOT NULL, -- كان diagnosis, medication, test, note, prescription
    `title` VARCHAR(255),
    `description` TEXT,
    `details` JSON,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`teacher_id`) REFERENCES `teachers`(`id`) ON DELETE SET NULL,
    INDEX `idx_student_id` (`student_id`),
    INDEX `idx_record_type` (`record_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 7. ATTENDANCE TABLE (الحضورو والغياب) - بديل لـ APPOINTMENTS
-- ============================================
CREATE TABLE IF NOT EXISTS `attendance` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL, -- كان patient_id
    `class_id` INT NOT NULL, -- كان staff_id
    `attendance_date` DATE NOT NULL, -- كان appointment_date
    `status` ENUM('حاضر', 'غائب', 'متأخر', 'بإذن') DEFAULT 'حاضر', -- كان scheduled, completed, cancelled, no-show
    `notes` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE, -- تغيير من staff_id
    INDEX `idx_attendance_date` (`attendance_date`),
    INDEX `idx_status` (`status`),
    UNIQUE KEY `unique_attendance` (`student_id`, `attendance_date`) -- تغيير من staff_id, appointment_date, appointment_time
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 8. CLASSROOMS TABLE (الفصول الدراسية/الموقع) - بديل لـ ROOMS
-- ============================================
CREATE TABLE IF NOT EXISTS `classrooms` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `class_id` INT NOT NULL, -- كان department_id
    `room_number` VARCHAR(50) NOT NULL,
    `room_type` ENUM('صف', 'مختبر', 'قاعة') DEFAULT 'صف', -- كان single, double, ward
    `capacity` INT DEFAULT 30, -- كان 1
    `is_available` TINYINT(1) DEFAULT 1,
    `notes` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
    INDEX `idx_class_id` (`class_id`),
    UNIQUE KEY `unique_room` (`class_id`, `room_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 9. ENROLLMENTS TABLE (تسجيل الطلاب) - بديل لـ ADMISSIONS
-- ============================================
CREATE TABLE IF NOT EXISTS `enrollments` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL, -- كان patient_id
    `class_id` INT, -- كان bed_id
    `enrollment_date` DATETIME DEFAULT CURRENT_TIMESTAMP, -- كان admission_date
    `withdrawal_date` DATETIME, -- كان discharge_date
    `reason` TEXT,
    `notes` TEXT, -- كان diagnosis
    `status` ENUM('مسجل', 'منسحب', 'مؤجل') DEFAULT 'مسجل', -- كان admitted, discharged, transferred
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE SET NULL, -- تغيير من bed_id
    INDEX `idx_student_id` (`student_id`),
    INDEX `idx_enrollment_date` (`enrollment_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 10. EXAMS_GRADES TABLE (الاختبارات والدرجات) - بديل لـ LAB TESTS
-- ============================================
CREATE TABLE IF NOT EXISTS `exams_grades` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL, -- كان patient_id
    `teacher_id` INT, -- كان staff_id
    `exam_name` VARCHAR(255) NOT NULL, -- كان test_name
    `subject_code` VARCHAR(50), -- كان test_code
    `exam_date` DATETIME DEFAULT CURRENT_TIMESTAMP, -- كان requested_date
    `grading_date` DATETIME, -- كان completed_date
    `status` ENUM('مجدول', 'قيد_التصحيح', 'تم_الرصد', 'ملغى') DEFAULT 'مجدول', -- كان pending, in_progress, completed, cancelled
    `grade` DECIMAL(5, 2), -- كان results
    `notes` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`teacher_id`) REFERENCES `teachers`(`id`) ON DELETE SET NULL,
    INDEX `idx_student_id` (`student_id`),
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 11. LIBRARY_BOOKS TABLE (كتب المكتبة) - بديل لـ MEDICATIONS
-- ============================================
CREATE TABLE IF NOT EXISTS `library_books` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `book_isbn` VARCHAR(50) NOT NULL UNIQUE, -- كان medication_code
    `book_title` VARCHAR(255) NOT NULL, -- كان medication_name
    `author` VARCHAR(255), -- كان generic_name
    `publisher` VARCHAR(100), -- كان dosage
    `publication_year` INT, -- كان unit
    `category` VARCHAR(255), -- كان manufacturer
    `total_copies` INT DEFAULT 0, -- كان expiry_date
    `available_copies` INT DEFAULT 0, -- كان quantity_in_stock
    `reorder_level` INT DEFAULT 5, -- كان reorder_level
    `replacement_cost` DECIMAL(10, 2), -- كان unit_price
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_book_isbn` (`book_isbn`),
    INDEX `idx_available_copies` (`available_copies`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 12. BOOK_LOANS TABLE (إعارة الكتب) - بديل لـ PRESCRIPTIONS
-- ============================================
CREATE TABLE IF NOT EXISTS `book_loans` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL, -- كان patient_id
    `teacher_id` INT, -- كان staff_id - made nullable
    `book_id` INT NOT NULL, -- كان medication_id
    `loan_date` DATETIME DEFAULT CURRENT_TIMESTAMP, -- كان prescribed_date
    `due_date` DATE, -- كان dosage
    `return_date` DATETIME, -- كان frequency
    `status` ENUM('معار', 'متأخر', 'تم_الإرجاع', 'مفقود') DEFAULT 'معار', -- كان active, completed, cancelled
    `notes` TEXT, -- كان instructions
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`teacher_id`) REFERENCES `teachers`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`book_id`) REFERENCES `library_books`(`id`) ON DELETE RESTRICT,
    INDEX `idx_student_id` (`student_id`),
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 13. INVOICES TABLE (الفواتير)
-- ============================================
CREATE TABLE IF NOT EXISTS `invoices` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `invoice_number` VARCHAR(50) NOT NULL UNIQUE,
    `student_id` INT NOT NULL, -- كان patient_id
    `service_type` VARCHAR(100), -- نوع الرسوم
    `invoice_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `due_date` DATE,
    `subtotal` DECIMAL(10, 2),
    `tax_amount` DECIMAL(10, 2),
    `total_amount` DECIMAL(10, 2),
    `paid_amount` DECIMAL(10, 2) DEFAULT 0,
    `status` ENUM('مسودة', 'صادرة', 'مدفوعة', 'مدفوعة_جزئياً', 'ملغاة', 'مؤجلة') DEFAULT 'مسودة', -- added 'مؤجلة' (deferred)
    `payment_method` VARCHAR(50),
    `notes` TEXT, -- كان insurance_claim_number
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
    INDEX `idx_student_id` (`student_id`),
    INDEX `idx_invoice_date` (`invoice_date`),
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 14. INVOICE ITEMS TABLE (بنود الفاتورة)
-- ============================================
CREATE TABLE IF NOT EXISTS `invoice_items` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `invoice_id` INT NOT NULL,
    `item_type` ENUM('رسوم_دراسية', 'نشاط', 'نقل', 'كتاب', 'أخرى') NOT NULL, -- كان consultation, test, medication, room, procedure, other
    `description` VARCHAR(255) NOT NULL,
    `quantity` INT DEFAULT 1,
    `unit_price` DECIMAL(10, 2),
    `total_price` DECIMAL(10, 2),
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`invoice_id`) REFERENCES `invoices`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 15. TRANSPORTATION TABLE (إدارة النقل) - جدول جديد
-- ============================================
CREATE TABLE IF NOT EXISTS `transportation` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `route_name` VARCHAR(100) NOT NULL UNIQUE,
    `driver_name` VARCHAR(255),
    `bus_number` VARCHAR(50) NOT NULL UNIQUE,
    `capacity` INT DEFAULT 50,
    `notes` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 16. STUDENT_TRANSPORT TABLE (تسجيل الطلاب في النقل) - جدول جديد
-- ============================================
CREATE TABLE IF NOT EXISTS `student_transport` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL,
    `route_id` INT NOT NULL,
    `pickup_address` TEXT,
    `dropoff_address` TEXT,
    `status` ENUM('نشط', 'ملغى') DEFAULT 'نشط',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_student_route` (`student_id`, `route_id`),
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`route_id`) REFERENCES `transportation`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 17. SCHOOL_EVENTS TABLE (التقويم المدرسي والأحداث) - جدول جديد
-- ============================================
CREATE TABLE IF NOT EXISTS `school_events` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `event_title` VARCHAR(255) NOT NULL,
    `event_type` ENUM('عطلة', 'امتحان', 'فعالية', 'اجتماع') NOT NULL,
    `start_date` DATETIME NOT NULL,
    `end_date` DATETIME,
    `location` VARCHAR(255),
    `description` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 18. MESSAGES TABLE (نظام الرسائل الداخلية) - جدول جديد
-- ============================================
CREATE TABLE IF NOT EXISTS `messages` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `sender_id` INT NOT NULL,
    `receiver_id` INT NOT NULL,
    `subject` VARCHAR(255),
    `body` TEXT NOT NULL,
    `is_read` TINYINT(1) DEFAULT 0,
    `sent_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`receiver_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 19. NOTIFICATIONS TABLE (الإشعارات والتنبيهات) - جدول جديد
-- ============================================
CREATE TABLE IF NOT EXISTS `notifications` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `type` ENUM('غياب', 'درجة', 'مالية', 'عام') NOT NULL,
    `message` TEXT NOT NULL,
    `is_read` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 20. HOMEWORK_PROJECTS TABLE (الواجبات والمشاريع) - جدول جديد
-- ============================================
CREATE TABLE IF NOT EXISTS `homework_projects` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `teacher_id` INT NOT NULL,
    `class_id` INT NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `due_date` DATETIME NOT NULL,
    `type` ENUM('واجب', 'مشروع') NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`teacher_id`) REFERENCES `teachers`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 21. SUBMISSIONS TABLE (تسليم الواجبات) - جدول جديد
-- ============================================
CREATE TABLE IF NOT EXISTS `submissions` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `homework_id` INT NOT NULL,
    `student_id` INT NOT NULL,
    `submission_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `file_path` VARCHAR(255),
    `grade` DECIMAL(5, 2),
    `notes` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_submission` (`homework_id`, `student_id`),
    FOREIGN KEY (`homework_id`) REFERENCES `homework_projects`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 22. AUDIT_LOGS TABLE (سجلات التدقيق)
-- ============================================
CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT,
    `action` VARCHAR(50) NOT NULL, -- INSERT, UPDATE, DELETE, LOGIN, LOGOUT
    `table_name` VARCHAR(100),
    `record_id` INT,
    `old_values` JSON,
    `new_values` JSON,
    `ip_address` VARCHAR(45),
    `user_agent` VARCHAR(255),
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_action` (`action`),
    INDEX `idx_table_name` (`table_name`),
    INDEX `idx_created_at` (`created_at`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- حذف الجداول غير الضرورية من نظام المستشفى:
-- BEDS TABLE (الأسرة)
-- PHARMACY DISPENSING TABLE (صرف الأدوية) - تم استبداله بـ BOOK_LOANS

-- ملاحظة: تم حذف جدول BEDS من المخطط الجديد.
-- تم دمج وظيفة PHARMACY DISPENSING في BOOK_LOANS (إرجاع الكتب).
-- تم إضافة جداول جديدة لتلبية متطلبات نظام المدرسة: TRANSPORTATION, STUDENT_TRANSPORT, SCHOOL_EVENTS, MESSAGES, NOTIFICATIONS, HOMEWORK_PROJECTS, SUBMISSIONS.
