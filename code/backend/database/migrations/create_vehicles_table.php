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
    //    DB::statement("DROP TYPE IF EXISTS class_enum;");
       DB::statement("
            DO $$
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'class_enum') THEN
                    CREATE TYPE class_enum AS ENUM ('Sedan', 'MPVSUV', 'Hatchback', 'Jeepney', 'Van', 'Ebike');
                END IF;
            END
            $$;
        ");

        // DB::statement("DROP TYPE IF EXISTS model_enum;");
        DB::statement("
            DO $$
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'model_enum') THEN
                    CREATE TYPE model_enum AS ENUM ('Ford', 'Honda', 'Hyundai', 'Isuzu', 'Mitsubishi', 'Nissan', 'Suzuki', 'Toyota', 'Kia', 'No Brand');
                END IF;
            END
            $$;
        ");

        Schema::create('vehicles', function (Blueprint $table) {
            $table->string('license_plate_number')->primary();
            $table->string('vehicle_color')->nullable();
            $table->string('vehicle_class')->nullable();
            $table->string('vehicle_make_model')->nullable();
            $table->boolean('with_UP_sticker')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        
        DB::statement("
            ALTER TABLE vehicles 
            ALTER COLUMN vehicle_class 
            TYPE class_enum 
            USING vehicle_class::class_enum;
        ");

        
        DB::statement("
            ALTER TABLE vehicles 
            ALTER COLUMN vehicle_make_model 
            TYPE model_enum 
            USING vehicle_make_model::model_enum;
        ");


        Schema::create('vehicle_movements', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->string('license_plate_number');
            $table->foreign('license_plate_number')->references('license_plate_number')->on('vehicles')->onDelete('cascade');
            $table->dateTime('timestamp');
            $table->softDeletes(); 
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicle_movements');
        Schema::dropIfExists('vehicles');

        DB::statement("DROP TYPE IF EXISTS model_enum");
        DB::statement("DROP TYPE IF EXISTS class_enum");

    }
};
