<?php

class StudentModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function all(?string $search = null, ?int $groupId = null): array
    {
        $sql = 'SELECT s.* FROM students s';
        
        $where = [];
        $params = [];

        if ($search) {
            $where[] = '(s.personal_id LIKE ? OR s.full_name LIKE ? OR s.phone LIKE ? OR s.email LIKE ?)';
            $term = "%$search%";
            array_push($params, $term, $term, $term, $term);
        }

        if ($groupId) {
            $where[] = 'EXISTS (SELECT 1 FROM student_groups sg WHERE sg.student_id = s.id AND sg.group_id = ?)';
            $params[] = $groupId;
        }

        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY s.created_at DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $students = $stmt->fetchAll();
        $this->attachCourseSummaries($students, true);
        return $students;
    }

    public function byGroup(int $groupId): array
    {
        $stmt = $this->db->prepare('SELECT s.* FROM students s JOIN student_groups sg ON sg.student_id = s.id WHERE sg.group_id = ? AND s.status = "active" ORDER BY s.full_name');
        $stmt->execute([$groupId]);
        return $stmt->fetchAll();
    }

    /**
     * აბრუნებს აქტიურ მოსწავლეებს ჯგუფების მიხედვით დაჯგუფებულს.
     * გამოიყენება ჯგუფების საერთო სიაში მოსწავლეების გამოსაჩენად.
     */
    public function getActiveByGroups(): array
    {
        $students = $this->db->query('SELECT s.id, s.full_name, sg.group_id FROM students s JOIN student_groups sg ON sg.student_id = s.id WHERE s.status = "active" ORDER BY s.full_name')->fetchAll();
        
        $map = [];
        foreach ($students as $student) {
            $groupId = (int)$student['group_id'];
            $map[$groupId][] = $student;
        }
        return $map;
    }

    public function findByPersonalId(string $personalId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM students WHERE personal_id = ?');
        $stmt->execute([$personalId]);
        return $stmt->fetch() ?: null;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT s.* FROM students s WHERE s.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $data): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('INSERT INTO students (personal_id, full_name, phone, email, group_id, status) VALUES (?, ?, ?, ?, ?, "active")');
            $firstGroup = $data['groups'][0] ?? null;
            $stmt->execute([$data['personal_id'], $data['full_name'], $data['phone'], $data['email'], $firstGroup]);
            $this->syncGroups((int) $this->db->lastInsertId(), $data['groups'] ?? [], $data['prices'] ?? []);
            $this->db->commit();
        } catch (Throwable $e) { $this->db->rollBack(); throw $e; }
    }

    public function update(int $id, array $data): void
    {
        $this->db->beginTransaction();
        try {
            $groups = $data['groups'] ?? [];
            $stmt = $this->db->prepare('UPDATE students SET personal_id = ?, full_name = ?, phone = ?, email = ?, group_id = ?, status = ? WHERE id = ?');
            $stmt->execute([$data['personal_id'], $data['full_name'], $data['phone'], $data['email'], $groups[0] ?? null, $data['status'], $id]);
            $this->syncGroups($id, $groups, $data['prices'] ?? []);
            $this->db->commit();
        } catch (Throwable $e) { $this->db->rollBack(); throw $e; }
    }

    private function syncGroups(int $studentId, array $groupIds, array $prices): void
    {
        $currentStmt = $this->db->prepare('SELECT sg.group_id, sg.lesson_price, g.group_name FROM student_groups sg JOIN `groups` g ON g.id = sg.group_id WHERE sg.student_id = ?');
        $currentStmt->execute([$studentId]);
        $current = [];
        foreach ($currentStmt->fetchAll() as $row) $current[(int)$row['group_id']] = $row;
        $wanted = array_values(array_unique(array_filter(array_map('intval', $groupIds))));
        $history = $this->db->prepare('INSERT INTO student_group_history (student_id, group_id, group_name, action, old_price, new_price) VALUES (?, ?, ?, ?, ?, ?)');
        foreach ($current as $groupId => $row) {
            if (!in_array($groupId, $wanted, true)) {
                $history->execute([$studentId, $groupId, $row['group_name'], 'removed', $row['lesson_price'], null]);
                $this->db->prepare('DELETE FROM student_groups WHERE student_id = ? AND group_id = ?')->execute([$studentId, $groupId]);
            }
        }
        foreach ($wanted as $groupId) {
            $price = max(0, (float)($prices[$groupId] ?? 0));
            $groupStmt = $this->db->prepare('SELECT group_name FROM `groups` WHERE id = ?');
            $groupStmt->execute([$groupId]);
            $name = $groupStmt->fetchColumn();
            if ($name === false) continue;
            if (!isset($current[$groupId])) {
                $this->db->prepare('INSERT INTO student_groups (student_id, group_id, lesson_price) VALUES (?, ?, ?)')->execute([$studentId, $groupId, $price]);
                $history->execute([$studentId, $groupId, $name, 'added', null, $price]);
            } elseif ((float)$current[$groupId]['lesson_price'] !== $price) {
                $this->db->prepare('UPDATE student_groups SET lesson_price = ? WHERE student_id = ? AND group_id = ?')->execute([$price, $studentId, $groupId]);
                $history->execute([$studentId, $groupId, $name, 'price_changed', $current[$groupId]['lesson_price'], $price]);
            }
        }
    }

    public function groupsWithPrices(int $studentId, ?int $groupId = null): array
    {
        $sql = 'SELECT sg.group_id, sg.lesson_price FROM student_groups sg WHERE sg.student_id = ?';
        $params = [$studentId];
        if ($groupId !== null) { $sql .= ' AND sg.group_id = ?'; $params[] = $groupId; }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function enrollmentHistory(int $studentId, ?int $groupId = null): array
    {
        $sql = 'SELECT * FROM student_group_history WHERE student_id = ?';
        $params = [$studentId];
        if ($groupId !== null) { $sql .= ' AND group_id = ?'; $params[] = $groupId; }
        $sql .= ' ORDER BY changed_at DESC, id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM students WHERE id = ?');
        $stmt->execute([$id]);
    }

    public function savePayment(int $studentId, string $month, float $amount): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO payments (student_id, amount, payment_month, payment_date)
             VALUES (?, ?, ?, CURDATE())
             ON DUPLICATE KEY UPDATE amount = VALUES(amount), payment_date = VALUES(payment_date)'
        );
        $stmt->execute([$studentId, $amount, $month]);

        // გადახდის შემდეგ ვაკეთებთ სესიის განულებას
        if ((float)$amount > 0) {
            $stmtReset = $this->db->prepare('UPDATE students SET sessions_count = 0 WHERE id = ?');
            $stmtReset->execute([$studentId]);
        }
    }

    public function payments(string $month, ?int $groupId = null): array
    {
        $sql = 'SELECT s.id, s.full_name, s.personal_id,
                p.amount, p.payment_date,
                (SELECT COUNT(*) FROM attendance att WHERE att.student_id = s.id AND att.is_present = 1' . ($groupId ? ' AND att.group_id = ' . (int)$groupId : '') . ') as total_attended,
                (SELECT COUNT(*) FROM payments p2 WHERE p2.student_id = s.id AND p2.amount > 0) * 8 as total_purchased,
                s.sessions_count as sessions_count
             FROM students s
             LEFT JOIN payments p ON p.student_id = s.id AND p.payment_month = ?';

        $where = ' WHERE s.status = "active"';
        $params = [$month];

        if ($groupId) {
            $where .= ' AND EXISTS (SELECT 1 FROM student_groups sgf WHERE sgf.student_id = s.id AND sgf.group_id = ?)';
            $params[] = $groupId;
        }

        $sql .= $where . ' ORDER BY s.full_name';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        $this->attachCourseSummaries($rows);
        return $rows;
    }

    private function attachCourseSummaries(array &$students, bool $includePriceInGroupName = false): void
    {
        if (!$students) return;

        $studentIds = array_map(static fn(array $student): int => (int) $student['id'], $students);
        $placeholders = implode(',', array_fill(0, count($studentIds), '?'));
        $stmt = $this->db->prepare(
            'SELECT sg.student_id, g.group_name, t.name AS teacher_name, sg.lesson_price
             FROM student_groups sg
             JOIN `groups` g ON g.id = sg.group_id
             LEFT JOIN teachers t ON t.id = g.teacher_id
             WHERE sg.student_id IN (' . $placeholders . ')
             ORDER BY g.group_name'
        );
        $stmt->execute($studentIds);

        $summaries = [];
        foreach ($stmt->fetchAll() as $course) {
            $studentId = (int) $course['student_id'];
            $groupLabel = $course['group_name'];
            if ($includePriceInGroupName) {
                $groupLabel .= ' · ' . number_format((float) $course['lesson_price'], 2) . ' ₾/გაკვეთილი';
            }
            $summaries[$studentId]['groups'][] = $groupLabel;
            if (!empty($course['teacher_name'])) {
                $summaries[$studentId]['teachers'][$course['teacher_name']] = true;
            }
            $summaries[$studentId]['lesson_price'] = ($summaries[$studentId]['lesson_price'] ?? 0) + (float) $course['lesson_price'];
        }

        foreach ($students as &$student) {
            $summary = $summaries[(int) $student['id']] ?? [];
            $student['group_name'] = implode(', ', $summary['groups'] ?? []);
            $student['teacher_name'] = implode(', ', array_keys($summary['teachers'] ?? []));
            $student['lesson_price'] = (float) ($summary['lesson_price'] ?? 0);
        }
        unset($student);
    }

    public function attendanceHistory(int $studentId, string $month, ?int $groupId = null): array
    {
        $groupCondition = $groupId !== null ? ' AND a.group_id = ?' : '';
        $stmt = $this->db->prepare(
            'SELECT a.lesson_date, a.is_present, g.group_name, t.name AS teacher_name
             FROM attendance a
             JOIN `groups` g ON g.id = a.group_id
             LEFT JOIN teachers t ON t.id = g.teacher_id
             WHERE a.student_id = ? AND a.lesson_date LIKE ?' . $groupCondition . '
             ORDER BY a.lesson_date DESC'
        );
        $params = [$studentId, $month . '%'];
        if ($groupId !== null) $params[] = $groupId;
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function paymentHistory(int $studentId): array
    {
        $stmt = $this->db->prepare(
            'SELECT amount, payment_month, payment_date
             FROM payments
             WHERE student_id = ?
             ORDER BY payment_month DESC, payment_date DESC'
        );
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }

    public function attendedCountForGroup(int $studentId, int $groupId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM attendance WHERE student_id = ? AND group_id = ? AND is_present = 1');
        $stmt->execute([$studentId, $groupId]);
        return (int) $stmt->fetchColumn();
    }
}
