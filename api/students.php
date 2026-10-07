<?php
/**
 * API: الطلاب
 * POST → إضافة طالب جديد وربطه بولي أمر/أكثر (الإدارة بس)
 * GET  → عرض الطلاب
 *        - لو المستخدم admin/teacher: يحتاج ?class_id=X بعرض كل طلاب الفصل
 *        - لو المستخدم parent: يرجع تلقائيًا كل أبنائه
 * الرابط: /wasla/api/students.php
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
    // إضافة طالب جديد → بس الإدارة
    verifyRole($current_user, ['admin']);

    $data = json_decode(file_get_contents("php://input"));

    if (empty($data->full_name) || empty($data->class_id)) {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء إدخال اسم الطالب والفصل"]);
        exit();
    }

    $student->full_name = $data->full_name;
    $student->class_id = $data->class_id;
    $student->school_id = $current_user->school_id;

    if (!$student->create()) {
        http_response_code(500);
        echo json_encode(["message" => "حدث خطأ أثناء إضافة الطالب"]);
        exit();
    }

    // لو تم إرسال قائمة أولياء أمور، نربطهم بالطالب مباشرة
    // مثال: "guardians": [{"parent_id": 5, "relationship": "أب", "is_primary_contact": true}]
    if (!empty($data->guardians) && is_array($data->guardians)) {
        foreach ($data->guardians as $guardian) {
            $relationship = $guardian->relationship ?? 'ولي أمر آخر';
            $is_primary = $guardian->is_primary_contact ?? false;
            $student->linkGuardian($student->id, $guardian->parent_id, $relationship, $is_primary);
        }
    }

    http_response_code(201);
    echo json_encode([
        "message" => "تم إضافة الطالب بنجاح",
        "student" => [
            "id" => $student->id,
            "full_name" => $student->full_name,
            "class_id" => $student->class_id
        ]
    ]);

} elseif ($method === 'GET') {

    if ($current_user->role === 'parent') {
        // ولي الأمر يشوف أبناءه تلقائيًا بدون ما يحدد فصل
        $students = $student->getAllByParent($current_user->id);
    } else {
        // الإدارة/المعلمة يحددون فصل معين
        if (empty($_GET['class_id'])) {
            http_response_code(400);
            echo json_encode(["message" => "الرجاء تحديد class_id"]);
            exit();
        }
        $students = $student->getAllByClass($_GET['class_id']);
    }

    http_response_code(200);
    echo json_encode(["students" => $students]);

} else {
    http_response_code(405);
    echo json_encode(["message" => "الطريقة غير مدعومة"]);
}
