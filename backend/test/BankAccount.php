<?php

class BankAccount {
    private float $balance = 0.0;

    public function deposit(float $amount): void
    {
        if ($amount < 0) {
            throw new \http\Exception\InvalidArgumentException('Must be positive');
        }

        $this->balance += $amount;
    }

    public function withdraw(float $amount): void
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Amount must be positive');
        }
        if ($amount > $this->balance) {
            throw new RuntimeException('Not enough money');
        }
        $this->balance -= $amount;
    }

    public function getBalance(): float
    {
        return $this->balance;
    }
}

$acc = new BankAccount();
$acc->deposit(10);
var_dump($acc->getBalance());
$acc->withdraw(6);
var_dump($acc->getBalance());