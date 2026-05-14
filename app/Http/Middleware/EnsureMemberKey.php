<?php

namespace App\Http\Middleware;

use App\Models\Member;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lightweight member identification for the challenge (full auth is out of scope).
 *
 * The route binds {member} from the URL; the client must also send the matching
 * API key in the X-Member-Key header. The two are compared with hash_equals to
 * avoid timing-based discovery of valid keys.
 */
class EnsureMemberKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $member = $request->route('member');

        if (! $member instanceof Member) {
            return response()->json(['message' => 'Member context required.'], 401);
        }

        $provided = (string) $request->header('X-Member-Key', '');

        if ($provided === '' || ! hash_equals($member->api_key, $provided)) {
            return response()->json(['message' => 'Invalid member key.'], 401);
        }

        return $next($request);
    }
}
