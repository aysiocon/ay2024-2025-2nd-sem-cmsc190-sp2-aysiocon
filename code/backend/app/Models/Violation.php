<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Carbon\Carbon;


class Violation extends Model
{
    //
    use HasFactory;
    use SoftDeletes;

    protected $table = 'violations';

    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $casts = [
        'date_identified' => 'datetime',
    ];

    protected $fillable = [
        'id',
        'license_plate_number',
        'classification',
        'is_resolved',
        'date_identified',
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

    public function parking_violation() {
        return $this->hasMany(related: ParkingViolation::class);
    }

    public function incident_violation() {
        return $this->hasMany(IncidentViolation::class);
    }
}
