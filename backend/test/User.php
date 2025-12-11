<?php

class User {
    public string $name;
    private string $passwordHash;

    public function __construct(string $name, string $password)
    {
        $this->name = $name;
        $this->passwordHash = password_hash($password, PASSWORD_DEFAULT);
    }

    public function checkPassword(string $password): bool
    {
        return password_verify($password, $this->passwordHash);
    }
}

$user = new User('Dmitrii', 'secret');
echo $user->name;                 // Dmitry
var_dump($user->checkPassword('x'));      // false
var_dump($user->checkPassword('secret')); // true
