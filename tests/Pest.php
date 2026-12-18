<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Semua Feature test memakai database SQLite in-memory yang dibuat ulang
| (RefreshDatabase) lalu diisi data demo Mohalka Company.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(fn () => $this->seed())
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Helper
|--------------------------------------------------------------------------
*/

function userByEmail(string $email): User
{
    return User::where('email', $email)->firstOrFail();
}
