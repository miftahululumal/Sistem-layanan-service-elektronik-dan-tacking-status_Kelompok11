<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentChannelType;
use App\Http\Controllers\Controller;
use App\Models\PaymentChannel;
use App\Support\Qris;
use App\Support\SafeImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Admin mengatur sendiri nomor rekening / e-wallet / QRIS. Data tidak dihapus, hanya dinonaktifkan. */
class PaymentChannelController extends Controller
{
    public function index()
    {
        return view('admin.payment-channels.channels', [
            'channels' => PaymentChannel::orderBy('sort_order')->orderBy('id')->get(),
            'types' => PaymentChannelType::cases(),
        ]);
    }

    private function rules(string $type, ?PaymentChannel $c): array
    {
        $needsAccount = in_array($type, ['bank', 'ewallet'], true);
        $text = 'regex:/^[\pL\pN\s.,\'\-\/&()]+$/u';

        return [
            'type' => ['required', Rule::in(PaymentChannelType::values())],
            'name' => ['required', 'string', 'max:60', $text],
            'account_name' => [Rule::requiredIf($needsAccount), 'nullable', 'string', 'max:100', $text],
            'account_number' => [Rule::requiredIf($needsAccount), 'nullable', 'string', 'max:40', 'regex:/^[0-9\-\s]{4,40}$/'],
            'qris_payload' => ['nullable', 'string', 'max:700', function ($attr, $value, $fail) use ($type) {
                if ($type === 'qris' && filled($value) && ($err = Qris::validateStatic(trim($value)))) {
                    $fail($err);
                }
            }],
            'qr_image' => [Rule::requiredIf($type === 'qris' && ! $c?->qr_path && ! $c?->qris_payload && blank(request('qris_payload'))), 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=3000,max_height=3000'],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'between:0,999'],
        ];
    }

    public function store(Request $request)
    {
        $d = $request->validate($this->rules((string) $request->input('type'), null));

        $data = collect($d)->except('qr_image')->all();
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = true;
        $data['qris_payload'] = ($d['type'] === 'qris' && filled($d['qris_payload'] ?? null)) ? trim($d['qris_payload']) : null;
        if ($request->hasFile('qr_image') && $d['type'] === 'qris') {
            $data['qr_path'] = SafeImage::store($request->file('qr_image'), 'payment-channels', 'png', 'qr_image');
        }

        PaymentChannel::create($data);

        return back()->with('status', 'Metode pembayaran ditambahkan.');
    }

    public function update(Request $request, PaymentChannel $channel)
    {
        // tipe tidak boleh diubah setelah dibuat (data lama bisa tidak konsisten)
        $rules = $this->rules($channel->type->value, $channel);
        unset($rules['type']);                    // tipe tidak diubah di form ubah
        $d = $request->validate($rules);
        $data = collect($d)->except(['qr_image', 'type'])->all();
        if ($channel->type === PaymentChannelType::Qris) {
            $data['qris_payload'] = filled($d['qris_payload'] ?? null) ? trim($d['qris_payload']) : null;
        } else {
            unset($data['qris_payload']);
        }

        if ($request->hasFile('qr_image') && $channel->type === PaymentChannelType::Qris) {
            $new = SafeImage::store($request->file('qr_image'), 'payment-channels', 'png', 'qr_image');
            if ($channel->qr_path) {
                Storage::disk()->delete($channel->qr_path);
            }
            $data['qr_path'] = $new;
        }
        $data['sort_order'] = $data['sort_order'] ?? 0;

        $channel->update($data);

        return back()->with('status', 'Metode pembayaran diperbarui.');
    }

    public function toggle(PaymentChannel $channel)
    {
        $channel->update(['is_active' => ! $channel->is_active]);

        return back()->with('status', $channel->is_active ? 'Metode diaktifkan.' : 'Metode dinonaktifkan.');
    }

    public function destroy(PaymentChannel $channel)
    {
        $qrPath = $channel->qr_path;
        $channel->delete();

        if ($qrPath) {
            Storage::disk()->delete($qrPath);
        }

        return back()->with('status', 'Metode pembayaran dihapus.');
    }
}
