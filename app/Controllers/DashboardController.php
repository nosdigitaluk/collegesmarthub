<?php

class DashboardController extends Controller
{
    public function index(): void
    {
        AuthController::checkRole(['admin', 'teacher']);

        if (($_SESSION['user_role'] ?? '') === 'teacher') {
            $this->redirect('attendance');
        }

        $month = $_GET['month'] ?? date('Y-m');
        $model = new DashboardModel();

        $this->view('dashboard/index', [
            'month' => $month,
            'summary' => $model->summary($month),
            'teacherStats' => $model->byTeacher($month),
            'subjectStats' => $model->bySubject($month),
            'pendingPayments' => $model->getPendingPayments(),
        ]);
    }
}
