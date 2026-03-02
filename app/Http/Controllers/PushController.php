<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PushController extends Controller
{
    public function restTimer(Request $request): JsonResponse
    {
        $request->validate([
            'seconds'         => 'required|integer|min:1|max:600',
            'subscription_id' => 'required|string',
        ]);

        $appId = config('services.onesignal.app_id');
        $apiKey = config('services.onesignal.api_key');

        if (!$appId || !$apiKey) {
            Log::error('[BBG] OneSignal config manquante', [
                'has_app_id' => (bool) $appId,
                'has_api_key' => (bool) $apiKey,
            ]);

            return response()->json([
                'ok' => false,
                'error' => 'OneSignal non configure',
            ], 500);
        }

        $response = Http::timeout(8)->withHeaders([
            'Authorization' => 'Key ' . $apiKey,
            'Content-Type'  => 'application/json',
        ])->post('https://onesignal.com/api/v1/notifications', [
            'app_id'                   => $appId,
            'target_channel'           => 'push',
            'include_subscription_ids' => [$request->subscription_id],
            'headings'                 => ['en' => 'Finito la pause ! 🧌'],
            'contents'                 => ['en' => 'Ta récup est terminée 💪'],
            'send_after'               => now()->addSeconds($request->seconds)->format('Y-m-d H:i:s \G\M\T+0000'),
        ]);

        if ($response->failed()) {
            $oneSignalError = $response->json() ?? ['raw' => $response->body()];

            Log::error('[BBG] OneSignal restTimer failed', [
                'status' => $response->status(),
                'body' => $oneSignalError,
            ]);

            return response()->json([
                'ok' => false,
                'error' => 'OneSignal request failed',
                'status' => $response->status(),
                'onesignal_error' => $oneSignalError,
            ], 502);
        }

        $payload = $response->json() ?? [];
        $notificationId = $payload['id'] ?? null;

        if (!$notificationId) {
            Log::error('[BBG] OneSignal restTimer missing notification id', [
                'status' => $response->status(),
                'body' => $payload,
            ]);

            return response()->json([
                'ok' => false,
                'error' => 'OneSignal no notification id returned',
                'onesignal_error' => $payload,
            ], 502);
        }

        return response()->json([
            'ok'              => true,
            'notification_id' => $notificationId,
        ]);
    }

    public function cancelTimer(Request $request): JsonResponse
    {
        $request->validate(['notification_id' => 'required|string']);

        $appId = config('services.onesignal.app_id');
        $apiKey = config('services.onesignal.api_key');

        if (!$appId || !$apiKey) {
            return response()->json([
                'ok' => false,
                'error' => 'OneSignal non configure',
            ], 500);
        }

        Http::withHeaders([
            'Authorization' => 'Key ' . $apiKey,
        ])->delete('https://onesignal.com/api/v1/notifications/' . $request->notification_id . '?app_id=' . $appId);

        return response()->json(['ok' => true]);
    }
}
