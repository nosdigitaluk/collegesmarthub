<?php

class AttendanceController extends Controller
{
    public function index(): void
    {
        AuthController::checkRole(['admin', 'teacher']);

        $groupModel = new GroupModel();
        $studentModel = new StudentModel();
        $attendanceModel = new AttendanceModel();

        $groupId = (int) ($_POST['group_id'] ?? $_GET['group_id'] ?? 0);
        $date = $_POST['lesson_date'] ?? $_GET['date'] ?? date('Y-m-d');
        $success = isset($_GET['success']);

        if ($groupId && !$groupModel->isAllowedForCurrentTeacher($groupId)) {
            http_response_code(403);
            echo 'Access denied';
            return;
        }

        if ($this->isPost() && isset($_POST['student_ids'])) {
            $attendanceModel->save(
                $groupId,
                $date,
                $_POST['student_ids'] ?? [],
                $_POST['present'] ?? [],
                (int) $_SESSION['user_id']
            );
            $this->redirect('attendance?group_id=' . $groupId . '&date=' . urlencode($date) . '&success=1');
        }

        $students = $groupId ? $studentModel->byGroup($groupId) : [];
        $existing = $groupId ? $attendanceModel->existing($groupId, $date) : [];

        $this->view('attendance/index', [
            'groups' => $groupModel->forCurrentUser(),
            'students' => $students,
            'existing' => $existing,
            'groupId' => $groupId,
            'date' => $date,
            'success' => $success,
        ]);
    }
}
