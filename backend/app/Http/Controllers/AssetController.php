<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\Asset;
use App\Actions\Assets\AssignAssetAction;
class AssetController extends Controller {
    public function index() { return response()->json(Asset::all()); }
    public function assign(Request $request, Asset $asset, AssignAssetAction $action) {
        $validated = $request->validate(["user_id" => "required|integer"]);
        return response()->json($action->execute($asset, $validated["user_id"]));
    }
}