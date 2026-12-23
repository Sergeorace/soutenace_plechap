<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\File\UploadedFile as SymfonyUploadedFile;

/**
 * Stockage sécurisé des images uploadées : vérifie le contenu réel
 * (getimagesize, pas seulement l'extension cliente), force l'extension
 * depuis le MIME détecté et nomme le fichier en UUID (non exécutable,
 * non devinable).
 */
class SecureUpload
{
    private const MIME_EXT = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Valide le fichier et retourne le chemin de stockage.
     *
     * @throws ValidationException si le contenu n'est pas une image autorisée
     */
    public static function storePublic(UploadedFile|SymfonyUploadedFile $file, string $dossier, string $field = 'fichier'): string
    {
        $realPath = $file->getRealPath();
        $info = $realPath ? @getimagesize($realPath) : false;
        $mime = $info['mime'] ?? null;

        if (! $mime || ! isset(self::MIME_EXT[$mime])) {
            throw ValidationException::withMessages([
                $field => 'Le fichier doit être une image JPEG, PNG ou WebP valide.',
            ]);
        }

        $dossier = trim(preg_replace('#/+#', '/', $dossier), '/');
        abort_if($dossier === '' || str_contains($dossier, '..'), 422, 'Dossier invalide.');

        $path = "{$dossier}/".Str::uuid().'.'.self::MIME_EXT[$mime];

        Storage::disk('s3')->put($path, file_get_contents($realPath), 'public');

        return $path;
    }
}
