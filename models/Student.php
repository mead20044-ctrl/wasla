
<?php
/**
 * نموذج الطلاب (Student)
 * يتعامل مع جدول Students وجدول الربط StudentGuardians
 */

class Student
{
    private $conn;
    private $table = "Students";

    public $id;
    public $school_id;
    public $class_id;
    public $full_name;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    /**
     * إنشاء طالب جديد
     */
    public function create()
    {
        $query = "INSERT INTO " . $this->table . " (school_id, class_id, full_name)
                  VALUES (:school_id, :class_id, :full_name)";

        $stmt = $this->conn->prepare($query);

        $this->full_name = htmlspecialchars(strip_tags($this->full_name));

        $stmt->bindParam(":school_id", $this->school_id);
        $stmt->bindParam(":class_id", $this->class_id);
        $stmt->bindParam(":full_name", $this->full_name);

        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }

        return false;
    }

    /**
     * ربط الطالب بولي أمر (يدعم أكثر من ولي أمر لنفس الطالب)
     */
    public function linkGuardian($student_id, $parent_id, $relationship, $is_primary_contact)
    {
        $query = "INSERT INTO StudentGuardians
                  (student_id, parent_id, relationship, is_primary_contact)
                  VALUES (:student_id, :parent_id, :relationship, :is_primary_contact)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":student_id", $student_id);
        $stmt->bindParam(":parent_id", $parent_id);
        $stmt->bindParam(":relationship", $relationship);
        $stmt->bindParam(":is_primary_contact", $is_primary_contact, PDO::PARAM_BOOL);

        return $stmt->execute();
    }

    /**
     * جلب كل الطلاب بفصل معين
     */
    public function getAllByClass($class_id)
    {
        $query = "SELECT id, school_id, class_id, full_name FROM " . $this->table . "
                  WHERE class_id = :class_id
                  ORDER BY full_name ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":class_id", $class_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * جلب كل الطلاب الخاصين بولي أمر معين (لأي عدد من الأبناء)
     */
    public function getAllByParent($parent_id)
    {
        $query = "SELECT s.id, s.full_name, s.class_id, c.name AS class_name
                  FROM " . $this->table . " s
                  JOIN StudentGuardians sg ON sg.student_id = s.id
                  LEFT JOIN Classes c ON c.id = s.class_id
                  WHERE sg.parent_id = :parent_id
                  ORDER BY s.full_name ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":parent_id", $parent_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * كل طلاب المدرسة مع أولياء أمورهم (للإدارة)
     */
    public function getAllBySchoolWithGuardians($school_id)
    {
        $query = "SELECT s.id, s.full_name, s.class_id, c.name AS class_name
                  FROM " . $this->table . " s
                  LEFT JOIN Classes c ON c.id = s.class_id
                  WHERE s.school_id = :school_id
                  ORDER BY s.full_name ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":school_id", $school_id);
        $stmt->execute();

        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $guardians_query = "SELECT sg.student_id, u.id AS parent_id, u.full_name, sg.relationship
                            FROM StudentGuardians sg
                            JOIN Users u ON u.id = sg.parent_id
                            JOIN Students s ON s.id = sg.student_id
                            WHERE s.school_id = :school_id
                            ORDER BY u.full_name ASC";

        $guardians_stmt = $this->conn->prepare($guardians_query);
        $guardians_stmt->bindParam(":school_id", $school_id);
        $guardians_stmt->execute();

        $by_student = [];

        foreach ($guardians_stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $by_student[$row['student_id']][] = [
                "parent_id" => $row['parent_id'],
                "full_name" => $row['full_name'],
                "relationship" => $row['relationship']
            ];
        }

        foreach ($students as &$student) {
            $student['guardians'] = $by_student[$student['id']] ?? [];
        }

        unset($student);

        return $students;
    }

    /**
     * هل الفصل تابع لهذه المدرسة؟
     */
    public function classBelongsToSchool($class_id, $school_id)
    {
        $query = "SELECT id FROM Classes
                  WHERE id = :id AND school_id = :school_id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $class_id);
        $stmt->bindParam(":school_id", $school_id);
        $stmt->execute();

        return (bool) $stmt->fetch();
    }

    /**
     * هل الطالب تابع لهذه المدرسة؟
     */
    public function belongsToSchool($student_id, $school_id)
    {
        $query = "SELECT id FROM " . $this->table . "
                  WHERE id = :id AND school_id = :school_id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $student_id);
        $stmt->bindParam(":school_id", $school_id);
        $stmt->execute();

        return (bool) $stmt->fetch();
    }

    /**
     * هل هذا المستخدم موجود، ودوره ولي أمر، وبنفس المدرسة؟
     */
    public function isParentInSchool($parent_id, $school_id)
    {
        $query = "SELECT id FROM Users
                  WHERE id = :id AND role = 'parent' AND school_id = :school_id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $parent_id);
        $stmt->bindParam(":school_id", $school_id);
        $stmt->execute();

        return (bool) $stmt->fetch();
    }

    /**
     * هل ولي الأمر مربوط بالطالب أصلاً؟
     */
    public function isLinked($student_id, $parent_id)
    {
        $query = "SELECT id FROM StudentGuardians
                  WHERE student_id = :student_id AND parent_id = :parent_id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":student_id", $student_id);
        $stmt->bindParam(":parent_id", $parent_id);
        $stmt->execute();

        return (bool) $stmt->fetch();
    }

    /**
     * إزالة ربط ولي أمر بطالب
     */
    public function unlinkGuardian($student_id, $parent_id)
    {
        $query = "DELETE FROM StudentGuardians
                  WHERE student_id = :student_id AND parent_id = :parent_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":student_id", $student_id);
        $stmt->bindParam(":parent_id", $parent_id);

        return $stmt->execute();
    }
}
