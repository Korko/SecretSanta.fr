<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Participant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// A participant's link, or a page opened with it, from before their address was corrected (see
// Participant::replaceLink): refused, telling to open the one sent since
final class RefuseReplacedLink
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $participant = $request->route('participant');

        if ($participant instanceof Participant && ! $participant->isCurrentLink($request)) {
            return $request->expectsJson()
                ? response()->json(['message' => trans('404.replaced.body')], 410)
                : response()->view('replacedLink', [], 410);
        }

        return $next($request);
    }
}
