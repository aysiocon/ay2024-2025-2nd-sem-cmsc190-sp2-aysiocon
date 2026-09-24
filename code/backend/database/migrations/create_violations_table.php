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

        
        // DB::statement("DROP TYPE IF EXISTS classification_enum;");
        DB::statement("DROP TYPE IF EXISTS violation_enum;");
        DB::statement("
            DO $$
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'classification_enum') THEN
                    CREATE TYPE classification_enum AS ENUM ('parking', 'not yielding to stop sign', 'illegal turning', 'stopping on pedestrian lane');
                END IF;
            END
            $$;
        ");


        // DB::statement("DROP TYPE IF EXISTS location_enum;");
        DB::statement("
            DO $$
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'location_enum') THEN
                    CREATE TYPE location_enum AS ENUM ('main gate', 'pili drive', 'raymundo');
                END IF;
            END
            $$;
        ");

        // DB::statement("DROP TYPE IF EXISTS violator_enum;");
        DB::statement("
            DO $$
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'violator_enum') THEN
                    CREATE TYPE violator_enum AS ENUM ('student', 'alumni', 'visitor');
                END IF;
            END
            $$;
        ");

        Schema::create('violations', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->string('license_plate_number');
            $table->foreign('license_plate_number')->references('license_plate_number')->on('vehicles')->onDelete('cascade');
            $table->string('classification');
            $table->boolean('is_resolved');
            $table->dateTime('date_identified')->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->softDeletes();
            $table->timestamps();
        });

        DB::statement("
            ALTER TABLE violations 
            ALTER COLUMN classification 
            TYPE classification_enum 
            USING classification::classification_enum;
        ");

        Schema::create('incident_violations', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('violation_id');
            $table->foreign('violation_id')->references('id')->on('violations')->onDelete('cascade');
            $table->string('snapshot');
            $table->string('location');
            $table->softDeletes(); 
        });


        DB::statement("
            ALTER TABLE incident_violations 
            ALTER COLUMN location 
            TYPE location_enum 
            USING location::location_enum;
        ");

        Schema::create('parking_violations', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('violation_id');
            $table->foreign('violation_id')->references('id')->on('violations')->onDelete('cascade');
            $table->string('reported_by');
            $table->foreign('reported_by')->references('employee_id')->on('admins')->onDelete('cascade');
            $table->string('violator_classification');
            $table->string('image_url_front');
            $table->string('image_url_back');
            $table->decimal('location_latitude', 10, 7);
            $table->decimal('location_longitude', 10, 7);
            $table->softDeletes(); 
        });

        DB::statement("
            ALTER TABLE parking_violations 
            ALTER COLUMN violator_classification 
            TYPE violator_enum 
            USING violator_classification::violator_enum;
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('incident_violations');
        Schema::dropIfExists('parking_violations');
        Schema::dropIfExists('violations');

        DB::statement("DROP TYPE IF EXISTS violator_enum");
        DB::statement("DROP TYPE IF EXISTS location_enum");
        DB::statement("DROP TYPE IF EXISTS classification_enum");
        
    }
};
