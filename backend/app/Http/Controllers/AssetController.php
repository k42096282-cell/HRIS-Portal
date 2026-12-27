<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\Asset;
use App\Actions\Assets\AssignAssetAction;
class AssetController extends Controller {
    public function index() { return response()->json(Asset::all()); }

    public function store(Request $request) {
        $validated = $request->validate([
            "type" => "nullable|string|max:100",
            "category" => "nullable|string|max:100",
            "name" => "nullable|string|max:255",
            "serial_number" => "nullable|string|max:255",
        ]);
        $asset = Asset::create([
            "name" => $validated["name"] ?? $validated["type"] ?? "Asset Request",
            "category" => $validated["category"] ?? $validated["type"] ?? "General",
            "serial_number" => $validated["serial_number"] ?? ("REQ-" . strtoupper(substr(uniqid(), -6))),
            "status" => "requested",
            "assigned_to" => $request->user()->id,
        ]);
        return response()->json(["message" => "تم تقديم طلب العهدة بنجاح.", "asset" => $asset], 201);
    }

    public function update(Request $request, Asset $asset) {
        $validated = $request->validate([
            "status" => "required|string|in:assigned,returned,available,maintenance,requested",
        ]);
        $asset->update(["status" => $validated["status"]]);
        return response()->json(["message" => "تم تحديث حالة العهدة بنجاح.", "asset" => $asset]);
    }

    public function assign(Request $request, Asset $asset, AssignAssetAction $action) {
        $validated = $request->validate(["user_id" => "required|integer"]);
        return response()->json($action->execute($asset, $validated["user_id"]));
    }
}