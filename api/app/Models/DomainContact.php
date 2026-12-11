<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DomainContact extends Model
{
    protected $guarded = ['*'];

    protected $hidden = [
        'first_name',
        'last_name',
        'organisation',
        'email',
        'telephone',
        'address_line_one',
        'address_line_two',
        'city',
        'region',
        'postal_code',
    ];

    protected function casts(): array
    {
        return [
            'first_name' => 'encrypted',
            'last_name' => 'encrypted',
            'organisation' => 'encrypted',
            'email' => 'encrypted',
            'telephone' => 'encrypted',
            'address_line_one' => 'encrypted',
            'address_line_two' => 'encrypted',
            'city' => 'encrypted',
            'region' => 'encrypted',
            'postal_code' => 'encrypted',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
