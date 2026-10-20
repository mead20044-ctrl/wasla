<?php
/**
 * API: الطلاب
 * POST → إضافة طالب جديد وربطه بولي أمر/أكثر (الإدارة بس)
 * GET  → عرض الطلاب
 *        - ولي الأمر: أبناؤه تلقائيًا
 *        - الإدارة: كل طلاب المدرسة مع أولياء أمورهم (أو ?class_id=X لفصل معين)
 *        - المعلم: يحتاج ?class_id=X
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
$allowed_relationships = ['أب', 'أم', 'ولي أمر آخر'];

if ($method === 'POST') {
    verifyRole($current_user, ['admin']);

    if (empty($current_user->school_id)) {
        http_response_code(400);
        echo json_encode(["message" => "حساب الإدارة غير مرتبط بمدرسة"]);
        exit();
    }

    $data = json_decode(file_get_contents("php://input"));

    if (empty($data->full_name) || empty($data->class_id)) {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء إدخال اسم الطالب والفصل"]);
        exit();
    }

    if (!$student->classBelongsToSchool($data->class_id, $current_user->school_id)) {
        http_response_code(400);
        echo json_encode(["message" => "الفصل غير موجود بهذه المدرسة"]);
        exit();
    }

    // نتحقق من أولياء الأمور كلهم قبل ما ننشئ الطالب
    $guardians = [];

    if (!empty($data->guardians) && is_array($data->guardians)) {
        $seen = [];

        foreach ($data->guardians as $guardian) {
            $parent_id = $guardian->parent_id ?? null;
            $relationship = $guardian->relationship ?? 'ولي أمر آخر';

            if (empty($parent_id) || !$student->isParentInSchool($parent_id, $current_user->school_id)) {
                http_response_code(400);
                echo json_encode(["message" => "ولي الأمر غير موجود بهذه المدرسة"]);
                exit();
            }

            if (!in_array($relationship, $allowed_relationships)) {
                http_response_code(400);
                echo json_encode(["message" => "صلة القرابة غير صحيحة"]);
                exit();
            }

            if (in_array($parent_id, $seen)) {
                http_response_code(400);
                echo json_encode(["message" => "لا يمكن ربط نفس ولي الأمر مرتين"]);
                exit();
            }

            $seen[] = $parent_id;
            $guardians[] = [
                "parent_id" => $parent_id,
                "relationship" => $relationship,
                "is_primary" => !empty($guardian->is_primary_contact)
            ];
        }
    }

    $student->full_name = $data->full_name;
    $student->class_id = $data->class_id;
    $student->school_id = $current_user->school_id;

    if (!$student->create()) {
        http_response_code(500);
        echo json_encode(["message" => "حدث خطأ أثناء إضافة الطالب"]);
        exit();
    }

    foreach ($guardians as $guardian) {
        $student->linkGuardian(
            $student->id,
            $guardian['parent_id'],
            $guardian['relationship'],
            $guardian['is_primary']
        );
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
        $students = $student->getAllByParent($current_user->id);

    } elseif (!empty($_GET['class_id'])) {
        if (!$student->classBelongsToSchool($_GET['class_id'], $current_user->school_id)) {
            http_response_code(403);
            echo json_encode(["message" => "ليس لديك صلاحية على هذا الفصل"]);
            exit();
        }
        $students = $student->getAllByClass($_GET['class_id']);

    } elseif ($current_user->role === 'admin') {
        $students = $student->getAllBySchoolWithGuardians($current_user->school_id);

    } else {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء تحديد class_id"]);
        exit();
    }

    http_response_code(200);
    echo json_encode(["students" => $students]);

} else {
    http_response_code(405);
    echo json_encode(["message" => "الطريقة غير مدعومة"]);
}