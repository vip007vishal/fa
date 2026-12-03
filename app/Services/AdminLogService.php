<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class AdminLogService
{
    public static function log(string $action, ?string $entityType = null, ?int $entityId = null, ?string $details = null, ?BaseConnection $db = null): void
    {
        $db      = $db ?? Database::connect();
        $session = session();
        $request = service('request');

        $db->table('admin_activity_logs')->insert([
            'user_id'     => $session->get('admin_user_id') ? (int) $session->get('admin_user_id') : null,
            'action'      => substr($action, 0, 120),
            'entity_type' => $entityType ? substr($entityType, 0, 60) : null,
            'entity_id'   => $entityId,
            'details'     => $details,
            'ip_address'  => method_exists($request, 'getIPAddress') ? $request->getIPAddress() : null,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
    }
}
