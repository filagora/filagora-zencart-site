<?php

namespace App\Http\Middleware;

use Closure;
use Filagora\Plugins\Support\Gates;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Livewire has one size limit for every temporary upload, 12 MB by default. A plugin moderator
 * replacing a release's file needs the size members may submit; everyone else keeps the default.
 */
class AllowLargerUploadsForPluginModerators
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Gate::allows(Gates::MODERATE)) {
            config(['livewire.temporary_file_upload.rules' => [
                'required', 'file', 'max:'.(int) config('filagora-plugins.api.max_upload_kb', 102400),
            ]]);
        }

        return $next($request);
    }
}
