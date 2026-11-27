<?php
/**
 * API: نظرة شاملة على طالب واحد
 * GET ?student_id=X → بيانات الطالب + معلمو فصله + إعلانات وواجبات واختبارات وملفات فصله
 *   - ولي الأمر: لأبنائه فقط
 *   - المعلم: لطلاب فصوله المسندة له فقط
 *   - الإدارة: لأي طالب بمدرستها
 * الرابط: /wasla/api/student_overview.php
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../config/database.php';
require_once '../middleware/auth_middleware.php';
require_once '../middleware/permissions.php';

$current_user = verifyToken();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(["message" => "الطريقة غير مدعومة"]);
    exit();
}

if (empty($_GET['student_id'])) {
    http_response_code(400);
    echo json_encode(["message" => "الرجاء تحديد student_id"]);
    exit();
}

$database = new Database();
$db = $database->connect();

$student_id = $_GET['student_id'];

// بيانات الطالب مع اسم فصله
$stmt = $db->prepare(
    "SELECT s.id, s.full_name, s.school_id, s.class_id, c.name AS class_name
     FROM Students s
     LEFT JOIN Classes c ON c.id = s.class_id
     WHERE s.id = :id
     LIMIT 1"
);
$stmt->bindParam(":id", $student_id);
$stmt->execute();
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    denyAccess(404, "الطالب غير موجود");
}

// الصلاحيات
if ($current_user->role === 'parent') {
    $check = $db->prepare(
        "SELECT id FROM StudentGuardians
         WHERE student_id = :student_id AND parent_id = :parent_id
         LIMIT 1"
    );
    $check->bindParam(":student_id", $student_id);
    $check->bindParam(":parent_id", $current_user->id);
    $check->execute();

    if (!$check->fetch()) {
        denyAccess(403, "هذا الطالب غير مرتبط بحسابك");
    }
} else {
    if ($student['school_id'] != $current_user->school_id) {
        denyAccess(403, "ليس لديك صلاحية على هذا الطالب");
    }

    if (
        $current_user->role === 'teacher' &&
        !teacherHasClass($db, $current_user->id, $student['class_id'])
    ) {
        denyAccess(403, "هذا الطالب ليس من فصولك");
    }
}

function fetchAllForClass(PDO $db, string $sql, $class_id): array
{
    $stmt = $db->prepare($sql);
    $stmt->bindParam(":class_id", $class_id);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$teachers = [];
$announcements = [];
$assignments = [];
$exams = [];
$files = [];

if (!empty($student['class_id'])) {
    $class_id = $student['class_id'];

    $teachers = fetchAllForClass(
        $db,
        "SELECT u.id, u.full_name,
                GROUP_CONCAT(sub.name ORDER BY sub.name SEPARATOR '، ') AS subjects
         FROM TeacherSubjects ts
         JOIN Users u ON u.id = ts.teacher_id
         JOIN Subjects sub ON sub.id = ts.subject_id
         WHERE ts.class_id = :class_id
         GROUP BY u.id, u.full_name
         ORDER BY u.full_name ASC",
        $class_id
    );

    $announcements = fetchAllForClass(
        $db,
        "SELECT a.id, a.title, a.content, a.is_urgent, a.created_at,
                s.name AS subject_name, u.full_name AS created_by_name
         FROM Announcements a
         LEFT JOIN Subjects s ON s.id = a.subject_id
         JOIN Users u ON u.id = a.created_by
         WHERE a.class_id = :class_id
         ORDER BY a.created_at DESC",
        $class_id
    );

    $assignments = fetchAllForClass(
        $db,
        "SELECT a.id, a.title, a.description, a.due_date, a.created_at,
                s.name AS subject_name, u.full_name AS created_by_name
         FROM Assignments a
         JOIN Subjects s ON s.id = a.subject_id
         JOIN Users u ON u.id = a.created_by
         WHERE a.class_id = :class_id
         ORDER BY a.created_at DESC",
        $class_id
    );

    $exams = fetchAllForClass(
        $db,
        "SELECT e.id, e.title, e.exam_date, e.exam_time, e.scope, e.created_at,
                s.name AS subject_name, u.full_name AS created_by_name
         FROM Exams e
         JOIN Subjects s ON s.id = e.subject_id
         JOIN Users u ON u.id = e.created_by
         WHERE e.class_id = :class_id
         ORDER BY e.exam_date ASC, e.created_at DESC",
        $class_id
    );

    // نرجع اسم الملف فقط، والتحميل يمر بـ file_download.php بعد فحص الصلاحيات
    $files = fetchAllForClass(
        $db,
        "SELECT f.id, f.file_name, f.created_at,
                s.name AS subject_name, u.full_name AS uploaded_by_name
         FROM Files f
         LEFT JOIN Subjects s ON s.id = f.subject_id
         JOIN Users u ON u.id = f.uploaded_by
         WHERE f.class_id = :class_id
         ORDER BY f.created_at DESC",
        $class_id
    );
}

http_response_code(200);
echo json_encode([
    "student" => [
        "id" => $student['id'],
        "full_name" => $student['full_name'],
        "class_name" => $student['class_name']
    ],
    "teachers" => $teachers,
    "announcements" => $announcements,
    "assignments" => $assignments,
    "exams" => $exams,
    "files" => $files
]);