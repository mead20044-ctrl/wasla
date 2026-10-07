<?php
/**
 * API: المحادثات
 * POST → بدء محادثة جديدة بخصوص طالب معين (أي طرف يقدر يبدأ)
 *        Body: { "student_id": 2, "other_user_id": 3 }
 * GET  → عرض كل محادثات المستخدم الحالي
 * الرابط: /wasla/api/conversations.php
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../config/database.php';
require_once '../models/User.php';
require_once '../models/Conversation.php';
require_once '../middleware/auth_middleware.php';

$current_user = verifyToken();

$database = new Database();
$db = $database->connect();
$conversation = new Conversation($db);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $data = json_decode(file_get_contents("php://input"));

    if (empty($data->student_id) || empty($data->other_user_id)) {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء تحديد الطالب والطرف الآخر"]);
        exit();
    }

    $userModel = new User($db);
    $other = $userModel->findById($data->other_user_id);

    if (!$other) {
        http_response_code(404);
        echo json_encode(["message" => "المستخدم غير موجود"]);
        exit();
    }

    // المحادثة لازم تكون بين (ولي أمر) و(معلمة أو إدارة)
    if ($current_user->role === 'parent') {
        if (!in_array($other['role'], ['teacher', 'admin'])) {
            http_response_code(400);
            echo json_encode(["message" => "ولي الأمر يقدر يراسل المعلمة أو الإدارة فقط"]);
            exit();
        }
        $parent_id = $current_user->id;
        $staff_school_id = $other['school_id'];

    } elseif (in_array($current_user->role, ['teacher', 'admin'])) {
        if ($other['role'] !== 'parent') {
            http_response_code(400);
            echo json_encode(["message" => "المعلمة والإدارة تراسل أولياء الأمور فقط"]);
            exit();
        }
        $parent_id = $other['id'];
        $staff_school_id = $current_user->school_id;

    } else {
        http_response_code(403);
        echo json_encode(["message" => "غير مسموح"]);
        exit();
    }

    // نتأكد إن الطالب موجود، وإن المعلمة/الإدارة من نفس مدرسته
    $student_school_id = $conversation->getStudentSchoolId($data->student_id);
    if ($student_school_id === false) {
        http_response_code(404);
        echo json_encode(["message" => "الطالب غير موجود"]);
        exit();
    }
    if ($staff_school_id != $student_school_id) {
        http_response_code(403);
        echo json_encode(["message" => "ليس لديك صلاحية للمراسلة بخصوص هذا الطالب"]);
        exit();
    }

    // نتأكد إن ولي الأمر فعلاً مرتبط بهذا الطالب
    if (!$conversation->isGuardianOfStudent($parent_id, $data->student_id)) {
        http_response_code(403);
        echo json_encode(["message" => "ولي الأمر غير مرتبط بهذا الطالب"]);
        exit();
    }

    // لو فيه محادثة موجودة أصلاً، نرجعها بدل ما ننشئ نسخة مكررة
    $existing = $conversation->findExisting($data->student_id, $current_user->id, $data->other_user_id);
    if ($existing) {
        http_response_code(200);
        echo json_encode([
            "message" => "المحادثة موجودة مسبقًا",
            "conversation" => ["id" => $existing['id']]
        ]);
        exit();
    }

    $conversation->student_id = $data->student_id;
    $conversation->participant_1_id = $current_user->id;
    $conversation->participant_2_id = $data->other_user_id;

    if ($conversation->create()) {
        http_response_code(201);
        echo json_encode([
            "message" => "تم بدء المحادثة بنجاح",
            "conversation" => ["id" => $conversation->id]
        ]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "حدث خطأ أثناء بدء المحادثة"]);
    }

} elseif ($method === 'GET') {
    $conversations = $conversation->getAllByUser($current_user->id);

    http_response_code(200);
    echo json_encode(["conversations" => $conversations]);

} else {
    http_response_code(405);
    echo json_encode(["message" => "الطريقة غير مدعومة"]);
}
