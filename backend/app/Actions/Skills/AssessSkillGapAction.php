<?php
namespace App\Actions\Skills;
use App\Models\Position;
use App\Models\User;
class AssessSkillGapAction {
    public function execute(User $user, Position $position) {
        $required = $position->positionSkills()->with("skill")->get();
        $userSkills = $user->userSkills()->pluck("current_level", "skill_id");
        $gaps = [];
        foreach($required as $req) {
            $current = $userSkills[$req->skill_id] ?? 0;
            if($current < $req->required_level) {
                $gaps[] = [
                    "skill" => $req->skill->name,
                    "required" => $req->required_level,
                    "current" => $current,
                    "gap" => $req->required_level - $current
                ];
            }
        }
        return $gaps;
    }
}