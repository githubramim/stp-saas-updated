<?php

namespace App\Http\Middleware;

use App\Models\Institute;
use App\Services\Billing\PlanLimitService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks uploads that would push a tenant over its plan storage quota.
 *
 * The check is centralised in the web middleware stack so every upload path
 * (study materials, notices, finance attachments, ID-card photos, profile
 * photos, onboarding logos, public applications) is covered without having to
 * repeat the quota logic in each controller. Requests without files exit
 * immediately, and platform operators are exempt.
 */
class EnforceStorageLimit
{
    public function __construct(private readonly PlanLimitService $limits) {}

    public function handle(Request $request, Closure $next): Response
    {
        $files = $this->flattenFiles($request->allFiles());

        if ($files === []) {
            return $next($request);
        }

        $user = $request->user();

        if ($user && ($user->isSuperAdmin() || ! $user->institute_id)) {
            return $next($request);
        }

        $institute = $user?->institute;

        // Public admission applications carry their target institute in the
        // payload instead of an authenticated session.
        if (! $institute && $request->routeIs('apply.store')) {
            $institute = Institute::find($request->input('institute_id'));
        }

        if (! $institute) {
            return $next($request);
        }

        $bytes = 0;

        foreach ($files as $file) {
            $bytes += (int) $file->getSize();
        }

        if ($this->limits->canStore($institute, $bytes)) {
            return $next($request);
        }

        $message = $this->limits->storageLimitMessage($institute);

        if ($request->expectsJson()) {
            abort(403, $message);
        }

        return back()->withInput()->with('error', $message);
    }

    /**
     * Laravel nests file inputs (files[], documents[photo], ...), so flatten
     * the submitted tree before summing sizes.
     *
     * @param  array<string, mixed>  $files
     * @return array<int, UploadedFile>
     */
    private function flattenFiles(array $files): array
    {
        $flat = [];

        array_walk_recursive($files, function ($file) use (&$flat): void {
            if ($file instanceof UploadedFile) {
                $flat[] = $file;
            }
        });

        return $flat;
    }
}
