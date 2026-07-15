<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['provider_configs'])]
class AppSetting extends Model
{
    protected function casts(): array
    {
        return ['provider_configs' => 'array'];
    }
}
