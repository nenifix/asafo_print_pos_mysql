<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'email', 'date_of_birth', 'phone', 'location', 'website', 'notes'])]
class Client extends Model
{
    protected function casts(): array
    {
        return ['date_of_birth' => 'date'];
    }

    public function subaccounts()
    {
        return $this->hasMany(Subaccount::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
