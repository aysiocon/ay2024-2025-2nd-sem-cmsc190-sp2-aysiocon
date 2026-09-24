<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public $withinTransaction = false;

    public function up(): void
    {
        // DB::statement("DROP TYPE IF EXISTS admin_role;");
        // Check if the enum type already exists
            DB::statement("
            DO $$ 
            BEGIN 
                IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'admin_role') THEN
                    CREATE TYPE admin_role AS ENUM ('parking', 'face encoding');
                END IF;
            END $$;
        ");

        Schema::create('admins', function (Blueprint $table) {
            // TODO: make sure that the password is hashed for security
            $table->string('employee_id')->primary();
            $table->string('username')->unique();
            $table->string('email')->unique(); // Define the email column here
            $table->string('password');
            $table->string('full_name');
            $table->string('role');
            $table->softDeletes();
            $table->timestamps();
        });

        // Add a database-level constraint for email format
        DB::statement("ALTER TABLE admins ADD CONSTRAINT email_format CHECK (email ~* '^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$')");

        DB::statement("
        ALTER TABLE admins 
        ALTER COLUMN role 
        TYPE admin_role 
        USING role::admin_role;
    ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admins');
    }
};