<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'faculty', 'major', 'education_form', 'course', 'semester', 'credit'])]
class Subject extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'course' => 'integer',
            'semester' => 'integer',
            'credit' => 'decimal:1',
        ];
    }
}
