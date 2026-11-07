<?php
/**
 * نموذج ربط المعلم بالفصل والمادة (TeacherSubject)
 * يتعامل مع جدول TeacherSubjects بقاعدة البيانات
 */

class TeacherSubject
{
    private $conn;
    private $table = "TeacherSubjects";

    public function __construct($db)
    {
        $this->conn = $db;
    }

    /**
     * إضافة ارتباط جديد: المعلم يدرّس هذي المادة بهذا الفصل
     */
    public function create($teacher_id, $class_id, $subject_id)
    {
        $query = "INSERT INTO " . $this->table . " (teacher_id, class_id, subject_id)
                  VALUES (:teacher_id, :class_id, :subject_id)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":teacher_id", $teacher_id);
        $stmt->bindParam(":class_id", $class_id);
        $stmt->bindParam(":subject_id", $subject_id);

        return $stmt->execute();
    }

    /**
     * حذف ارتباط (بشرط إن المعلم من نفس المدرسة)
     * يرجع عدد الصفوف المحذوفة (0 يعني ما لقى الارتباط)
     */
    public function delete($id, $school_id)
    {
        $query = "DELETE ts FROM " . $this->table . " ts
                  JOIN Users u ON u.id = ts.teacher_id
                  WHERE ts.id = :id AND u.school_id = :school_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->bindParam(":school_id", $school_id);
        $stmt->execute();

        return $stmt->rowCount();
    }

    /**
     * كل ارتباطات مدرسة (أو معلم معين) مع الأسماء
     */
    public function getAllBySchool($school_id, $teacher_id = null)
    {
        $query = "SELECT ts.id, ts.teacher_id, u.full_name AS teacher_name,
                         ts.class_id, c.name AS class_name,
                         ts.subject_id, s.name AS subject_name
                  FROM " . $this->table . " ts
                  JOIN Users u ON u.id = ts.teacher_id
                  JOIN Classes c ON c.id = ts.class_id
                  JOIN Subjects s ON s.id = ts.subject_id
                  WHERE u.school_id = :school_id";

        if ($teacher_id !== null) {
            $query .= " AND ts.teacher_id = :teacher_id";
        }

        $query .= " ORDER BY u.full_name ASC, c.name ASC, s.name ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":school_id", $school_id);

        if ($teacher_id !== null) {
            $stmt->bindParam(":teacher_id", $teacher_id);
        }

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * هل هذا الارتباط موجود أصلاً؟
     */
    public function exists($teacher_id, $class_id, $subject_id)
    {
        $query = "SELECT id FROM " . $this->table . "
                  WHERE teacher_id = :teacher_id
                  AND class_id = :class_id
                  AND subject_id = :subject_id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":teacher_id", $teacher_id);
        $stmt->bindParam(":class_id", $class_id);
        $stmt->bindParam(":subject_id", $subject_id);
        $stmt->execute();

        return (bool) $stmt->fetch();
    }

    /**
     * هل هذا المستخدم معلم بهذي المدرسة؟
     */
    public function teacherInSchool($teacher_id, $school_id)
    {
        $query = "SELECT id FROM Users
                  WHERE id = :id AND role = 'teacher' AND school_id = :school_id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $teacher_id);
        $stmt->bindParam(":school_id", $school_id);
        $stmt->execute();

        return (bool) $stmt->fetch();
    }

    /**
     * هل الفصل تابع لهذي المدرسة؟
     */
    public function classInSchool($class_id, $school_id)
    {
        $query = "SELECT id FROM Classes WHERE id = :id AND school_id = :school_id LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $class_id);
        $stmt->bindParam(":school_id", $school_id);
        $stmt->execute();

        return (bool) $stmt->fetch();
    }

    /**
     * هل المادة تابعة لهذي المدرسة؟
     */
    public function subjectInSchool($subject_id, $school_id)
    {
        $query = "SELECT id FROM Subjects WHERE id = :id AND school_id = :school_id LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $subject_id);
        $stmt->bindParam(":school_id", $school_id);
        $stmt->execute();

        return (bool) $stmt->fetch();
    }
}