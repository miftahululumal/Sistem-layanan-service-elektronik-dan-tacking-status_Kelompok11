<?php

namespace App\Support;

/**
 * Validasi payload QRIS statis milik toko (standar EMVCo / QRIS Bank Indonesia).
 *
 * Payload = teks hasil scan gambar QRIS toko (mis. "00020101021126...6304ABCD").
 * Konversi ke QRIS dinamis (nominal otomatis) dilakukan di browser (public/pay-manual.js)
 * dengan algoritma yang sama: ubah tag 01 menjadi "12", sisipkan tag 54 (nominal), hitung ulang CRC16.
 */
final class Qris
{
    /** CRC16/CCITT-FALSE (poly 0x1021, init 0xFFFF) -> 4 karakter hex kapital. */
    public static function crc16(string $s): string
    {
        $crc = 0xFFFF;
        $len = strlen($s);
        for ($i = 0; $i < $len; $i++) {
            $crc ^= ord($s[$i]) << 8;
            for ($b = 0; $b < 8; $b++) {
                $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
                $crc &= 0xFFFF;
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }

    /** @return array<string,string>|null  tag => nilai, atau null bila struktur TLV rusak */
    public static function parse(string $payload): ?array
    {
        $tags = [];
        $i = 0;
        $n = strlen($payload);
        while ($i < $n) {
            if ($i + 4 > $n) {
                return null;
            }
            $tag = substr($payload, $i, 2);
            $lenStr = substr($payload, $i + 2, 2);
            if (! ctype_digit($tag) || ! ctype_digit($lenStr)) {
                return null;
            }
            $len = (int) $lenStr;
            if ($i + 4 + $len > $n) {
                return null;
            }
            $tags[$tag] = substr($payload, $i + 4, $len);
            $i += 4 + $len;
        }

        return $tags;
    }

    /** Pesan galat (bahasa Indonesia) bila payload bukan QRIS statis yang valid; null bila valid. */
    public static function validateStatic(string $payload): ?string
    {
        if (! preg_match('/^[\x20-\x7E]{40,700}$/', $payload) || ! str_starts_with($payload, '000201')) {
            return 'Teks QRIS tidak valid. Salin seluruh teks hasil scan gambar QRIS (diawali 000201).';
        }
        if (! preg_match('/6304([0-9A-F]{4})$/', $payload, $m)) {
            return 'Teks QRIS tidak lengkap (kode pengaman CRC di bagian akhir tidak ditemukan).';
        }
        if (self::crc16(substr($payload, 0, -4)) !== $m[1]) {
            return 'Teks QRIS rusak atau terpotong (CRC tidak cocok). Salin ulang dengan lengkap.';
        }
        $tags = self::parse($payload);
        if ($tags === null) {
            return 'Struktur teks QRIS tidak dikenali.';
        }
        if (($tags['58'] ?? null) !== 'ID') {
            return 'Ini bukan QRIS Indonesia.';
        }
        if (($tags['01'] ?? null) === '12' || isset($tags['54'])) {
            return 'QRIS ini sudah berisi nominal (dinamis). Gunakan QRIS statis toko, tanpa nominal.';
        }
        if (($tags['01'] ?? null) !== '11') {
            return 'Jenis QRIS tidak dikenali (harus QRIS statis).';
        }

        return null;
    }
}
