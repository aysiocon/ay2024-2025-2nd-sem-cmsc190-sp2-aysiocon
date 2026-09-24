<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Hash;


class Admin extends Model
{
    //
    use HasFactory;
    use SoftDeletes;
    protected $table = 'admins';
    protected $primaryKey = 'employee_id';
    public $incrementing = false;
    protected $keyType = 'string';
        
    protected $fillable = [
        'employee_id',
        'username',
        'password',
        'full_name',
        'email',
        'role'
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($admin) {
            $admin->password = Hash::make($admin->password);
        });

        static::updating(function ($admin) {
            if ($admin->isDirty('password')) {
                $admin->password = Hash::make($admin->password);
            }
        });
    }

    public function parking_violation()
    {
        return $this->hasMany(ParkingViolation::class);
    }


}
