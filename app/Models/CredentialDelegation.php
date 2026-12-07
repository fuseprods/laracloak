<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CredentialDelegation extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'destination', 'destination_hash', 'method'];

    protected $casts = ['destination' => 'encrypted'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
