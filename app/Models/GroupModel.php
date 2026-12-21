<?php

class GroupModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function all(): array
    {
        return $this->db->query(
            'SELECT g.*, t.name AS teacher_name, t.subject
             FROM `groups` g
             LEFT JOIN teachers t ON t.id = g.teacher_id
             ORDER BY g.created_at DESC'
        )->fetchAll();
    }

    public function forCurrentUser(): array
    {
        if (($_SESSION['user_role'] ?? '') === 'teacher') {
            $stmt = $this->db->prepare(
                'SELECT g.*, t.name AS teacher_name, t.subject
                 FROM `groups` g
                 INNER JOIN teachers t ON t.id = g.teacher_id
                 WHERE t.user_id = ?
                 ORDER BY g.group_name'
            );
            $stmt->execute([$_SESSION['user_id']]);
            return $stmt->fetchAll();
        }

        return $this->all();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT g.*, t.name AS teacher_name, t.subject 
             FROM `groups` g 
             LEFT JOIN teachers t ON t.id = g.teacher_id 
             WHERE g.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function attendanceHistory(int $groupId, string $month): array
    {
        $stmt = $this->db->prepare(
            'SELECT a.lesson_date, s.id AS student_id, s.full_name, a.is_present
             FROM attendance a
             JOIN students s ON s.id = a.student_id
             WHERE a.group_id = ? AND a.lesson_date LIKE ?
             ORDER BY a.lesson_date DESC, s.full_name ASC'
        );
        $stmt->execute([$groupId, $month . '%']);
        return $stmt->fetchAll();
    }

    public function paymentHistory(int $groupId, string $month): array
    {
        $stmt = $this->db->prepare(
            'SELECT s.id AS student_id, s.full_name, p.amount, p.payment_date
             FROM student_groups sg
             JOIN students s ON s.id = sg.student_id
             LEFT JOIN payments p ON p.student_id = s.id AND p.payment_month = ?
             WHERE sg.group_id = ? AND s.status = "active"
             ORDER BY s.full_name'
        );
        $stmt->execute([$month, $groupId]);
        return $stmt->fetchAll();
    }

    public function hasStudent(int $studentId, int $groupId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM student_groups WHERE student_id = ? AND group_id = ?');
        $stmt->execute([$studentId, $groupId]);
        return (bool) $stmt->fetchColumn();
    }

    public function create(array $data): void
    {
        $stmt = $this->db->prepare('INSERT INTO `groups` (group_name, teacher_id) VALUES (?, ?)');
        $stmt->execute([$data['group_name'], $data['teacher_id']]);
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->db->prepare('UPDATE `groups` SET group_name = ?, teacher_id = ? WHERE id = ?');
        $stmt->execute([$data['group_name'], $data['teacher_id'], $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM `groups` WHERE id = ?');
        $stmt->execute([$id]);
    }

    public function isAllowedForCurrentTeacher(int $groupId): bool
    {
        if (($_SESSION['user_role'] ?? '') === 'admin') {
            return true;
        }

        $stmt = $this->db->prepare(
            'SELECT g.id FROM `groups` g
             INNER JOIN teachers t ON t.id = g.teacher_id
             WHERE g.id = ? AND t.user_id = ?'
        );
        $stmt->execute([$groupId, $_SESSION['user_id'] ?? 0]);
        return (bool) $stmt->fetch();
    }
}
