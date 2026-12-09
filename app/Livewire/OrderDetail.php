<?php

namespace App\Livewire;

use App\Models\Order;
use App\Models\PaymentAccount;
use Livewire\Component;
use Livewire\WithFileUploads;

class OrderDetail extends Component
{
      use WithFileUploads;

      public Order $order;

      public $paymentProof;

      public function mount(Order $order): void
      {
            $this->order = $order->load('items');
      }

      public function uploadProof(): void
      {
            $this->validate([
                  'paymentProof' => ['required', 'image', 'max:3072'], // Maksimal 3 MB
            ], [
                  'paymentProof.required' => 'Pilih foto bukti transfer/QRIS terlebih dahulu.',
                  'paymentProof.image' => 'File harus berupa gambar (JPG, PNG, atau WebP).',
                  'paymentProof.max' => 'Ukuran gambar maksimal 3 MB.',
            ]);

            $path = $this->paymentProof->store('payment-proofs', 'public');

            $this->order->update([
                  'payment_proof_path' => $path,
                  'payment_status' => 'waiting_verification',
            ]);

            $this->reset('paymentProof');
            $this->order->refresh();

            $this->dispatch('toast', message: 'Bukti pembayaran berhasil dikirim!', type: 'success');
      }

      public function render()
      {
            $paymentAccounts = PaymentAccount::where('is_active', true)
                  ->where('type', $this->order->payment_method)
                  ->get();

            return view('livewire.order-detail', [
                  'paymentAccounts' => $paymentAccounts,
            ]);
      }
}