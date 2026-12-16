<?php

namespace App\Http\Controllers;

use App\Services\ReverseOtpService;
use App\Services\WhatsAppGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WhatsAppWebhookController extends Controller
{
      /**
       * Verifikasi tantangan webhook Meta WhatsApp Cloud API (GET).
       */
      public function verify(Request $request): Response
      {
            $mode = (string) $request->query('hub_mode', $request->query('hub.mode', ''));
            $token = (string) $request->query('hub_verify_token', $request->query('hub.verify_token', ''));
            $challenge = (string) $request->query('hub_challenge', $request->query('hub.challenge', ''));

            $expectedToken = (string) config('whatsapp.cloud_api.verify_token', '');

            if ($mode === 'subscribe' && $expectedToken !== '' && hash_equals($expectedToken, $token)) {
                  return response($challenge, 200)->header('Content-Type', 'text/plain');
            }

            return response('Forbidden', 403);
      }

      /**
       * Terima pesan masuk dari Meta Cloud API atau WAHA (POST).
       */
      public function handle(
            Request $request,
            WhatsAppGatewayService $gateway,
            ReverseOtpService $otpService
      ): JsonResponse {
            if (! $gateway->verifyWebhookSignature($request)) {
                  return response()->json(['status' => 'invalid_signature'], 403);
            }

            $messages = $gateway->extractIncomingMessages($request->all());
            $processed = 0;

            foreach ($messages as $message) {
                  if ($otpService->handleIncomingMessage($message['from'], $message['body']) !== null) {
                        $processed++;
                  }
            }

            return response()->json([
                  'status' => 'ok',
                  'processed' => $processed,
            ]);
      }
}