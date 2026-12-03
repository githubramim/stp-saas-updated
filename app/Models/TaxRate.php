<?php
namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;

class TaxRate extends Model
{
    use BelongsToInstitute;

    protected $fillable = ['institute_id','name','rate','type','applies_to','is_default','is_active','effective_from','effective_to'];
    protected function casts(): array { return ['rate'=>'decimal:2','is_default'=>'boolean','is_active'=>'boolean']; }
}