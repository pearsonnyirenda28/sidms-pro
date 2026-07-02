<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\File;
use App\Services\EncryptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileApiController extends Controller
{
    protected $encryptionService;

    public function __construct(EncryptionService $encryptionService)
    {
        $this->encryptionService = $encryptionService;
        $this->middleware('auth:sanctum');
    }

    public function index(Request $request)
    {
        $files = File::where('uploaded_by', Auth::id())
            ->paginate(20);
        return response()->json($files);
    }

    public function store(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:10240',
            'category' => 'required|string',
            'description' => 'nullable|string',
            'is_public' => 'boolean',
        ]);

        $uploadedFile = $request->file('file');
        $originalName = $uploadedFile->getClientOriginalName();
        $tempPath = $uploadedFile->store('temp');

        $encryptedName = Str::uuid() . '.enc';
        $encryptionMetadata = $this->encryptionService->encryptFile(
            storage_path('app/' . $tempPath),
            $encryptedName
        );

        $fileHash = $this->encryptionService->generateFileHash(storage_path('app/' . $tempPath));

        $file = File::create([
            'uuid' => Str::uuid(),
            'uploaded_by' => Auth::id(),
            'original_name' => $originalName,
            'encrypted_name' => $encryptedName,
            'file_size' => $uploadedFile->getSize(),
            'mime_type' => $uploadedFile->getMimeType(),
            'file_hash' => $fileHash,
            'category' => $request->category,
            'description' => $request->description,
            'is_public' => $request->boolean('is_public'),
            'encryption_iv' => $encryptionMetadata['iv'],
            'encryption_auth_tag' => $encryptionMetadata['auth_tag'],
        ]);

        Storage::delete($tempPath);

        return response()->json($file, 201);
    }

    public function show(File $file)
    {
        if (!$file->canBeAccessedBy(Auth::user())) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }
        return response()->json($file);
    }

    public function download(File $file)
    {
        if (!$file->canBeAccessedBy(Auth::user())) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $tempPath = storage_path('app/temp_' . Str::uuid());
        $this->encryptionService->decryptFile(
            $file->encrypted_name,
            $tempPath,
            $file->encryption_iv,
            $file->encryption_auth_tag
        );

        return response()->download($tempPath, $file->original_name)->deleteFileAfterSend(true);
    }

    public function destroy(File $file)
    {
        if ($file->uploaded_by !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if ($file->encrypted_name && Storage::disk('encrypted')->exists($file->encrypted_name)) {
            $fullPath = Storage::disk('encrypted')->path($file->encrypted_name);
            $this->encryptionService->secureDelete($fullPath);
        }
        $file->delete();

        return response()->json(['message' => 'Deleted']);
    }
}