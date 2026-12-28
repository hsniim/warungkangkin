<?php

namespace App\Livewire\Admin;

use App\Models\PaymentAccount;
use App\Services\ImageOptimizerService;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class PaymentSettings extends Component
{
    use WithFileUploads;

    // QRIS
    public string $qrisHolder = 'Warung Kangkin';
    public bool $qrisActive = true;
    public $qrisImage = null;

    // Tambah Rekening Baru
    public string $bankName = '';
    public string $accountNumber = '';
    public string $accountHolder = 'Warung Kangkin';

    // Edit Rekening yang Sudah Ada
    public ?int $editingBankId = null;
    public string $editBankName = '';
    public string $editAccountNumber = '';
    public string $editAccountHolder = '';

    public function mount(): void
    {
        $qris = PaymentAccount::where('type', 'qris')->first();
        if ($qris) {
            $this->qrisHolder = $qris->account_holder;
            $this->qrisActive = (bool) $qris->is_active;
        }
    }

    public function saveQris(ImageOptimizerService $imageOptimizer): void
    {
        $this->validate([
            'qrisHolder' => ['required', 'string', 'max:100'],
            'qrisImage' => ['nullable', 'image', 'max:3072'],
        ]);

        $qris = PaymentAccount::firstOrNew(['type' => 'qris']);
        $qris->provider_name = 'QRIS';
        $qris->account_holder = trim($this->qrisHolder);
        $qris->is_active = $this->qrisActive;

        if ($this->qrisImage) {
            if ($qris->qr_image_path) {
                Storage::disk('public')->delete($qris->qr_image_path);
            }
            $qris->qr_image_path = $imageOptimizer->storeOptimized($this->qrisImage, 'payment-qris', 1200, 100);
        }

        $qris->save();
        \App\Models\AdminAuditLog::record('payment.qris_updated', $qris, [], ['is_active' => (bool) $qris->is_active, 'image_changed' => $this->qrisImage !== null]);
        $this->qrisImage = null;

        $this->dispatch('toast', message: 'Pengaturan QRIS berhasil disimpan.', type: 'success');
    }

    public function addBankAccount(): void
    {
        $this->validate([
            'bankName' => ['required', 'string', 'max:50'],
            'accountNumber' => ['required', 'string', 'max:40'],
            'accountHolder' => ['required', 'string', 'max:100'],
        ], [
            'bankName.required' => 'Nama bank wajib diisi.',
            'accountNumber.required' => 'Nomor rekening wajib diisi.',
        ]);

        $created = PaymentAccount::create([
            'type' => 'transfer',
            'provider_name' => strtoupper(trim($this->bankName)),
            'account_number' => trim($this->accountNumber),
            'account_holder' => trim($this->accountHolder),
            'is_active' => true,
        ]);
        \App\Models\AdminAuditLog::record('payment.bank_added', $created, [], ['provider_name' => $created->provider_name]);

        $this->reset(['bankName', 'accountNumber']);
        $this->dispatch('toast', message: 'Rekening bank berhasil ditambahkan.', type: 'success');
    }

    public function startEditBank(int $id): void
    {
        $bank = PaymentAccount::where('type', 'transfer')->findOrFail($id);
        $this->editingBankId = $bank->id;
        $this->editBankName = $bank->provider_name;
        $this->editAccountNumber = $bank->account_number;
        $this->editAccountHolder = $bank->account_holder;
    }

    public function cancelEditBank(): void
    {
        $this->reset(['editingBankId', 'editBankName', 'editAccountNumber', 'editAccountHolder']);
    }

    public function updateBankAccount(): void
    {
        $this->validate([
            'editBankName' => ['required', 'string', 'max:50'],
            'editAccountNumber' => ['required', 'string', 'max:40'],
            'editAccountHolder' => ['required', 'string', 'max:100'],
        ]);

        $bank = PaymentAccount::where('type', 'transfer')->findOrFail($this->editingBankId);
        $bank->update([
            'provider_name' => strtoupper(trim($this->editBankName)),
            'account_number' => trim($this->editAccountNumber),
            'account_holder' => trim($this->editAccountHolder),
        ]);
        \App\Models\AdminAuditLog::record('payment.bank_updated', $bank, [], ['provider_name' => $bank->provider_name]);

        $this->cancelEditBank();
        $this->dispatch('toast', message: 'Data rekening bank berhasil diperbarui.', type: 'success');
    }

    public function toggleAccount(int $id): void
    {
        $acc = PaymentAccount::findOrFail($id);
        $acc->update(['is_active' => ! $acc->is_active]);
        \App\Models\AdminAuditLog::record('payment.account_toggled', $acc, [], ['is_active' => (bool) $acc->is_active]);

        $this->dispatch('toast', message: 'Status rekening diperbarui.', type: 'success');
    }

    public function deleteBankAccount(int $id): void
    {
        $deleted = PaymentAccount::where('type', 'transfer')->findOrFail($id);
        \App\Models\AdminAuditLog::record('payment.bank_deleted', $deleted, ['provider_name' => $deleted->provider_name]);
        $deleted->delete();
        if ($this->editingBankId === $id) {
            $this->cancelEditBank();
        }
        $this->dispatch('toast', message: 'Rekening bank dihapus.', type: 'success');
    }

    public function render()
    {
        return view('livewire.admin.payment-settings', [
            'qrisAccount' => PaymentAccount::where('type', 'qris')->first(),
            'bankAccounts' => PaymentAccount::where('type', 'transfer')->latest()->get(),
        ]);
    }
}