<?php
/**
 * نموذج المحادثات (Conversation)
 * يتعامل مع جدول Conversations
 * كل محادثة تكون بين شخصين (معلمة/إدارة + ولي أمر) بخصوص طالب معين
 */

class Conversation
{
    private $conn;
    private $table = "Conversations";

    public $id;
    public $student_id;
    public $participant_1_id;
    public $participant_2_id;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    /**
     * إنشاء محادثة جديدة
     * نرتب الطرفين دائمًا (الأصغر أول) عشان ما تتكرر نفس المحادثة بترتيب مختلف
     */
    public function create()
    {
        $p1 = min($this->participant_1_id, $this->participant_2_id);
        $p2 = max($this->participant_1_id, $this->participant_2_id);

        $query = "INSERT INTO " . $this->table . " (student_id, participant_1_id, participant_2_id)
                  VALUES (:student_id, :p1, :p2)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":student_id", $this->student_id);
        $stmt->bindParam(":p1", $p1);
        $stmt->bindParam(":p2", $p2);

        if ($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    /**
     * نبحث هل فيه محادثة موجودة أصلاً بين نفس الطرفين بخصوص نفس الطالب
     */
    public function findExisting($student_id, $user_a, $user_b)
    {
        $p1 = min($user_a, $user_b);
        $p2 = max($user_a, $user_b);

        $query = "SELECT id FROM " . $this->table . "
                  WHERE student_id = :student_id
                  AND participant_1_id = :p1 AND participant_2_id = :p2
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":student_id", $student_id);
        $stmt->bindParam(":p1", $p1);
        $stmt->bindParam(":p2", $p2);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * جلب بيانات محادثة برقمها
     */
    public function getById($id)
    {
        $query = "SELECT id, student_id, participant_1_id, participant_2_id
                  FROM " . $this->table . " WHERE id = :id LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * هل هذا المستخدم طرف بالمحادثة؟ (حماية: ما أحد يقرأ محادثة مو له)
     */
    public function isParticipant($conversation, $user_id)
    {
        return $conversation['participant_1_id'] == $user_id
            || $conversation['participant_2_id'] == $user_id;
    }

    /**
     * نجيب الطرف الثاني بالمحادثة
     */
    public function getOtherParticipantId($conversation, $user_id)
    {
        return $conversation['participant_1_id'] == $user_id
            ? $conversation['participant_2_id']
            : $conversation['participant_1_id'];
    }

    /**
     * هل هذا ولي الأمر مسجل فعلاً كولي أمر لهذا الطالب؟
     */
    public function isGuardianOfStudent($parent_id, $student_id)
    {
        $query = "SELECT id FROM StudentGuardians
                  WHERE parent_id = :parent_id AND student_id = :student_id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":parent_id", $parent_id);
        $stmt->bindParam(":student_id", $student_id);
        $stmt->execute();

        return (bool) $stmt->fetch();
    }

    /**
     * رقم مدرسة الطالب (للتأكد إن المعلمة/الإدارة من نفس مدرسته)
     */
    public function getStudentSchoolId($student_id)
    {
        $query = "SELECT school_id FROM Students WHERE id = :id LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $student_id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row['school_id'] : false;
    }

    /**
     * قائمة محادثات المستخدم، مع آخر رسالة وعدد الرسائل غير المقروءة
     */
    public function getAllByUser($user_id)
    {
        $query = "SELECT c.id, c.student_id, st.full_name AS student_name,
                         u.id AS other_user_id, u.full_name AS other_user_name, u.role AS other_user_role,
                         (SELECT m.content FROM Messages m
                          WHERE m.conversation_id = c.id
                          ORDER BY m.created_at DESC, m.id DESC LIMIT 1) AS last_message,
                         (SELECT m.created_at FROM Messages m
                          WHERE m.conversation_id = c.id
                          ORDER BY m.created_at DESC, m.id DESC LIMIT 1) AS last_message_at,
                         (SELECT COUNT(*) FROM Messages m
                          WHERE m.conversation_id = c.id
                          AND m.sender_id != :u3 AND m.is_read = 0) AS unread_count
                  FROM " . $this->table . " c
                  JOIN Students st ON st.id = c.student_id
                  JOIN Users u ON u.id = IF(c.participant_1_id = :u1, c.participant_2_id, c.participant_1_id)
                  WHERE c.participant_1_id = :u2 OR c.participant_2_id = :u4
                  ORDER BY last_message_at DESC, c.id DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute([
            ":u1" => $user_id,
            ":u2" => $user_id,
            ":u3" => $user_id,
            ":u4" => $user_id
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
