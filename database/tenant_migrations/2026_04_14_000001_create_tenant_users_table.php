<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the tenant users table.
     *
     * This table is created inside the tenant database and stores all staff members
     * who have access to manage the business (products, sales, etc).
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->timestamps();
        });
    }

    /**
     * Rollback the tenant users table.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
