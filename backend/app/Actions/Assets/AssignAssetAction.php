<?php
namespace App\Actions\Assets;
use App\Models\Asset;
use App\Services\AuditLoggerService;
class AssignAssetAction {
    public function __construct(protected AuditLoggerService $logger) {}
    public function execute(Asset $asset, int $userId) {
        $asset->update(["assigned_to" => $userId, "status" => "assigned"]);
        $this->logger->log("asset_assigned", $asset, "Asset assigned to user " . $userId, $userId);
        return $asset;
    }
}