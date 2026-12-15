<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class UserInsuranceCard extends Model {
    protected $guarded = [];
    public function user() { return $this->belongsTo(User::class); }
    public function policy() { return $this->belongsTo(InsurancePolicy::class, "policy_id"); }
}