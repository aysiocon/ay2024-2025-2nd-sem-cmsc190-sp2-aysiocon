<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class VehicleMovement extends Model
{
    //
    use HasFactory;
    use SoftDeletes;

    protected $table = 'vehicle_movements';

    protected $primaryKey = 'id';
    public $incrementing = false;

    protected $keyType = 'string';

    protected $casts = [
        'timestamp' => 'datetime',
    ];
    protected $fillable = [
        'license_plate_number',
        'timestamp', 
    ];

    protected static function boot(){
        parent::boot();
        static::creating(function ($model) {
            if(empty($model->{$model->getKeyName()})){
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'license_plate_number');
    }

    public function getDateIdentifiedAttribute($value)
    {
        return Carbon::parse($value)->format('Y-m-d H:i:s'); 
    }
}
