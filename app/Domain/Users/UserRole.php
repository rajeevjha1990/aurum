<?php

namespace App\Domain\Users;

enum UserRole: string
{
    case ADMIN = 'admin';
    case USER = 'user';
    case AGENT = 'agent';
    case EMPLOYEE = 'employee';

    public function label(): string
    {
        return match($this) {
            self::ADMIN => 'Administrator',
            self::USER => 'User',
            self::AGENT => 'Agent',
            self::EMPLOYEE => 'Employee',
        };
    }

    public function dashboardRoute(): string
    {
        return match($this) {
            self::ADMIN => '/app/admin/dashboard',
            self::USER => '/app/dashboard',
            self::AGENT => '/app/agent/dashboard',
            self::EMPLOYEE => '/app/employee/dashboard',
        };
    }

    public function permissions(): array
    {
        return match($this) {
            self::ADMIN => ['*'],
            self::USER => ['trade.view', 'wallet.view', 'wallet.deposit'],
            self::AGENT => ['agent.dashboard', 'agent.commissions'],
            self::EMPLOYEE => ['employee.dashboard', 'kyc.review'],
        };
    }
}
