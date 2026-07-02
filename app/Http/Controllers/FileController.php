<?php

namespace App\Http\Controllers;

use App\Models\File as FileModel;
use App\Models\User;
use App\Services\EncryptionService;
use App\Services\AIService;
use App\Services\VirusScanService;
use App\Jobs\ProcessDocumentAI;
use App\Events\FileShared;
use App\Notifications\FileSharedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class FileController extends Controller
{
    protected EncryptionService $encryptionService;
    protected AIService $aiService;

    public function __construct(EncryptionService $encryptionService, AIService $aiService)
    {
        $this->encryptionService = $encryptionService;
        $this->aiService = $aiService;
    }

    public function index(Request $request): Response
    {
        $user = Auth::user();
        $files = FileModel::accessibleBy($user->id)
            ->when($request->search, fn($q) => $q->where('original_name', 'like', "%{$request->search}%"))
            ->when($request->category, fn($q) => $q->where('category', $request->category))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Files/Index', [
            'files' => $files,
            'filters' => $request->only(['search', 'category']),
        ]);
    }

    public function showUpload(): Response
    {
        return Inertia::render('Files/Upload');
    }

    public function upload(Request $request)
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

        // Virus scan (if enabled)
        if (env('ENABLE_VIRUS_SCAN', false)) {
            $virusScan = new VirusScanService();
            if (!$virusScan->scan(storage_path('app/' . $tempPath))) {
                Storage::delete($tempPath);
                return back()->withErrors(['file' => 'File contains a virus and was rejected.']);
            }
        }

        $encryptedName = Str::uuid() . '.enc';
        $encryptionMetadata = $this->encryptionService->encryptFile(
            storage_path('app/' . $tempPath),
            $encryptedName
        );

        $fileHash = $this->encryptionService->generateFileHash(storage_path('app/' . $tempPath));

        // Duplicate prevention: same user, same hash -> reject
        $existingDuplicate = FileModel::where('uploaded_by', Auth::id())
            ->where('file_hash', $fileHash)
            ->first();

        if ($existingDuplicate) {
            Storage::delete($tempPath);
            return back()->withErrors(['file' => 'A file with identical content already exists. Duplicate upload not allowed.']);
        }

        // Versioning: same user, same name, different content -> new version
        $previous = FileModel::where('uploaded_by', Auth::id())
            ->where('original_name', $originalName)
            ->where('file_hash', '!=', $fileHash)
            ->latest()
            ->first();

        $parentId = null;
        $versionNumber = 1;
        if ($previous) {
            $parentId = $previous->parent_file_id ?? $previous->id;
            $versionNumber = $previous->version_number + 1;
        }

        $file = FileModel::create([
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
            'parent_file_id' => $parentId,
            'version_number' => $versionNumber,
        ]);

        Storage::delete($tempPath);
        ProcessDocumentAI::dispatch($file);
        activity('file')->causedBy(Auth::user())->performedOn($file)->log('File uploaded');

        return redirect()->route('files.index')->with('success', 'File uploaded. AI processing will happen in the background.');
    }

    public function show(FileModel $file): Response
    {
        if (!$file->canBeAccessedBy(Auth::user())) abort(403);
        return Inertia::render('Files/Show', ['file' => $file]);
    }

    public function download(FileModel $file)
    {
        if (!$file->canBeAccessedBy(Auth::user())) abort(403);
        if ($file->isExpired()) abort(410);

        try {
            $tempPath = storage_path('app/temp_' . Str::uuid());
            $this->encryptionService->decryptFile(
                $file->encrypted_name,
                $tempPath,
                $file->encryption_iv,
                $file->encryption_auth_tag
            );
            return response()->download($tempPath, $file->original_name, [
                'Content-Type' => $file->mime_type,
                'X-Content-Type-Options' => 'nosniff',
            ])->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            Log::error('File download failed: ' . $e->getMessage());
            abort(500, 'Download failed.');
        }
    }

    public function preview(FileModel $file)
    {
        if (!$file->canBeAccessedBy(Auth::user())) abort(403);
        if ($file->isExpired()) abort(410);

        try {
            $tempPath = storage_path('app/temp_' . Str::uuid());
            $this->encryptionService->decryptFile(
                $file->encrypted_name,
                $tempPath,
                $file->encryption_iv,
                $file->encryption_auth_tag
            );
            return response()->file($tempPath, [
                'Content-Type' => $file->mime_type,
                'Content-Disposition' => 'inline; filename="' . $file->original_name . '"',
            ])->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            Log::error('File preview failed: ' . $e->getMessage());
            abort(500, 'Preview failed.');
        }
    }

    public function delete(FileModel $file)
    {
        if ($file->uploaded_by !== Auth::id() && !$this->userIsAdmin()) abort(403);

        if ($file->encrypted_name && Storage::disk('encrypted')->exists($file->encrypted_name)) {
            $fullPath = Storage::disk('encrypted')->path($file->encrypted_name);
            $this->encryptionService->secureDelete($fullPath);
        }
        $file->secure_deleted_at = now();
        $file->public_link_token = null;
        $file->public_link_expires_at = null;
        $file->public_link_password = null;
        $file->save();
        $file->delete();

        return to_route('files.index')->with('success', 'File securely deleted.');
    }

    public function search(Request $request)
    {
        $results = FileModel::where('uploaded_by', Auth::id())
            ->where('original_name', 'like', "%{$request->q}%")
            ->limit(10)
            ->get();
        return response()->json($results);
    }

    public function getSummary(FileModel $file)
    {
        if (!$file->canBeAccessedBy(Auth::user())) abort(403);
        if ($file->ai_summary) {
            return response()->json(['summary' => $file->ai_summary]);
        }
        return response()->json(['summary' => 'AI summary generation is queued. Please refresh later.']);
    }

    public function aiChat(Request $request, FileModel $file)
    {
        if (!$file->canBeAccessedBy(Auth::user())) abort(403);
        $prompt = $request->input('prompt');
        if (!$prompt) return response()->json(['error' => 'Missing prompt'], 400);

        $documentText = $this->getDecryptedContent($file);
        try {
            $response = $this->aiService->chat($prompt, $documentText);
            return response()->json(['response' => $response]);
        } catch (\Exception $e) {
            Log::error('AI Chat error: ' . $e->getMessage());
            return response()->json(['error' => 'AI chat failed.'], 500);
        }
    }

    public function smartSearch(Request $request)
    {
        $query = $request->input('q');
        if (!$query) return response()->json(['results' => []]);

        $user = Auth::user();
        $files = FileModel::accessibleBy($user->id)->get(['id', 'original_name', 'description', 'category', 'ai_tags', 'created_at']);

        $interpretation = $this->aiService->interpretSearchQuery($query);
        $filtered = $files->filter(function ($file) use ($interpretation) {
            if (!empty($interpretation['category']) && $file->category !== $interpretation['category']) return false;
            $keywords = $interpretation['keywords'] ?? [];
            if (!empty($keywords)) {
                $text = strtolower($file->original_name . ' ' . ($file->description ?? '') . ' ' . implode(' ', $file->ai_tags ?? []));
                $match = false;
                foreach ($keywords as $keyword) {
                    if (str_contains($text, strtolower($keyword))) { $match = true; break; }
                }
                if (!$match) return false;
            }
            if (!empty($interpretation['dateRange']) && isset($interpretation['dateRange']['from'], $interpretation['dateRange']['to'])) {
                $created = $file->created_at->toDateString();
                if ($created < $interpretation['dateRange']['from'] || $created > $interpretation['dateRange']['to']) return false;
            }
            return true;
        });
        return response()->json(['results' => $filtered->values(), 'interpretation' => $interpretation]);
    }

    public function versions(FileModel $file)
    {
        if (!$file->canBeAccessedBy(Auth::user())) abort(403);
        $rootId = $file->parent_file_id ?? $file->id;
        $versions = FileModel::where(function ($q) use ($rootId) {
            $q->where('id', $rootId)->orWhere('parent_file_id', $rootId);
        })->orderBy('version_number')->get(['id', 'original_name', 'file_size', 'created_at', 'version_number']);
        return response()->json($versions);
    }

    public function generatePublicLink(Request $request, FileModel $file)
    {
        if ($file->uploaded_by !== Auth::id() && !$this->userIsAdmin()) abort(403);
        $request->validate(['expires_in_days' => 'nullable|integer|min:1|max:30', 'password' => 'nullable|string|min:4']);
        $token = bin2hex(random_bytes(32));
        $expiresAt = now()->addDays($request->expires_in_days ?? 7);
        $file->public_link_token = $token;
        $file->public_link_expires_at = $expiresAt;
        $file->public_link_password = $request->password ? Hash::make($request->password) : null;
        $file->save();
        return response()->json(['url' => route('files.public-download', $token), 'expires_at' => $expiresAt->toDateTimeString()]);
    }

    public function revokePublicLink(FileModel $file)
    {
        if ($file->uploaded_by !== Auth::id() && !$this->userIsAdmin()) abort(403);
        $file->public_link_token = null;
        $file->public_link_expires_at = null;
        $file->public_link_password = null;
        $file->save();
        return back()->with('success', 'Public link revoked.');
    }

    /**
     * Handle public download requests (both GET and POST).
     * - GET:  If password is required and session not unlocked → show password form.
     * - POST: Verify password, set session flag, then redirect to GET (or directly download).
     * - After unlock, subsequent GET requests download the file directly.
     */
    public function publicDownload(Request $request, string $token)
    {
        // 1. Find and validate file
        $file = FileModel::where('public_link_token', $token)->firstOrFail();
        if ($file->public_link_expires_at && $file->public_link_expires_at < now()) {
            abort(410, 'This link has expired.');
        }

        // 2. Check if password is required
        $hasPassword = !is_null($file->public_link_password);

        // 3. Session unlock mechanism
        $unlockKey = 'unlocked_public_file_' . $file->id;
        $isUnlocked = session()->get($unlockKey, false);

        // 4. If no password OR already unlocked → serve the file
        if (!$hasPassword || $isUnlocked) {
            return $this->serveDecryptedFile($file);
        }

        // 5. Handle POST request (password submission)
        if ($request->isMethod('post')) {
            $request->validate([
                'password' => 'required|string',
            ]);

            if (Hash::check($request->password, $file->public_link_password)) {
                // Correct password: store session flag and redirect to the same GET route
                session()->put($unlockKey, true);
                // Redirect to avoid re-submission on refresh
                return redirect()->route('files.public-download', $token);
            }

            // Incorrect password: return to form with error
            return back()->withErrors(['password' => 'The provided password is incorrect.'])->withInput();
        }

        // 6. GET request with password required and not yet unlocked → show password form
        return view('public-file-password', [
            'token' => $token,
            'actionUrl' => route('files.public-download', $token),
        ]);
    }

    /**
     * Helper to decrypt and serve the file for download.
     */
    private function serveDecryptedFile(FileModel $file)
    {
        try {
            $tempPath = storage_path('app/temp_' . Str::uuid());
            $this->encryptionService->decryptFile(
                $file->encrypted_name,
                $tempPath,
                $file->encryption_iv,
                $file->encryption_auth_tag
            );
            return response()->download($tempPath, $file->original_name, [
                'Content-Type' => $file->mime_type,
                'X-Content-Type-Options' => 'nosniff',
            ])->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            Log::error('Public download failed: ' . $e->getMessage());
            abort(500, 'Unable to retrieve the file.');
        }
    }

    // Sharing methods
    public function searchUsers(Request $request, FileModel $file)
    {
        $search = $request->get('q');
        $users = User::where('id', '!=', Auth::id())
            ->where(function ($q) use ($search) {
                $q->where('email', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%");
            })
            ->limit(10)
            ->get(['id', 'email', 'username', 'name']);
        return response()->json($users);
    }

    public function share(Request $request, FileModel $file)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'permission' => 'required|in:read,write',
            'expires_at' => 'nullable|date|after:now',
        ]);
        if ($file->uploaded_by !== Auth::id() && !$this->userIsAdmin()) abort(403);
        $file->sharedWith()->syncWithoutDetaching([$request->user_id => [
            'permission' => $request->permission,
            'expires_at' => $request->expires_at,
        ]]);
        $sharedWithUser = User::find($request->user_id);
        event(new FileShared($file, Auth::user(), $sharedWithUser));
        $sharedWithUser->notify(new FileSharedNotification($file, Auth::user()));
        return back()->with('success', 'File shared successfully.');
    }

    public function unshare(FileModel $file, User $user)
    {
        if ($file->uploaded_by !== Auth::id() && !$this->userIsAdmin()) abort(403);
        $file->sharedWith()->detach($user->id);
        return back()->with('success', 'Share removed.');
    }

    // Bulk operations
    public function bulkDelete(Request $request)
    {
        $ids = $request->input('file_ids', []);
        if (empty($ids)) return back()->withErrors('No files selected.');
        $files = FileModel::whereIn('id', $ids)->where('uploaded_by', Auth::id())->get();
        foreach ($files as $file) {
            if ($file->encrypted_name && Storage::disk('encrypted')->exists($file->encrypted_name)) {
                $this->encryptionService->secureDelete(Storage::disk('encrypted')->path($file->encrypted_name));
            }
            $file->delete();
        }
        return redirect()->route('files.index')->with('success', count($files) . ' files deleted.');
    }

    public function bulkShare(Request $request)
    {
        $ids = $request->input('file_ids', []);
        $userId = $request->input('user_id');
        if (empty($ids) || !$userId) return back()->withErrors('Invalid request.');
        $files = FileModel::whereIn('id', $ids)->where('uploaded_by', Auth::id())->get();
        foreach ($files as $file) {
            $file->sharedWith()->syncWithoutDetaching([$userId => [
                'permission' => $request->input('permission', 'read'),
                'expires_at' => $request->input('expires_at'),
            ]]);
        }
        return back()->with('success', count($files) . ' files shared.');
    }

    public function bulkCategory(Request $request)
    {
        $ids = $request->input('file_ids', []);
        $category = $request->input('category');
        if (empty($ids) || !$category) return back()->withErrors('Invalid request.');
        FileModel::whereIn('id', $ids)->where('uploaded_by', Auth::id())->update(['category' => $category]);
        return back()->with('success', count($ids) . ' files updated.');
    }

    // Helpers
    private function getDecryptedContent(FileModel $file): string
    {
        $tempPath = storage_path('app/temp_' . Str::uuid());
        try {
            $this->encryptionService->decryptFile($file->encrypted_name, $tempPath, $file->encryption_iv, $file->encryption_auth_tag);
            $extension = strtolower(pathinfo($file->original_name, PATHINFO_EXTENSION));
            $content = '';
            if ($extension === 'txt' || str_contains($file->mime_type, 'text/plain')) {
                $content = file_get_contents($tempPath);
            } elseif ($extension === 'docx' || str_contains($file->mime_type, 'word')) {
                $zip = new \ZipArchive();
                if ($zip->open($tempPath) === true) {
                    $xml = $zip->getFromName('word/document.xml');
                    $zip->close();
                    if ($xml) {
                        $content = strip_tags($xml);
                        $content = html_entity_decode($content, ENT_QUOTES | ENT_HTML5);
                        $content = trim(preg_replace('/\s+/', ' ', $content));
                    }
                }
            }
            @unlink($tempPath);
            return $content ?: '';
        } catch (\Exception $e) {
            Log::error('Decryption for AI failed: ' . $e->getMessage());
            return '';
        }
    }

    private function userIsAdmin(): bool
    {
        $user = Auth::user();
        if (!$user) return false;
        if (method_exists($user, 'isAdmin')) return $user->isAdmin();
        if (isset($user->is_admin)) return (bool) $user->is_admin;
        return false;
    }
}