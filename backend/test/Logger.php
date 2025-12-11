<?php

interface Logger
{
    public function info(string $message): void;
    public function error(string $message): void;
}

class FileLogger implements Logger
{
    public function info(string $message): void
    {
        file_put_contents('app.log', '[INFO] ' . $message . PHP_EOL, FILE_APPEND);
    }

    public function error(string $message): void
    {
        file_put_contents('app.log', '[ERROR] ' . $message . PHP_EOL, FILE_APPEND);
    }
}

class NullLogger implements Logger
{
    public function info(string $message): void {}
    public function error(string $message): void {}
}

readonly class UserService
{
    public function __construct(
        private Logger $logger
    ) {}

    public function register(string $name, string $email): void
    {
        $this->logger->info("User {$name} {$email} registered");
    }
}

$logger = new NullLogger();
$logger2 = new FileLogger();
$service = new UserService($logger2);
$service->register('dima', 'dd@mail.ru');
