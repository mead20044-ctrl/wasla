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
        $query = "INSERT INTO StudentGuardians (student_id, parent_id, relationship, is_primary_contact)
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
}
