<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\SecureUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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

        $path = SecureUpload::storePublic($data['fichier'], $dossier);

        return response()->json(['url' => Storage::disk('s3')->url($path)], 201);
    }
}
