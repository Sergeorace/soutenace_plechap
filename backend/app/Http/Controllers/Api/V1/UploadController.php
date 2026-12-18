<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Upload générique d'images vers le stockage S3 (logos, bannières, avatars).
 */
class UploadController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'fichier' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'dossier' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9\-_\/]+$/'],
        ]);

        $dossier = $data['dossier'] ?? 'uploads';
        $file = $data['fichier'];
        $ext = $file->getClientOriginalExtension() ?: 'jpg';
        $path = trim($dossier, '/').'/'.Str::uuid().".{$ext}";

        Storage::disk('s3')->put($path, file_get_contents($file->getRealPath()), 'public');

        return response()->json(['url' => Storage::disk('s3')->url($path)], 201);
    }
}
