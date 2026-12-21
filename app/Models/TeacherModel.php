<?php

class TeacherModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function all(): array
    {
        return $this->db->query(
            'SELECT t.*, u.email FROM teachers t LEFT JOIN users u ON u.id = t.user_id ORDER BY t.created_at DESC'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT t.*, u.email FROM teachers t LEFT JOIN users u ON u.id = t.user_id WHERE t.id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function createWithUser(array $data): void
    {
        $userModel = new UserModel();
        if ($userModel->findByEmail($data['email'])) {
            throw new Exception("მომხმარებელი ამ მეილით უკვე რეგისტრირებულია.");
        }

        $this->db->beginTransaction();
        try {
            $userId = $userModel->createTeacherUser($data['name'], $data['email'], $data['password']);

            $stmt = $this->db->prepare(
                'INSERT INTO teachers (user_id, name, subject, price_per_month, password) VALUES (?, ?, ?, 0, ?)'
            );
            $stmt->execute([$userId, $data['name'], $data['subject'], $data['password']]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function update(int $id, array $data): void
    {
        $this->db->beginTransaction();
        try {
            $teacher = $this->find($id);
            $sqlTeacher = 'UPDATE teachers SET name = ?, subject = ?, price_per_month = 0' . (!empty($data['password']) ? ', password = ?' : '') . ' WHERE id = ?';
            $paramsTeacher = [$data['name'], $data['subject']];
            if (!empty($data['password'])) {
                $paramsTeacher[] = $data['password'];
            }
            $paramsTeacher[] = $id;
            
            $this->db->prepare($sqlTeacher)->execute($paramsTeacher);

            // განვაახლოთ იუზერის ცხრილშიც (ჰეშირებული) და სახელიც
            if (!empty($teacher['user_id'])) {
                $sql = 'UPDATE users SET name = ?' . (!empty($data['password']) ? ', password = ?' : '') . ' WHERE id = ?';
                $params = [$data['name']];
                if (!empty($data['password'])) {
                    $params[] = password_hash($data['password'], PASSWORD_BCRYPT);
                }
                $params[] = (int)$teacher['user_id'];
                $this->db->prepare($sql)->execute($params);
            }

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function delete(int $id): void
    {
        $teacher = $this->find($id);

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('DELETE FROM teachers WHERE id = ?');
            $stmt->execute([$id]);

            if (!empty($teacher['user_id'])) {
                $userStmt = $this->db->prepare('DELETE FROM users WHERE id = ?');
                $userStmt->execute([(int) $teacher['user_id']]);
            }

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
