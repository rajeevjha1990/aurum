<?php

namespace App\Domain\Money;

use App\Exceptions\InvalidUscAmountException;

final class USC
{
    private int $amount;

    public function __construct(int $amount)
    {
        if ($amount < 0) {
            throw new InvalidUscAmountException("USC amount cannot be negative: {$amount}");
        }
        $this->amount = $amount;
    }

    public static function fromUsdt(float $usdt): self
    {
        return new self((int) round($usdt * 100));
    }

    public static function fromUsc(int $usc): self
    {
        return new self($usc);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function toUsdt(): float
    {
        return $this->amount / 100;
    }

    public function toUsc(): int
    {
        return $this->amount;
    }

    public function add(USC $other): self
    {
        return new self($this->amount + $other->amount);
    }

    public function subtract(USC $other): self
    {
        if ($other->amount > $this->amount) {
            throw new InvalidUscAmountException("Insufficient balance for subtraction");
        }
        return new self($this->amount - $other->amount);
    }

    public function multiply(float $multiplier): self
    {
        return new self((int) round($this->amount * $multiplier));
    }

    public function isGreaterThan(USC $other): bool { return $this->amount > $other->amount; }
    public function isLessThan(USC $other): bool { return $this->amount < $other->amount; }
    public function equals(USC $other): bool { return $this->amount === $other->amount; }
    public function isZero(): bool { return $this->amount === 0; }

    public function format(): string
    {
        return number_format($this->toUsdt(), 2) . ' USDT';
    }

    public function __toString(): string
    {
        return (string) $this->amount;
    }
}
