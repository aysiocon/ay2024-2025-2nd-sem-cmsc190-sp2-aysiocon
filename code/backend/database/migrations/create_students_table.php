<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->string('student_number')->primary();
            $table->string('student_name');
            $table->boolean('enrolled');
            $table->softDeletes();
        });

        Schema::create('face_encodings', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->string('student_number')->unique();
            $table->foreign('student_number')->references('student_number')->on('students')->onDelete('cascade');
            $table->json('encoding');
            $table->timestamps();
            $table->softDeletes();
        });

       
        
        // DB::statement("DROP TYPE IF EXISTS status_enum;");
        DB::statement("
            DO $$
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'status_enum') THEN
                    CREATE TYPE status_enum AS ENUM ('verified', 'unverified');
                END IF;
            END
            $$;
        ");

        Schema::create('logs', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->string('student_number');
            $table->foreign('student_number')->references('student_number')->on('students')->onDelete('cascade');
            $table->boolean('has_id');
            $table->timestamp('entry_time')->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->string('status');
            $table->string('remarks')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        DB::statement("
            ALTER TABLE logs 
            ALTER COLUMN status 
            TYPE status_enum 
            USING status::status_enum;
        ");

      
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('logs');
        Schema::dropIfExists('face_encodings');
        Schema::dropIfExists('students');

        // Drop the ENUM type
        DB::statement("DROP TYPE IF EXISTS status_enum");
    }
};
