<?php

namespace App\Http\Controllers;

use App\Services\WasaplaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WasaplaWebhookController extends Controller
{
    public function handle(Request $request, WasaplaService $wasapla): JsonResponse
    {
        $token = $request->header('X-Bot-Token');
        if (! $wasapla->verifyWebhookToken($token)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized',
            ], 401);
        }

        $payload = $request->json()->all();
        $event = $payload['event'] ?? null;
        $fromMe = (bool) data_get($payload, 'data.key.fromMe', false);

        if ($event === 'messages.upsert' && ! $fromMe) {
            $remoteJid = (string) data_get($payload, 'data.key.remoteJid', '');
            $senderPhone = explode('@', $remoteJid)[0] ?? '';

            Log::info('Wasapla inbound webhook diterima', [
                'event' => $event,
                'instance_id' => $payload['instance_id'] ?? null,
                'sender_suffix' => strlen($senderPhone) >= 4 ? substr($senderPhone, -4) : null,
                'has_message' => ! empty(data_get($payload, 'data.message')),
            ]);
        }

        return response()->json(['status' => 'ok']);
    }
}
