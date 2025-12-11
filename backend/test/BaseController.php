<?php

class BaseController
{
    protected function json($data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
    }
}

class UserController extends BaseController
{
    public function profile(): void
    {
        $user = ['id' => 1, 'name' => 'Dmitry'];
        $this->json($user);
    }
}

$c = new UserController();
$c->profile();