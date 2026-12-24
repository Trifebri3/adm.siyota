<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class AppSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public const KEY_LETTER_NEXT_NUMBER = 'letter_next_number';
    public const KEY_LETTER_PADDING = 'letter_number_padding';

    public static function getValue(string $key, mixed $default = null): mixed
    {
        try {
            if (!Schema::hasTable('app_settings')) {
                return $default;
            }
            $row = static::where('key', $key)->first();
            return $row ? $row->value : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    public static function setValue(string $key, mixed $value): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => (string) $value]
        );
    }

    /**
     * Ambil nomor urut surat berikutnya sesuai pengaturan Admin.
     */
    public static function getNextLetterNumber(): int
    {
        $configured = static::getValue(self::KEY_LETTER_NEXT_NUMBER);
        if ($configured !== null && is_numeric($configured) && (int) $configured >= 1) {
            return (int) $configured;
        }

        return max(1, Document::count() + 1);
    }

    public static function getLetterPadding(): int
    {
        $pad = (int) static::getValue(self::KEY_LETTER_PADDING, 4);
        return max(2, min(6, $pad));
    }

    public static function formatLetterSequence(int $number): string
    {
        return str_pad((string) $number, static::getLetterPadding(), '0', STR_PAD_LEFT);
    }

    /**
     * Naikkan counter nomor surat otomatis setelah 1 surat diterbitkan.
     */
    public static function advanceLetterNumber(?int $usedNumber = null): int
    {
        $current = static::getNextLetterNumber();
        $next = max($current + 1, ($usedNumber !== null ? $usedNumber + 1 : $current + 1));

        if (Schema::hasTable('app_settings')) {
            static::setValue(self::KEY_LETTER_NEXT_NUMBER, $next);
        }

        return $next;
    }
}
