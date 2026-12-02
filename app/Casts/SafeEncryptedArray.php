<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

/**
 * Like Laravel's "encrypted:array", but a value that was encrypted with a different APP_KEY
 * reads as an empty array (and is logged) instead of crashing the page. Saving the setting
 * again re-encrypts it with the current key.
 */
class SafeEncryptedArray implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        try {
            $decoded = json_decode(Crypt::decryptString($value), true);

            return is_array($decoded) ? $decoded : [];
        } catch (DecryptException) {
            Log::warning('Encrypted value could not be decrypted with the current APP_KEY; re-enter it in the admin.', [
                'model' => $model::class, 'id' => $model->getKey(), 'attribute' => $key,
            ]);

            return [];
        }
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : Crypt::encryptString(json_encode($value));
    }
}
