<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class InsurancePolicy extends Model {
    protected $guarded = [];
    public function company() { return $this->belongsTo(Company::class); }
    public function userInsuranceCards() { return $this->hasMany(UserInsuranceCard::class, "policy_id"); }
}