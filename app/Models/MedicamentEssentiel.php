<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicamentEssentiel extends Model
{
    public $timestamps = false;

    protected $table = 'medicaments_essentiels';

    protected $fillable = ['nom', 'forme', 'dosage'];
}
