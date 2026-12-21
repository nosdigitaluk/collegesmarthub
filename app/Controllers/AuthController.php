<?php

class AuthController extends Controller
{
    public function login(): void
    {
        if ($this->isPost()) {
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $user = (new UserModel())->findByEmail($email);

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_role'] = $user['role'];
                $this->redirect('dashboard');
            }

            $this->view('auth/login', ['error' => 'მეილი ან პაროლი არასწორია.']);
            return;
        }

        $this->view('auth/login');
    }

    public function logout(): void
    {
        session_destroy();
        $this->redirect('auth/login');
    }

    public static function checkRole(array $allowedRoles): void
    {
        if (empty($_SESSION['user_id'])) {
            header('Location: ' . rtrim(BASE_URL, '/') . '/auth/login');
            exit;
        }

        if (!in_array($_SESSION['user_role'] ?? '', $allowedRoles, true)) {
            http_response_code(403);
            echo 'Access denied';
            exit;
        }
    }
}
