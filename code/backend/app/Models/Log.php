<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;


class Log extends Model
{
    //
    use HasFactory;
    use SoftDeletes;
    protected $table = 'logs';
    protected $primaryKey = 'id';
    protected $keyType = 'string';
    public $incrementing = false;

    // public $timestamps = false;

    protected $fillable = [
        'student_number',
        'has_id',
        'entry_time',
        'remarks',
        'status'
    ];

    protected static function boot(){
        parent::boot();
        static::creating(function ($model) {
            if(empty($model->{$model->getKeyName()})){
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });
    }    

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_number', 'student_number');
    }
}
