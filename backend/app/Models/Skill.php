<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Skill extends Model {
    protected $guarded = [];
    public function positionSkills() { return $this->hasMany(PositionSkill::class); }
    public function userSkills() { return $this->hasMany(UserSkill::class); }
}