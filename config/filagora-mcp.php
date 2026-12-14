<?php

use App\Http\Middleware\EnsureSubsystemIsAvailable;
use App\Http\Middleware\FrontendMaintenanceMode;

// Only what differs from the package's config. It stays off until FILAGORA_MCP_ENABLED is set.
return [
    // The endpoint is outside the web group and SubsystemRoutes, so both maintenance switches are added here.
    'middleware' => [
        FrontendMaintenanceMode::class,
        EnsureSubsystemIsAvailable::class.':forums',
    ],
];
