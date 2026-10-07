<?php
/**
 * API: ربط الطالب بولي الأمر
 * POST → ربط طالب موجود بولي أمر موجود (الإدارة بس)
 * GET  → عرض كل أولياء أمور طالب معين (?student_id=X)
 * الرابط: /wasla/api/student_guardians.php
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../config/database.php';
require_once '../models/Student.php';
require_once '../middleware/auth_middleware.php';

$current_user = verifyToken();

$database = new Database();
$db = $database->connect();
$student = new Student($db);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    // ربط طالب بولي أمر → بس الإدارة
    verifyRole($current_user, ['admin']);

    $data = json_decode(file_get_contents("php://input"));

    if (empty($data->student_id) || empty($data->parent_id)) {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء تحديد الطالب وولي الأمر"]);
        exit();
    }

    $relationship = $data->relationship ?? 'ولي أمر آخر';
    $is_primary = $data->is_primary_contact ?? false;

    if ($student->linkGuardian($data->student_id, $data->parent_id, $relationship, $is_primary)) {
        http_response_code(201);
        echo json_encode(["message" => "تم ربط ولي الأمر بالطالب بنجاح"]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "حدث خطأ أثناء الربط، تأكدي من صحة الأرقام المدخلة"]);
    }

} elseif ($method === 'GET') {
    // عرض أولياء أمور طالب معين
    if (empty($_GET['student_id'])) {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء تحديد student_id"]);
        exit();
    }

    $query = "SELECT u.id, u.full_name, u.email, u.phone, sg.relationship, sg.is_primary_contact
              FROM StudentGuardians sg
              JOIN Users u ON u.id = sg.parent_id
              WHERE sg.student_id = :student_id";

    $stmt = $db->prepare($query);
    $stmt->bindParam(":student_id", $_GET['student_id']);
    $stmt->execute();

    $guardians = $stmt->fetchAll(PDO::FETCH_ASSOC);

    http_response_code(200);
    echo json_encode(["guardians" => $guardians]);

} else {
    http_response_code(405);
    echo json_encode(["message" => "الطريقة غير مدعومة"]);
}
