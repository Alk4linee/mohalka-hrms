<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('nip', 20)->unique();
            $table->string('full_name');
            $table->string('photo')->nullable();
            $table->string('gender', 1);
            $table->string('birth_place', 100);
            $table->date('birth_date');
            $table->text('address');
            $table->string('phone', 20);
            $table->string('email')->unique();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->foreignId('position_id')->constrained()->restrictOnDelete();
            $table->date('join_date')->index();
            $table->string('employment_status', 20)->index();
            $table->string('contract_type', 20);
            $table->string('education', 10);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index('full_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
