<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class DocumentRequest extends Model {
    use SoftDeletes;
    protected $guarded = [];
    public function user() { return $this->belongsTo(User::class); }
    public function company() { return $this->belongsTo(Company::class); }
    public function approver() { return $this->belongsTo(User::class, "approved_by"); }
}