<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PositionSkill extends Model {
    protected $guarded = [];
    public function position() { return $this->belongsTo(Position::class); }
    public function skill() { return $this->belongsTo(Skill::class); }
}