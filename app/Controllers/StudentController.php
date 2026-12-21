<?php

class StudentController extends Controller
{
    private StudentModel $students;
    private GroupModel $groups;

    public function __construct()
    {
        AuthController::checkRole(['admin', 'teacher']);
        $this->students = new StudentModel();
        $this->groups = new GroupModel();
    }

    public function index(): void
    {
        AuthController::checkRole(['admin']);
        $search = $_GET['q'] ?? null;
        $groupId = !empty($_GET['group_id']) ? (int) $_GET['group_id'] : null;

        $this->view('students/index', [
            'students' => $this->students->all($search, $groupId),
            'search' => $search,
            'groupId' => $groupId,
            'groups' => $this->groups->all()
        ]);
    }

    public function create(): void
    {
        AuthController::checkRole(['admin']);
        if ($this->isPost()) {
            $payload = $this->studentPayload();
            if (!$payload['groups']) {
                $error = 'აირჩიეთ მინიმუმ ერთი კურსი.';
            } else try {
                $this->students->create($payload);
                $this->redirect('student');
            } catch (PDOException $e) {
                // თუ შეცდომა გამოწვეულია დუბლიკატი პირადი ნომრით (SQLSTATE 23000)
                if ($e->getCode() == 23000) {
                    $error = "ამ პირადი ნომრით სტუდენტი უკვე რეგისტრირებულია!";
                } else {
                    throw $e;
                }
            }
        }

        $this->view('students/form', [
            'student' => null, 
            'groups' => $this->groups->all(),
            'studentGroups' => array_fill_keys(array_map('intval', $_POST['group_ids'] ?? []), 0),
            'error' => $error ?? null
        ]);
    }

    public function edit(int $id): void
    {
        AuthController::checkRole(['admin']);
        if ($this->isPost()) {
            $payload = $this->studentPayload();
            $payload['status'] = $_POST['status'] ?? 'active';
            $this->students->update($id, $payload);
            $this->redirect('student');
        }

        $studentGroups = [];
        foreach ($this->students->groupsWithPrices($id) as $row) $studentGroups[(int)$row['group_id']] = $row['lesson_price'];
        $this->view('students/form', ['student' => $this->students->find($id), 'groups' => $this->groups->all(), 'studentGroups' => $studentGroups]);
    }

    public function delete(int $id): void
    {
        AuthController::checkRole(['admin']);
        $this->students->delete($id);
        $this->redirect('student');
    }

    public function payments(): void
    {
        AuthController::checkRole(['admin', 'teacher']);
        $month = $_POST['payment_month'] ?? $_GET['month'] ?? date('Y-m');
        $groupId = !empty($_POST['group_id']) ? (int) $_POST['group_id'] : (!empty($_GET['group_id']) ? (int) $_GET['group_id'] : null);
        $isTeacher = ($_SESSION['user_role'] ?? '') === 'teacher';
        $availableGroups = $this->groups->forCurrentUser();

        if ($isTeacher && $this->isPost()) {
            http_response_code(403);
            echo 'Access denied';
            return;
        }

        if ($isTeacher && !$groupId && !empty($availableGroups)) {
            $groupId = (int) $availableGroups[0]['id'];
            $this->redirect('student/payments?group_id=' . $groupId . '&month=' . urlencode($month));
        }

        if ($isTeacher && (!$groupId || !$this->groups->isAllowedForCurrentTeacher($groupId))) {
            http_response_code(403);
            echo 'Access denied';
            return;
        }

        if ($this->isPost()) {
            $this->students->savePayment((int) $_POST['student_id'], $month, (float) $_POST['amount']);
            $url = 'student/payments?month=' . urlencode($month);
            if ($groupId) $url .= '&group_id=' . $groupId;
            $this->redirect($url);
        }

        $this->view('students/payments', [
            'month' => $month, 
            'groupId' => $groupId,
            'groups' => $availableGroups,
            'rows' => $this->students->payments($month, $groupId),
            'readOnly' => $isTeacher
        ]);
    }

    public function history(int $id): void
    {
        AuthController::checkRole(['admin', 'teacher']);
        $month = $_GET['month'] ?? date('Y-m');
        $isTeacher = ($_SESSION['user_role'] ?? '') === 'teacher';
        $groupId = !empty($_GET['group_id']) ? (int) $_GET['group_id'] : null;

        if ($isTeacher && (!$groupId || !$this->groups->isAllowedForCurrentTeacher($groupId) || !$this->groups->hasStudent($id, $groupId))) {
            http_response_code(403);
            echo 'Access denied';
            return;
        }

        $student = $this->students->find($id);
        
        if (!$student) {
            $this->redirect('student');
        }

        $scopeGroup = $isTeacher ? $this->groups->find($groupId) : null;
        $this->view('students/history', [
            'student' => $student,
            'month' => $month,
            'history' => $this->students->attendanceHistory($id, $month, $isTeacher ? $groupId : null),
            'paymentHistory' => $this->students->paymentHistory($id),
            'enrollmentHistory' => $this->students->enrollmentHistory($id, $isTeacher ? $groupId : null),
            'studentGroups' => $this->students->groupsWithPrices($id, $isTeacher ? $groupId : null),
            'groups' => $isTeacher ? [$scopeGroup] : $this->groups->all(),
            'scopeGroup' => $scopeGroup,
            'scopeSessionCount' => $isTeacher ? $this->students->attendedCountForGroup($id, $groupId) : null,
            'readOnly' => $isTeacher
        ]);
    }

    private function studentPayload(): array
    {
        return [
            'personal_id' => trim($_POST['personal_id'] ?? ''),
            'full_name' => trim($_POST['full_name'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'groups' => array_map('intval', $_POST['group_ids'] ?? []),
            'prices' => $_POST['lesson_price'] ?? [],
        ];
    }
}
