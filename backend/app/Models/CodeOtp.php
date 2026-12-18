<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;

class CodeOtp extends BaseModel
{
    protected $table = 'code_otp';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'expire_le' => 'datetime',
            'cree_le' => 'datetime',
        ];
    }
}
