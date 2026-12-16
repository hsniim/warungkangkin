<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentProofController extends Controller
{
      public function show(Request $request, Order $order): StreamedResponse
      {
            $user = Auth::user();
            $isAdmin = $user !== null && ($user->role === 'admin' || (method_exists($user, 'isAdmin') && $user->isAdmin()));
            $token = (string) $request->query('token', '');

            if (! $isAdmin && ! $order->isAccessibleBy($user, $token)) {
                  abort(403, 'Anda tidak memiliki akses untuk melihat bukti pembayaran ini.');
            }

            $path = ltrim((string) $order->payment_proof_path, '/');
            if ($path === '' || str_contains($path, '..')) {
                  abort(404);
            }

            $preferredDisk = $order->payment_proof_disk ?: 'local';
            $disksToCheck = array_unique([$preferredDisk, 'local', 'public']);

            foreach ($disksToCheck as $disk) {
                  if (Storage::disk($disk)->exists($path)) {
                        return Storage::disk($disk)->response($path, null, [
                              'Cache-Control' => 'private, no-store, max-age=0',
                              'X-Content-Type-Options' => 'nosniff',
                        ]);
                  }
            }

            abort(404, 'File bukti pembayaran tidak ditemukan.');
      }
}