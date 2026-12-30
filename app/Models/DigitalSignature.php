<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class DigitalSignature extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'signature_image', 'certificate_no'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Encode an uploaded signature image into a persistent base64 data URI.
     */
    public static function encodeUploadedImage(UploadedFile $file): string
    {
        $mime = $file->getMimeType() ?: 'image/png';
        $contents = file_get_contents($file->getRealPath());

        return 'data:' . $mime . ';base64,' . base64_encode($contents);
    }

    /**
     * Delete a legacy public-disk signature file if the stored value is a file path.
     */
    public static function deleteLegacyFile(?string $value): void
    {
        if ($value && !str_starts_with($value, 'data:') && !str_starts_with($value, 'http')) {
            Storage::disk('public')->delete($value);
        }
    }
}
