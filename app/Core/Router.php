<?php

class Router
{
    public function dispatch(): void
    {
        $segments = $this->segments();
        $aliases = [
            'teachers' => 'teacher',
            'groups' => 'group',
            'students' => 'student',
        ];
        $resource = $aliases[$segments[0] ?? 'dashboard'] ?? ($segments[0] ?? 'dashboard');
        $controllerName = ucfirst($resource) . 'Controller';
        $method = $segments[1] ?? 'index';
        $id = $segments[2] ?? null;

        if (!class_exists($controllerName)) {
            $controllerName = 'DashboardController';
            $method = 'index';
            $id = null;
        }

        $controller = new $controllerName();

        if (!method_exists($controller, $method)) {
            http_response_code(404);
            echo 'Page not found';
            return;
        }

        $id === null ? $controller->$method() : $controller->$method($id);
    }

    private function segments(): array
    {
        $url = $_GET['url'] ?? '';

        if ($url === '') {
            $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '';
            $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
            $path = str_replace('\\', '/', $path);

            if ($scriptDir !== '/' && str_starts_with($path, $scriptDir)) {
                $path = substr($path, strlen($scriptDir));
            }

            $url = trim($path, '/');
        }

        $url = trim($url, '/');
        return $url === '' ? [] : array_values(array_filter(explode('/', $url)));
    }
}
