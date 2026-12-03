<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class PushSubscriptionController extends Controller
{
    /**
     * Registra o actualiza la suscripción Web Push del dispositivo/navegador actual
     * asociada al usuario autenticado (Android PWA y Windows Desktop).
     */
    public function store(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['ok' => false, 'message' => 'No autenticado'], 401);
        }

        $validated = $request->validate([
            'endpoint'         => 'required|url|max:500',
            'keys.p256dh'      => 'required|string|max:255',
            'keys.auth'        => 'required|string|max:255',
            'contentEncoding'  => 'nullable|string|in:aesgcm,aes128gcm',
            'content_encoding' => 'nullable|string|in:aesgcm,aes128gcm',
        ]);

        if (!method_exists($user, 'updatePushSubscription')) {
            return response()->json([
                'ok'      => false,
                'message' => 'Web Push no está disponible en el modelo de usuario.',
            ], 501);
        }

        try {
            $encoding = $validated['contentEncoding']
                ?? $validated['content_encoding']
                ?? 'aes128gcm';

            $user->updatePushSubscription(
                $validated['endpoint'],
                $validated['keys']['p256dh'],
                $validated['keys']['auth'],
                $encoding
            );

            return response()->json(['ok' => true]);
        } catch (\Throwable $e) {
            Log::warning('PushSubscriptionController@store error: ' . $e->getMessage());
            return response()->json([
                'ok'      => false,
                'message' => 'No se pudo guardar la suscripción push.',
            ], 500);
        }
    }

    /**
     * Elimina la suscripción Web Push del dispositivo actual.
     */
    public function destroy(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['ok' => false], 401);
        }

        $endpoint = (string) $request->input('endpoint', '');
        if ($endpoint !== '' && method_exists($user, 'deletePushSubscription')) {
            try {
                $user->deletePushSubscription($endpoint);
            } catch (\Throwable $e) {
                Log::warning('PushSubscriptionController@destroy error: ' . $e->getMessage());
            }
        }

        return response()->json(['ok' => true]);
    }
}
