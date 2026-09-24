<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    //

    use HasFactory;
    use SoftDeletes;

    protected $table = 'students';
    protected $primaryKey = 'student_number';
    public $incrementing = false;

    public $timestamps = false;
    
    protected $keyType = 'string';
    protected $fillable = [
        'student_number',
        'student_name',
        'enrolled',
    ];

    public function face_encoding() {
        return $this->hasOne(FaceEncoding::class);
    }

    public function log() {
        return $this->hasMany(Log::class);
    }
}
