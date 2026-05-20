<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * OWASP A09: Security Logging and Monitoring Failures — centralised audit logging.
 */
class AuditService
{
    public function log(string $action, string $description = '', string $severity = 'info', ?int $userId = null): void
    {
        ActivityLog::create([
            'user_id'     => $userId ?? Auth::id(),
            'action'      => substr($action, 0, 255),
            'description' => $description,   // TEXT column — no truncation needed
            'ip_address'  => Request::ip(),
            'user_agent'  => substr((string) Request::userAgent(), 0, 255),
            'severity'    => $severity,
        ]);
    }

    public function info(string $action, string $description = ''): void
    {
        $this->log($action, $description, 'info');
    }

    public function warning(string $action, string $description = ''): void
    {
        $this->log($action, $description, 'warning');
    }

    public function critical(string $action, string $description = ''): void
    {
        $this->log($action, $description, 'critical');
    }
}
