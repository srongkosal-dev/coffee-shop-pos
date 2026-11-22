<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Shop settings used on receipts and in the app header. */
class SettingController extends Controller
{
    private const KEYS = ['shop_name', 'shop_address', 'shop_phone', 'currency_symbol', 'receipt_footer'];

    public function index(): JsonResponse
    {
        return response()->json(['data' => $this->current()]);
    }

    /** PUT /settings (admin only) */
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'shop_name' => ['required', 'string', 'max:100'],
            'shop_address' => ['nullable', 'string', 'max:255'],
            'shop_phone' => ['nullable', 'string', 'max:50'],
            'currency_symbol' => ['required', 'string', 'max:5'],
            'receipt_footer' => ['nullable', 'string', 'max:255'],
        ]);

        $old = $this->current();
        foreach (self::KEYS as $key) {
            Setting::put($key, $data[$key] ?? '');
        }
        AuditLogger::log('updated', 'Setting', $old, $this->current());

        return response()->json(['data' => $this->current()]);
    }

    private function current(): array
    {
        $values = Setting::whereIn('key', self::KEYS)->pluck('value', 'key');

        return collect(self::KEYS)->mapWithKeys(fn ($k) => [$k => $values[$k] ?? ''])->all();
    }
}
