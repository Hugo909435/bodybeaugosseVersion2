<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PushController extends Controller
{
    public function restTimer(Request $request): JsonResponse
    {
        $request->validate([
            'seconds'         => 'required|integer|min:1|max:600',
            'subscription_id' => 'required|string',
        ]);

        Http::withHeaders([
            'Authorization' => 'Key ' . config('services.onesignal.api_key'),
            'Content-Type'  => 'application/json',
        ])->post('https://onesignal.com/api/v1/notifications', [
            'app_id'                  => config('services.onesignal.app_id'),
            'include_subscription_ids'=> [$request->subscription_id],
            'headings'                => ['en' => "C'est reparti ! 💪"],
            'contents'                => ['en' => "La récupération est terminée — prêt pour la prochaine série ?"],
            'send_after'              => now()->addSeconds($request->seconds)->format('Y-m-d H:i:s \G\M\T+0000'),
        ]);

        return response()->json(['ok' => true]);
    }
}
