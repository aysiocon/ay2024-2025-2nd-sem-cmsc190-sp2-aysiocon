<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ParkingViolation extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'parking_violations';

    public $timestamps = false;

    protected $primaryKey = 'id'; // Ensure primary key is defined
    public $incrementing = false; // UUIDs are not auto-incrementing
    protected $keyType = 'string'; // UUIDs are stored as strings

    protected $fillable = [
        'violation_id',
        'reported_by',
        'violator_classification',
        'image_url_front',
        'image_url_back',
        'location_latitude',
        'location_longitude',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->{$model->getKeyName()})) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });
    }

    // Define the relationship to Violation
    public function violation()
    {
        return $this->belongsTo(Violation::class, 'violation_id');
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class, 'reported_by');
    }
}
