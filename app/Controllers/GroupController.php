<?php

class GroupController extends Controller
{
    private GroupModel $groups;
    private TeacherModel $teachers;
    private StudentModel $students;

    public function __construct()
    {
        AuthController::checkRole(['admin', 'teacher']);
        $this->groups = new GroupModel();
        $this->teachers = new TeacherModel();
        $this->students = new StudentModel();
    }

    public function index(): void
    {
        $studentsMap = $this->students->getActiveByGroups();
        $this->view('groups/index', [
            'groups' => $this->groups->forCurrentUser(),
            'studentsMap' => $studentsMap
        ]);
    }

    public function create(): void
    {
        AuthController::checkRole(['admin']);
        if ($this->isPost()) {
            $this->groups->create([
                'group_name' => trim($_POST['group_name'] ?? ''),
                'teacher_id' => (int) ($_POST['teacher_id'] ?? 0),
            ]);
            $this->redirect('group');
        }

        $this->view('groups/form', ['group' => null, 'teachers' => $this->teachers->all()]);
    }

    public function edit(int $id): void
    {
        AuthController::checkRole(['admin']);
        if ($this->isPost()) {
            $this->groups->update($id, [
                'group_name' => trim($_POST['group_name'] ?? ''),
                'teacher_id' => (int) ($_POST['teacher_id'] ?? 0),
            ]);
            $this->redirect('group');
        }

        $this->view('groups/form', ['group' => $this->groups->find($id), 'teachers' => $this->teachers->all()]);
    }

    public function delete(int $id): void
    {
        AuthController::checkRole(['admin']);
        $this->groups->delete($id);
        $this->redirect('group');
    }

    public function history(int $id): void
    {
        $month = $_GET['month'] ?? date('Y-m');
        $group = $this->groups->find($id);

        if (!$group) {
            $this->redirect('group');
        }

        if (!$this->groups->isAllowedForCurrentTeacher($id)) {
            http_response_code(403);
            echo 'Access denied';
            return;
        }

        $this->view('groups/history', [
            'group' => $group,
            'month' => $month,
            'history' => $this->groups->attendanceHistory($id, $month),
            'paymentHistory' => $this->groups->paymentHistory($id, $month)
        ]);
    }
}
