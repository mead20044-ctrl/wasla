<?php
/**
 * فحوصات الصلاحيات المشتركة بين الـ APIs
 * - الفصل والمادة لازم يكونون من مدرسة المستخدم
 * - المعلم لا ينشر إلا بفصوله ومواده المسندة له
 */

require_once __DIR__ . '/../models/TeacherSubject.php';

function denyAccess($code, $message)
{
    http_response_code($code);
    echo json_encode(["message" => $message]);
    exit();
}

/**
 * هل هذا المعلم يدرّس بهذا الفصل (أي مادة)؟
 */
function teacherHasClass($db, $teacher_id, $class_id)
{
    $query = "SELECT id FROM TeacherSubjects
              WHERE teacher_id = :teacher_id AND class_id = :class_id
              LIMIT 1";

    $stmt = $db->prepare($query);
    $stmt->bindParam(":teacher_id", $teacher_id);
    $stmt->bindParam(":class_id", $class_id);
    $stmt->execute();

    return (bool) $stmt->fetch();
}

/**
 * صلاحية التعامل مع فصل (قراءة أو نشر)
 * الإدارة: أي فصل بمدرستها. المعلم: فصوله المسندة له فقط.
 */
function verifyClassAccess($db, $user, $class_id)
{
    $teaching = new TeacherSubject($db);

    if (!$teaching->classInSchool($class_id, $user->school_id)) {
        denyAccess(404, "الفصل غير موجود بهذه المدرسة");
    }

    if ($user->role === 'teacher' && !teacherHasClass($db, $user->id, $class_id)) {
        denyAccess(403, "هذا الفصل غير مسند إليك");
    }
}

/**
 * صلاحية النشر بفصل ومادة
 * $subject_required: true للواجب والاختبار، false للإعلان (المادة اختيارية)
 */
function verifyPublishAccess($db, $user, $class_id, $subject_id, $subject_required)
{
    verifyClassAccess($db, $user, $class_id);

    if ($subject_required && empty($subject_id)) {
        denyAccess(400, "الرجاء تحديد المادة");
    }

    if (!empty($subject_id)) {
        $teaching = new TeacherSubject($db);

        if (!$teaching->subjectInSchool($subject_id, $user->school_id)) {
            denyAccess(404, "المادة غير موجودة بهذه المدرسة");
        }

        if ($user->role === 'teacher' && !$teaching->exists($user->id, $class_id, $subject_id)) {
            denyAccess(403, "هذه المادة غير مسندة إليك بهذا الفصل");
        }
    }
}