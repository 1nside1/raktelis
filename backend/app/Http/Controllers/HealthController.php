<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    /** Is the app running? Must never touch the database, session or cache. */
    public function app(): JsonResponse
    {
        // Not response()->json(): that helper also loads the session.
        return new JsonResponse(['status' => 'ok']);
    }

    /** Can the app reach the database, and is the search extension installed? */
    public function database(): JsonResponse
    {
        try {
            $hasTrigram = DB::table('pg_extension')->where('extname', 'pg_trgm')->exists();
        } catch (Throwable $error) {
            report($error); // details go to the log, not to the visitor

            return response()->json(['status' => 'error', 'database' => 'unavailable'], 503);
        }

        return response()->json([
            'status' => 'ok',
            'database' => 'connected',
            'pg_trgm' => $hasTrigram,
        ]);
    }
}
