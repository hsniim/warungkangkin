<?php

namespace App\Livewire\Admin;

use App\Models\PaymentAccount;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class PaymentSettings extends Component
{
    use WithFileUploads;

    // Upload QRIS
    public $qrisImage;
    public string $qrisHolder = 'Warung Kangkin';

    // Tambah Rekening Bank
    public string $bankName = '';
    public string $accountNumber = '';
    public string $accountHolder = 'Warung Kangkin';

    public function mount(): void
    {
        $qris = PaymentAccount::where('type', 'qris')->first();
        if ($qris && $qris->account_holder) {
            $this->qrisHolder = $qris->account_holder;
        }
    }

    public function saveQris(): void
    {
        $this->validate([
            'qrisImage' => ['required', 'image', 'max:3072'],
            'qrisHolder' => ['required', 'string', 'max:100'],
        ], [
            'qrisImage.required' => 'Pilih file gambar QRIS terlebih dahulu.',
            'qrisImage.image' => 'File QRIS harus berupa gambar.',
        ]);

        $qris = PaymentAccount::firstOrCreate(
            ['type' => 'qris'],
            [
                'provider_name' => 'QRIS Warung Kangkin',
                'account_holder' => $this->qrisHolder,
                'is_active' => true,
            ]
        );

        if ($qris->qr_image_path) {
            Storage::disk('public')->delete($qris->qr_image_path);
        }

        $path = $this->qrisImage->store('qris', 'public');

        $qris->update([
            'account_holder' => trim($this->qrisHolder),
            'qr_image_path' => $path,
            'is_active' => true,
        ]);

        $this->reset('qrisImage');
        $this->dispatch('toast', message: 'Gambar QRIS Warung Kangkin berhasil diperbarui.', type: 'success');
    }

    public function addBankAccount(): void
    {
        $this->validate([
            'bankName' => ['required', 'string', 'max:60'],
            'accountNumber' => ['required', 'string', 'max:50'],
            'accountHolder' => ['required', 'string', 'max:100'],
        ], [
            'bankName.required' => 'Nama bank wajib diisi (misal: BCA / BRI).',
            'accountNumber.required' => 'Nomor rekening wajib diisi.',
        ]);

        PaymentAccount::create([
            'type' => 'transfer',
            'provider_name' => strtoupper(trim($this->bankName)),
            'account_number' => trim($this->accountNumber),
            'account_holder' => trim($this->accountHolder),
            'is_active' => true,
        ]);

        $this->reset(['bankName', 'accountNumber']);
        $this->dispatch('toast', message: 'Rekening bank berhasil ditambahkan.', type: 'success');
    }

    public function toggleAccount(int $id): void
    {
        $account = PaymentAccount::findOrFail($id);
        $account->update(['is_active' => ! $account->is_active]);
        $this->dispatch('toast', message: 'Status rekening diperbarui.', type: 'success');
    }

    public function render()
    {
        return view('livewire.admin.payment-settings', [
            'qrisAccount' => PaymentAccount::where('type', 'qris')->first(),
            'bankAccounts' => PaymentAccount::where('type', 'transfer')->latest()->get(),
        ]);
    }
}