<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\UserSkill;
use App\Models\Position;
use App\Actions\Skills\AssessSkillGapAction;
class SkillsLmsController extends Controller {
    public function userSkills(Request $request) { return response()->json($request->user()->userSkills()->with("skill")->get()); }
    public function skillGap(Request $request, AssessSkillGapAction $action) {
        $position = Position::find($request->user()->position_id);
        if(!$position) return response()->json(["error" => "No position found"], 404);
        return response()->json($action->execute($request->user(), $position));
    }
}