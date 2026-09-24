<?php

namespace App\Models;

use App\Enums\VehicleClass;
use App\Enums\VehicleMakeModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends Model
{
    //

    use HasFactory;
    use SoftDeletes;

    protected $table = 'vehicles';

    protected $primaryKey = 'license_plate_number';
    public $incrementing = false;
    protected $keyType = 'string';
    // public $timestamps = false;

    protected $fillable = [
        'license_plate_number',
        'vehicle_color',
        'vehicle_class',
        'vehicle_make_model',
        'with_UP_sticker',
        'created_at'
    ];

    public function casts() {
        return [
            'vehicle_class' => VehicleClass::class,
            'vehicle_make_model' => VehicleMakeModel::class,
        ];
    }

    public function violation() {
        return $this->hasMany(Violation::class);
    }

    public function vehicle_movement() {
        return $this->hasMany(VehicleMovement::class);
    }



}
