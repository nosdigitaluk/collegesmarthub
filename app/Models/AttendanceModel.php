<?php

class AttendanceModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function existing(int $groupId, string $date): array
    {
        $stmt = $this->db->prepare('SELECT student_id, is_present FROM attendance WHERE group_id = ? AND lesson_date = ?');
        $stmt->execute([$groupId, $date]);
        return array_column($stmt->fetchAll(), 'is_present', 'student_id');
    }

    public function save(int $groupId, string $date, array $studentIds, array $presentIds, int $markedBy): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO attendance (student_id, group_id, lesson_date, is_present, marked_by_user_id)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE is_present = VALUES(is_present), marked_by_user_id = VALUES(marked_by_user_id)'
        );

        $checkStmt = $this->db->prepare(
            'SELECT is_present FROM attendance WHERE student_id = ? AND group_id = ? AND lesson_date = ?'
        );

        $incStmt = $this->db->prepare('UPDATE students SET sessions_count = sessions_count + 1 WHERE id = ?');
        $decStmt = $this->db->prepare('UPDATE students SET sessions_count = GREATEST(0, sessions_count - 1) WHERE id = ?');

        // უზრუნველვყოფთ, რომ საძიებელი მასივი იყოს სუფთა და სტრინგების ტიპის
        $presentIdsArray = array_map('strval', array_values((array)$presentIds));

        foreach ($studentIds as $studentId) {
            $studentIdStr = (string) $studentId;
            // ვამოწმებთ არის თუ არა სტუდენტი მონიშნულთა მასივში
            $isPresent = in_array($studentIdStr, $presentIdsArray) ? 1 : 0;

            // ვიგებთ აქამდე არსებულ დასწრების სტატუსს
            $checkStmt->execute([(int) $studentId, $groupId, $date]);
            $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);

            // ვინახავთ დასწრებას
            $stmt->execute([(int) $studentId, $groupId, $date, $isPresent, $markedBy]);

            // ვაახლებთ სესიების რაოდენობას
            if ($existing === false) {
                if ($isPresent === 1) {
                    $incStmt->execute([(int) $studentId]);
                }
            } else {
                $existingPresent = (int)$existing['is_present'];
                if ($existingPresent === 0 && $isPresent === 1) {
                    $incStmt->execute([(int) $studentId]);
                } elseif ($existingPresent === 1 && $isPresent === 0) {
                    $decStmt->execute([(int) $studentId]);
                }
            }
        }
    }
}
