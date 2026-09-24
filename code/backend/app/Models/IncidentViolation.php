<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class IncidentViolation extends Model
{
    //
    use HasFactory;
    use SoftDeletes;


    protected $table = "incident_violations";

    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';
    
    public $timestamps = false;

    protected $fillable = [
        'violation_id',
        'snapshot',
        'location',
    ];

    protected static function boot(){
        parent::boot();
        static::creating(function ($model) {
            if(empty($model->{$model->getKeyName()})){
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });
    }

      // Define the relationship to Violation
      public function violation()
      {
          return $this->belongsTo(Violation::class, 'violation_id');
      }
}
