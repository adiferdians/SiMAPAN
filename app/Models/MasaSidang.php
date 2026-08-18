<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MasaSidang extends Model
{
    use HasFactory;
    protected $table = 'masa_sidang';
    protected $fillable = [
        'nama',
        'start_date',
        'end_date',
        'tahun_sidang',
    ];
}
