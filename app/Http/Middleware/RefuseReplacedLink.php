<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Draw;
use App\Models\Participant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// A link, or a page opened with it, from before the address it was sent to was corrected (see Participant::replaceLink
// and OrganizerEditor::correct): refused, telling to open the one sent since
final class RefuseReplacedLink
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        // The links of the panel hold its draw, sometimes with one of the participants: only the organizer has them
        $owner = $request->route('draw') ?? $request->route('participant');

        if (($owner instanceof Draw || $owner instanceof Participant) && ! $owner->isCurrentLink($request)) {
            return $request->expectsJson()
                ? response()->json(['message' => trans('404.replaced.body')], 410)
                : response()->view('replacedLink', [], 410);
        }

        return $next($request);
    }
}
