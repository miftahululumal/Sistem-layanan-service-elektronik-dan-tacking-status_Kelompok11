<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\PaymentChannel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitPaymentProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === Role::Customer;
    }

    public function rules(): array
    {
        // Bank / e-wallet / QRIS wajib bukti. "Bayar di toko" cukup konfirmasi (tanpa bukti & nominal).
        $channel = ctype_digit((string) $this->input('payment_channel_id')) ? PaymentChannel::find($this->input('payment_channel_id')) : null;
        $needsProof = ! $channel || $channel->type->requiresProof();

        return [
            'payment_channel_id' => ['required', 'integer', Rule::exists('payment_channels', 'id')->where('is_active', true)],
            'amount' => [Rule::requiredIf($needsProof), 'nullable', 'numeric', 'gt:0', 'max:999999999'],
            'sender_name' => [Rule::requiredIf($needsProof), 'nullable', 'string', 'min:3', 'max:100', 'regex:/^[\pL\pN\s.,\'\-\/&()]+$/u'],
            'transfer_at' => ['nullable', 'date', 'before_or_equal:now'],
            // screenshot bukti: hanya gambar, maks 4 MB, dimensi dibatasi (cegah beban memori)
            'proof' => [Rule::requiredIf($needsProof), 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=4000,max_height=5000'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'payment_channel_id' => 'metode pembayaran', 'amount' => 'nominal', 'sender_name' => 'nama pengirim',
            'transfer_at' => 'waktu pembayaran', 'proof' => 'bukti pembayaran', 'note' => 'catatan',
        ];
    }
}
