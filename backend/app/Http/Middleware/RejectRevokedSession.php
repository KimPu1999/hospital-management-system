<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/** Rejects a browser session after the server-side session registry revokes it. */
final class RejectRevokedSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()) {
            try {
                $row = DB::table('sessions')
                    ->where('user_id', $request->user()->getAuthIdentifier())
                    ->where('session_hash', hash('sha256', $request->session()->getId()))
                    ->first(['revoked_at', 'expires_at']);
                if ($row && ($row->revoked_at !== null || now()->greaterThan($row->expires_at))) {
                    Auth::guard('web')->logout();
                    $request->session()->invalidate();
                    return response()->json([
                        'success' => false,
                        'message' => 'This session is no longer active. Please sign in again.',
                        'code' => 'SESSION_REVOKED',
                    ], 401);
                }
                if ($row) DB::table('sessions')->where('session_hash', hash('sha256', $request->session()->getId()))->update(['last_active_at' => now()]);
            } catch (\Throwable) {
                // A missing/temporarily unavailable registry must not turn into
                // an authorization bypass. Existing authentication remains the
                // source of truth, while settings APIs report their own state.
            }
        }
        return $next($request);
    }
}
