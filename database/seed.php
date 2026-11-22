<?php
/**
 * Seeds demo data for LOCAL DEVELOPMENT ONLY.
 *
 * Run from the project root:
 *     php database/seed.php
 *
 * - Command line only (it refuses to run from a browser).
 * - Refuses to run if the database already has users, so it never touches real data.
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

require_once __DIR__ . '/../config/database.php';

function insert(PDO $db, string $sql, array $params = []): int
{
    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    return (int) $db->lastInsertId();
}

$db = (new Database())->connect();

$existing = (int) $db->query("SELECT COUNT(*) FROM Users")->fetchColumn();

if ($existing > 0) {
    exit("The database already contains users. Seed aborted to protect your data.\n");
}

$demoPassword = 'Demo12345';
$hash = password_hash($demoPassword, PASSWORD_BCRYPT);

$db->beginTransaction();

try {
    // School
    $schoolId = insert($db, "INSERT INTO Schools (name) VALUES (?)", ['Demo School']);

    // Users
    $userSql = "INSERT INTO Users (school_id, full_name, email, password_hash, role)
                VALUES (?, ?, ?, ?, ?)";

    $adminId = insert($db, $userSql, [$schoolId, 'مدير المدرسة', 'admin@example.com', $hash, 'admin']);
    $teacherId = insert($db, $userSql, [$schoolId, 'معلم تجريبي', 'teacher@example.com', $hash, 'teacher']);
    $fatherId = insert($db, $userSql, [$schoolId, 'أبو سارة', 'father@example.com', $hash, 'parent']);
    $motherId = insert($db, $userSql, [$schoolId, 'أم سارة', 'mother@example.com', $hash, 'parent']);

    // Class and subjects
    $classId = insert($db, "INSERT INTO Classes (school_id, name) VALUES (?, ?)", [$schoolId, '5/أ']);

    $subjectSql = "INSERT INTO Subjects (school_id, name) VALUES (?, ?)";
    $mathId = insert($db, $subjectSql, [$schoolId, 'رياضيات']);
    $scienceId = insert($db, $subjectSql, [$schoolId, 'علوم']);
    insert($db, $subjectSql, [$schoolId, 'اللغة العربية']);

    // Students
    $studentSql = "INSERT INTO Students (school_id, class_id, full_name) VALUES (?, ?, ?)";
    $saraId = insert($db, $studentSql, [$schoolId, $classId, 'سارة']);
    $nouraId = insert($db, $studentSql, [$schoolId, $classId, 'نورة']);

    // Guardians: Sara has a father and a mother, Noura has a father
    $guardianSql = "INSERT INTO StudentGuardians (student_id, parent_id, relationship, is_primary_contact)
                    VALUES (?, ?, ?, ?)";
    insert($db, $guardianSql, [$saraId, $fatherId, 'أب', 1]);
    insert($db, $guardianSql, [$saraId, $motherId, 'أم', 0]);
    insert($db, $guardianSql, [$nouraId, $fatherId, 'أب', 1]);

    // The teacher teaches math and science in class 5/أ
    $teachSql = "INSERT INTO TeacherSubjects (teacher_id, class_id, subject_id) VALUES (?, ?, ?)";
    insert($db, $teachSql, [$teacherId, $classId, $mathId]);
    insert($db, $teachSql, [$teacherId, $classId, $scienceId]);

    // Content
    $announcementId = insert(
        $db,
        "INSERT INTO Announcements (class_id, subject_id, created_by, title, content, is_urgent)
         VALUES (?, NULL, ?, ?, ?, ?)",
        [$classId, $adminId, 'اجتماع أولياء الأمور', 'الاجتماع يوم الأحد الساعة 9 صباحًا', 1]
    );

    $assignmentId = insert(
        $db,
        "INSERT INTO Assignments (class_id, subject_id, created_by, title, description, due_date)
         VALUES (?, ?, ?, ?, ?, ?)",
        [
            $classId,
            $mathId,
            $teacherId,
            'حل تمارين الدرس الخامس',
            'حل الصفحات 40-42',
            date('Y-m-d', strtotime('+3 days')),
        ]
    );

    $examId = insert(
        $db,
        "INSERT INTO Exams (class_id, subject_id, created_by, title, exam_date, exam_time, scope)
         VALUES (?, ?, ?, ?, ?, ?, ?)",
        [
            $classId,
            $scienceId,
            $teacherId,
            'اختبار الوحدة الثالثة',
            date('Y-m-d', strtotime('+7 days')),
            '09:00:00',
            'الدروس من 1 إلى 5',
        ]
    );

    // Notifications for both parents
    $notificationSql = "INSERT INTO Notifications (user_id, content_type, content_id) VALUES (?, ?, ?)";

    foreach ([$fatherId, $motherId] as $parentId) {
        insert($db, $notificationSql, [$parentId, 'announcement', $announcementId]);
        insert($db, $notificationSql, [$parentId, 'assignment', $assignmentId]);
        insert($db, $notificationSql, [$parentId, 'exam', $examId]);
    }

    // A conversation between the father and the teacher about Sara
    $conversationId = insert(
        $db,
        "INSERT INTO Conversations (student_id, participant_1_id, participant_2_id) VALUES (?, ?, ?)",
        [$saraId, min($teacherId, $fatherId), max($teacherId, $fatherId)]
    );

    $messageSql = "INSERT INTO Messages (conversation_id, sender_id, content, is_read) VALUES (?, ?, ?, ?)";

    insert($db, $messageSql, [
        $conversationId,
        $fatherId,
        'السلام عليكم، سارة ما فهمت الواجب، ممكن توضح لي أكثر؟',
        1,
    ]);

    $replyId = insert($db, $messageSql, [
        $conversationId,
        $teacherId,
        'وعليكم السلام، أكيد. المطلوب حل التمارين الفردية فقط.',
        0,
    ]);

    insert($db, $notificationSql, [$fatherId, 'message', $replyId]);

    $db->commit();

    echo "Demo data created.\n\n";
    echo "Accounts (password for all: {$demoPassword})\n";
    echo "  admin@example.com    - admin\n";
    echo "  teacher@example.com  - teacher\n";
    echo "  father@example.com   - parent\n";
    echo "  mother@example.com   - parent\n";
} catch (Throwable $e) {
    $db->rollBack();
    echo "Seeding failed: " . $e->getMessage() . "\n";
    exit(1);
}