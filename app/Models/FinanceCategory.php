<?php
namespace App\Models;
use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;

class FinanceCategory extends Model
{
    use BelongsToBranch;
    protected $fillable = ['institute_id','branch_id','kind','name','coa_account_id','is_system','is_active'];
    protected function casts(): array { return ['is_system'=>'boolean','is_active'=>'boolean']; }
}