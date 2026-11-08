<?php
/**
 * API: جهات الاتصال المتاحة لبدء محادثة
 * GET → ولي الأمر: لكل ابن، المعلمون اللي يدرّسون فصله + الإدارة
 *       المعلم: أولياء أمور طلاب فصوله فقط
 *       الإدارة: أولياء أمور كل طلاب المدرسة
 * الرابط: /wasla/api/chat_contacts.php
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../config/database.php';
require_once '../middleware/auth_middleware.php';

$current_user = verifyToken();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(["message" => "الطريقة غير مدعومة"]);
    exit();
}

$database = new Database();
$db = $database->connect();

if ($current_user->role === 'parent') {
    // الإدارة دائمًا، والمعلم فقط لو يدرّس فصل الابن
    $query = "SELECT st.id AS student_id, st.full_name AS student_name, c.name AS class_name,
                     u.id AS user_id, u.full_name AS user_name, u.role AS user_role
              FROM StudentGuardians sg
              JOIN Students st ON st.id = sg.student_id
              LEFT JOIN Classes c ON c.id = st.class_id
              JOIN Users u ON u.school_id = st.school_id
                  AND (
                      u.role = 'admin'
                      OR (u.role = 'teacher' AND EXISTS (
                          SELECT 1 FROM TeacherSubjects ts
                          WHERE ts.teacher_id = u.id AND ts.class_id = st.class_id
                      ))
                  )
              WHERE sg.parent_id = :user_id
              ORDER BY st.full_name ASC, u.role DESC, u.full_name ASC";

    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $current_user->id);

} elseif ($current_user->role === 'teacher') {
    // أولياء أمور طلاب الفصول المسندة للمعلم فقط
    $query = "SELECT st.id AS student_id, st.full_name AS student_name, c.name AS class_name,
                     u.id AS user_id, u.full_name AS user_name, u.role AS user_role,
                     sg.relationship
              FROM Students st
              LEFT JOIN Classes c ON c.id = st.class_id
              JOIN StudentGuardians sg ON sg.student_id = st.id
              JOIN Users u ON u.id = sg.parent_id
              WHERE st.school_id = :school_id
                AND st.class_id IN (
                    SELECT class_id FROM TeacherSubjects WHERE teacher_id = :teacher_id
                )
              ORDER BY st.full_name ASC, u.full_name ASC";

    $stmt = $db->prepare($query);
    $stmt->bindParam(":school_id", $current_user->school_id);
    $stmt->bindParam(":teacher_id", $current_user->id);

} else {
    // الإدارة: أولياء أمور كل طلاب المدرسة
    $query = "SELECT st.id AS student_id, st.full_name AS student_name, c.name AS class_name,
                     u.id AS user_id, u.full_name AS user_name, u.role AS user_role,
                     sg.relationship
              FROM Students st
              LEFT JOIN Classes c ON c.id = st.class_id
              JOIN StudentGuardians sg ON sg.student_id = st.id
              JOIN Users u ON u.id = sg.parent_id
              WHERE st.school_id = :school_id
              ORDER BY st.full_name ASC, u.full_name ASC";

    $stmt = $db->prepare($query);
    $stmt->bindParam(":school_id", $current_user->school_id);
}

$stmt->execute();

http_response_code(200);
echo json_encode(["contacts" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);