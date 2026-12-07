<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Invoice
{
    use HasUuids;

    public function daysOverdue($dueDate): int
    {
        return now()->diffInDays($dueDate);
    }

    public function apiKey(): string
    {
        return env('BILLING_API_KEY', '');
    }
}
