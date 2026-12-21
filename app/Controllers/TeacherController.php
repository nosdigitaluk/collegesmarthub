<?php

class TeacherController extends Controller
{
    private TeacherModel $teachers;

    public function __construct()
    {
        AuthController::checkRole(['admin']);
        $this->teachers = new TeacherModel();
    }

    public function index(): void
    {
        $this->view('teachers/index', ['teachers' => $this->teachers->all()]);
    }

    public function create(): void
    {
        if ($this->isPost()) {
            $this->teachers->createWithUser([
                'name' => trim($_POST['name'] ?? ''),
                'subject' => trim($_POST['subject'] ?? ''),
                'email' => trim($_POST['email'] ?? ''),
                'password' => $_POST['password'] ?? '',
            ]);
            $this->redirect('teacher');
        }

        $this->view('teachers/form', ['teacher' => null]);
    }

    public function edit(int $id): void
    {
        if ($this->isPost()) {
            $this->teachers->update($id, [
                'name' => trim($_POST['name'] ?? ''),
                'subject' => trim($_POST['subject'] ?? ''),
                'password' => $_POST['password'] ?? '',
            ]);
            $this->redirect('teacher');
        }

        $this->view('teachers/form', ['teacher' => $this->teachers->find($id)]);
    }

    public function delete(int $id): void
    {
        $this->teachers->delete($id);
        $this->redirect('teacher');
    }
}
