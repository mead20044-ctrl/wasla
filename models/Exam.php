<?php
/**
 * نموذج الاختبارات (Exam)
 * يتعامل مع جدول Exams بقاعدة البيانات
 */

class Exam
{
    private $conn;
    private $table = "Exams";

    public $id;
    public $class_id;
    public $subject_id;
    public $created_by;
    public $title;
    public $exam_date;
    public $exam_time;
    public $scope;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function create()
    {
        $query = "INSERT INTO " . $this->table . "
                  (class_id, subject_id, created_by, title, exam_date, exam_time, scope)
                  VALUES (:class_id, :subject_id, :created_by, :title, :exam_date, :exam_time, :scope)";

        $stmt = $this->conn->prepare($query);

        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->scope = htmlspecialchars(strip_tags($this->scope));

        $stmt->bindParam(":class_id", $this->class_id);
        $stmt->bindParam(":subject_id", $this->subject_id);
        $stmt->bindParam(":created_by", $this->created_by);
        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":exam_date", $this->exam_date);
        $stmt->bindParam(":exam_time", $this->exam_time);
        $stmt->bindParam(":scope", $this->scope);

        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    public function getAllByClass($class_id)
    {
        $query = "SELECT e.id, e.title, e.exam_date, e.exam_time, e.scope, e.created_at,
                         s.name AS subject_name, u.full_name AS created_by_name
                  FROM " . $this->table . " e
                  JOIN Subjects s ON s.id = e.subject_id
                  JOIN Users u ON u.id = e.created_by
                  WHERE e.class_id = :class_id
                  ORDER BY e.exam_date ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":class_id", $class_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllByParent($parent_id)
    {
        $query = "SELECT DISTINCT e.id, e.title, e.exam_date, e.exam_time, e.scope, e.created_at,
                         s.name AS subject_name, u.full_name AS created_by_name,
                         st.full_name AS student_name
                  FROM " . $this->table . " e
                  JOIN Students st ON st.class_id = e.class_id
                  JOIN StudentGuardians sg ON sg.student_id = st.id
                  JOIN Subjects s ON s.id = e.subject_id
                  JOIN Users u ON u.id = e.created_by
                  WHERE sg.parent_id = :parent_id
                  ORDER BY e.exam_date ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":parent_id", $parent_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
