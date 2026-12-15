<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class EhsIncident extends Model {
    use SoftDeletes;
    protected $guarded = [];
    public function company() { return $this->belongsTo(Company::class); }
    public function reporter() { return $this->belongsTo(User::class, "reported_by_user_id"); }
}