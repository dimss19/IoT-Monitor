<?php


namespace App\Models;


use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class RelayControl extends Model
{
    use HasFactory;


    protected $table = 'relay_controls';


    protected $fillable = [
        'relay_control',
        'status',
    ];
}
