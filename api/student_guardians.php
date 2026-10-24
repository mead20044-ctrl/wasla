
<?php
/**
 * API: ربط الطالب بولي الأمر (للإدارة فقط)
 * POST   → ربط طالب موجود بولي أمر موجود
 * GET    → عرض أولياء أمور طالب معين (?student_id=X)
 * DELETE → إزالة ربط ولي أمر بطالب (?student_id=X&parent_id=Y)
 * الرابط: /wasla/api/student_guardians.php
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../config/database.php';
require_once '../models/Student.php';
require_once '../middleware/auth_middleware.php';

$current_user = verifyToken();
verifyRole($current_user, ['admin']);

if (empty($current_user->school_id)) {
    http_response_code(400);
    echo json_encode(["message" => "حساب الإدارة غير مرتبط بمدرسة"]);
    exit();
}

$database = new Database();
$db = $database->connect();
$student = new Student($db);

$method = $_SERVER['REQUEST_METHOD'];
$allowed_relationships = ['أب', 'أم', 'ولي أمر آخر'];

if ($method === 'POST') {

    $data = json_decode(file_get_contents("php://input"));

    if (empty($data->student_id) || empty($data->parent_id)) {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء تحديد الطالب وولي الأمر"]);
        exit();
    }

    $relationship = $data->relationship ?? 'ولي أمر آخر';

    if (!in_array($relationship, $allowed_relationships, true)) {
        http_response_code(400);
        echo json_encode(["message" => "صلة القرابة غير صحيحة"]);
        exit();
    }

    if (!$student->belongsToSchool(
        $data->student_id,
        $current_user->school_id
    )) {
        http_response_code(404);
        echo json_encode(["message" => "الطالب غير موجود بهذه المدرسة"]);
        exit();
    }

    if (!$student->isParentInSchool(
        $data->parent_id,
        $current_user->school_id
    )) {
        http_response_code(404);
        echo json_encode(["message" => "ولي الأمر غير موجود بهذه المدرسة"]);
        exit();
    }

    if ($student->isLinked($data->student_id, $data->parent_id)) {
        http_response_code(409);
        echo json_encode(["message" => "ولي الأمر مرتبط بهذا الطالب مسبقًا"]);
        exit();
    }

    $is_primary = !empty($data->is_primary_contact);

    if ($student->linkGuardian(
        $data->student_id,
        $data->parent_id,
        $relationship,
        $is_primary
    )) {
        http_response_code(201);
        echo json_encode(["message" => "تم ربط ولي الأمر بالطالب بنجاح"]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "حدث خطأ أثناء الربط"]);
    }

} elseif ($method === 'GET') {

    if (empty($_GET['student_id'])) {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء تحديد student_id"]);
        exit();
    }

    if (!$student->belongsToSchool(
        $_GET['student_id'],
        $current_user->school_id
    )) {
        http_response_code(404);
        echo json_encode(["message" => "الطالب غير موجود بهذه المدرسة"]);
        exit();
    }

    $query = "SELECT
                  u.id,
                  u.full_name,
                  u.email,
                  u.phone,
                  sg.relationship,
                  sg.is_primary_contact
              FROM StudentGuardians sg
              JOIN Users u ON u.id = sg.parent_id
              WHERE sg.student_id = :student_id";

    $stmt = $db->prepare($query);
    $stmt->bindParam(":student_id", $_GET['student_id']);
    $stmt->execute();

    http_response_code(200);
    echo json_encode([
        "guardians" => $stmt->fetchAll(PDO::FETCH_ASSOC)
    ]);

} elseif ($method === 'DELETE') {

    if (empty($_GET['student_id']) || empty($_GET['parent_id'])) {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء تحديد الطالب وولي الأمر"]);
        exit();
    }

    if (!$student->belongsToSchool(
        $_GET['student_id'],
        $current_user->school_id
    )) {
        http_response_code(404);
        echo json_encode(["message" => "الطالب غير موجود بهذه المدرسة"]);
        exit();
    }

    if (!$student->isLinked(
        $_GET['student_id'],
        $_GET['parent_id']
    )) {
        http_response_code(404);
        echo json_encode(["message" => "هذا الربط غير موجود"]);
        exit();
    }

    if ($student->unlinkGuardian(
        $_GET['student_id'],
        $_GET['parent_id']
    )) {
        http_response_code(200);
        echo json_encode(["message" => "تمت إزالة ربط ولي الأمر"]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "حدث خطأ أثناء إزالة الربط"]);
    }

} else {

    http_response_code(405);
    echo json_encode(["message" => "الطريقة غير مدعومة"]);

}
