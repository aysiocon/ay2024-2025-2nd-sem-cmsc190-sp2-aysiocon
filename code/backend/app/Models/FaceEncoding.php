<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;


class FaceEncoding extends Model
{
    //
    use HasFactory;
    use SoftDeletes;
    
    protected $table = 'face_encodings';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'student_number',
        'encoding',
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
    public function student()
    {
        return $this->belongsTo(Student::class, 'student_number');
    }

    public function setEncodingAttribute($value)
    {
        $this->attributes['encoding'] = json_encode($value, JSON_UNESCAPED_UNICODE);
    }



    public function getEncodingAttribute($value)
    {
        return json_decode($value, true);
    }
}
