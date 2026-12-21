<?php

class DashboardModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function summary(string $month): array
    {
        $actual = $this->scalar('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_month = ?', [$month]);
        $potential = $this->scalar(
            'SELECT COALESCE(SUM(sg.lesson_price), 0)
             FROM student_groups sg
             INNER JOIN students s ON s.id = sg.student_id
             WHERE s.status = "active"'
        );
        $students = $this->scalar('SELECT COUNT(*) FROM students WHERE status = "active"');
        $teachers = $this->scalar('SELECT COUNT(*) FROM teachers');

        return [
            'actual' => (float) $actual,
            'potential' => (float) $potential,
            'students' => (int) $students,
            'teachers' => (int) $teachers,
        ];
    }

    public function byTeacher(string $month): array
    {
        $stmt = $this->db->prepare(
            'SELECT t.name, t.subject, COUNT(DISTINCT x.student_id) AS student_count,
                    COALESCE(SUM(CASE WHEN p.payment_month = ? THEN p.amount ELSE 0 END), 0) AS income
             FROM teachers t
             LEFT JOIN (SELECT DISTINCT g.teacher_id, sg.student_id FROM `groups` g JOIN student_groups sg ON sg.group_id = g.id JOIN students s ON s.id = sg.student_id AND s.status = "active") x ON x.teacher_id = t.id
             LEFT JOIN payments p ON p.student_id = x.student_id
             GROUP BY t.id, t.name, t.subject
             ORDER BY income DESC, student_count DESC'
        );
        $stmt->execute([$month]);
        return $stmt->fetchAll();
    }

    public function bySubject(string $month): array
    {
        $stmt = $this->db->prepare(
            'SELECT t.subject, COUNT(DISTINCT x.student_id) AS student_count,
                    COALESCE(SUM(CASE WHEN p.payment_month = ? THEN p.amount ELSE 0 END), 0) AS income
             FROM teachers t
             LEFT JOIN (SELECT DISTINCT t2.subject, sg.student_id FROM teachers t2 JOIN `groups` g ON g.teacher_id = t2.id JOIN student_groups sg ON sg.group_id = g.id JOIN students s ON s.id = sg.student_id AND s.status = "active") x ON x.subject = t.subject
             LEFT JOIN payments p ON p.student_id = x.student_id
             GROUP BY t.subject
             ORDER BY income DESC, student_count DESC'
        );
        $stmt->execute([$month]);
        return $stmt->fetchAll();
    }

    /**
     * აბრუნებს სტუდენტებს, რომლებსაც დაუმთავრდათ გადახდილი სესიები (ბალანსი <= 0)
     */
    public function getPendingPayments(): array
    {
        $sql = "SELECT s.id, s.full_name, g.id AS group_id, g.group_name, t.name AS teacher_name,
                s.sessions_count AS total_attended,
                COALESCE(g.session_limit, 8) AS total_purchased
                FROM students s
                LEFT JOIN student_groups sg ON sg.student_id = s.id
                LEFT JOIN `groups` g ON g.id = sg.group_id
                LEFT JOIN teachers t ON t.id = g.teacher_id
                WHERE s.status = 'active' AND s.sessions_count >= COALESCE(g.session_limit, 8)
                ORDER BY s.sessions_count DESC";
        
        return $this->db->query($sql)->fetchAll();
    }

    private function scalar(string $sql, array $params = []): mixed
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }
}
