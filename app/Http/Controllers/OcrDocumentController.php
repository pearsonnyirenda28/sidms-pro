<?php
namespace App\Http\Controllers;

use App\Models\OcrDocument;
use App\Models\Department;
use App\Services\OCR\OcrService;
use App\Services\DocumentIntegrityService;
use App\Services\NotificationService;
use App\Jobs\ProcessOcrDocumentJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class OcrDocumentController extends Controller
{
    public function __construct(
        protected OcrService              $ocrService,
        protected DocumentIntegrityService $integrity,
        protected NotificationService      $notifications
    ) {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $docs = OcrDocument::with(['department','uploadedBy'])
            ->when(!$user->canAccessDepartment(0), fn($q) => $q->where('department_id', $user->department_id))
            ->when(!$user->isSuperUser(), fn($q) => $q->where(fn($i) =>
                $i->where('is_public', true)->orWhere('uploaded_by', $user->id)
                  ->orWhere('department_id', $user->department_id)
            ))
            ->when($request->search, fn($q) => $q->search($request->search))
            ->when($request->type,   fn($q) => $q->where('document_type', $request->type))
            ->when($request->status, fn($q) => $q->where('ocr_status', $request->status))
            ->latest()->paginate(20);

        return Inertia::render('OCR/Index', [
            'documents'   => $docs,
            'departments' => $user->isSuperUser() ? Department::all(['id','name']) : [],
            'filters'     => $request->only(['search','type','status']),
        ]);
    }

    public function upload(Request $request)
    {
        $request->validate([
            'file'          => 'required|file|max:20480|mimes:pdf,png,jpg,jpeg,tiff,bmp',
            'document_type' => 'required|in:invoice,receipt,letter,contract,form,report,id,resolution,application,other',
            'department_id' => 'required|exists:departments,id',
            'is_public'     => 'boolean',
        ]);

        if (!auth()->user()->canAccessDepartment((int)$request->department_id)) abort(403);

        $file = $request->file('file');

        // CIA-C: store with encrypted storage name (not original filename)
        $storageName = Str::uuid() . '.' . $file->getClientOriginalExtension();
        $path        = $file->storeAs('ocr_documents/' . date('Y/m'), $storageName, 'local');
        $absPath     = Storage::disk('local')->path($path);

        $doc = OcrDocument::create([
            'department_id'    => $request->department_id,
            'uploaded_by'      => auth()->id(),
            'file_path'        => $path,
            'storage_name'     => $storageName,
            'original_filename'=> $file->getClientOriginalName(),
            'document_type'    => $request->document_type,
            'ocr_status'       => 'pending',
            'file_size'        => $file->getSize(),
            'mime_type'        => $file->getMimeType(),
            'is_public'        => $request->boolean('is_public', false), // private by default
            'print_protected'  => true,
        ]);

        // CIA-I: hash the file immediately
        $this->integrity->recordUploadHash($doc, $absPath);
        $this->integrity->logEdit($doc, auth()->id(), 'upload');

        ProcessOcrDocumentJob::dispatch($doc);

        return response()->json(['message' => 'Document uploaded. OCR queued.', 'id' => $doc->id]);
    }

    public function show(OcrDocument $document)
    {
        $this->enforceAccess($document);
        $document->load(['department','uploadedBy','entities']);

        // CIA-I: log view
        $this->integrity->logEdit($document, auth()->id(), 'view');

        return Inertia::render('OCR/Show', [
            'document'       => $document,
            'printProtected' => $document->print_protected,
            'canEdit'        => $this->canEdit($document),
            'canTogglePublic'=> auth()->user()->isSuperUser() || auth()->user()->hasRole('hod'),
            // CIA-C: identity baked into the watermark for leak traceability —
            // this is the person CURRENTLY viewing, not the uploader.
            'viewer' => [
                'name'  => auth()->user()->full_name ?? auth()->user()->name,
                'email' => auth()->user()->email,
            ],
            'orgName' => config('app.organization_name', config('app.name')),
        ]);
    }

    public function togglePrivacy(Request $request, OcrDocument $document)
    {
        $this->enforceAccess($document);
        if (!auth()->user()->isSuperUser() && !auth()->user()->hasRole(['hod','executive_boss'])) abort(403);

        $old = $document->is_public;
        $document->update(['is_public' => !$old]);
        $action = $document->is_public ? 'made public' : 'set to private';

        $this->integrity->logEdit($document, auth()->id(), 'privacy_change', [
            'field' => 'is_public', 'old' => $old, 'new' => $document->is_public,
        ]);
        $this->notifications->documentModified($document, auth()->user(), 'edited',
            "Document visibility changed to: {$action}"
        );

        return response()->json(['is_public' => $document->is_public, 'message' => "Document {$action}."]);
    }

    public function togglePrint(OcrDocument $document)
    {
        if (!auth()->user()->isSuperUser()) abort(403);
        $document->update(['print_protected' => !$document->print_protected]);
        return response()->json(['print_protected' => $document->print_protected]);
    }

    public function update(Request $request, OcrDocument $document)
    {
        $this->enforceAccess($document);
        if (!$this->canEdit($document)) abort(403);

        $validated = $request->validate(['document_type' => 'required|string', 'classification' => 'nullable|string']);
        $old = $document->only(['document_type','classification']);
        $document->update($validated);

        // CIA-I: log change and notify all department members
        $this->integrity->logEdit($document, auth()->id(), 'edit', [
            'field' => 'document_type,classification',
            'old'   => json_encode($old),
            'new'   => json_encode($validated),
        ]);
        $this->notifications->documentModified(
            $document, auth()->user(), 'edited',
            auth()->user()->full_name . " edited document: {$document->original_filename}"
        );

        return response()->json(['message' => 'Document updated.']);
    }

    public function alert(Request $request, OcrDocument $document)
    {
        $this->enforceAccess($document);
        $request->validate(['reason' => 'required|string|max:500']);

        $this->integrity->logEdit($document, auth()->id(), 'alerted', [
            'field' => 'alert', 'new' => $request->reason,
        ]);
        // CIA-I: broadcast alert to EVERYONE in department + super users
        $this->notifications->documentModified(
            $document, auth()->user(), 'alerted',
            "🚨 ALERT on {$document->original_filename}: {$request->reason}"
        );

        return response()->json(['message' => 'Alert broadcast to all department members.']);
    }

    public function download(Request $request, OcrDocument $document)
    {
        $this->enforceAccess($document);

        // Verify signed URL for private documents
        if (!$document->is_public && !$request->hasValidSignature()) {
            abort(403, 'Invalid or expired download link.');
        }

        $path = Storage::disk('local')->path($document->file_path);
        if (!file_exists($path)) abort(404, 'File not found.');

        // CIA-I: verify hash before serving
        $intact = $this->integrity->verifyFileHash($document, $path);
        if (!$intact) abort(500, 'File integrity check failed. Document may have been tampered with.');

        $this->integrity->logEdit($document, auth()->id(), 'download');

        return response()->download($path, $document->original_filename)->deleteFileAfterSend(false);
    }

    public function getSignedUrl(OcrDocument $document)
    {
        $this->enforceAccess($document);
        if ($document->download_protected && !auth()->user()->isSuperUser()) abort(403);
        return response()->json(['url' => $this->integrity->signedDownloadUrl($document)]);
    }

    public function reprocess(OcrDocument $document)
    {
        $this->enforceAccess($document);
        $document->update(['ocr_status' => 'pending', 'extracted_text' => null]);
        $document->entities()->delete();
        ProcessOcrDocumentJob::dispatch($document);
        return response()->json(['message' => 'Queued for re-processing.']);
    }

    public function destroy(OcrDocument $document)
    {
        $this->enforceAccess($document);
        if (!auth()->user()->isSuperUser() && !auth()->user()->hasRole('hod')) abort(403);

        $this->integrity->logEdit($document, auth()->id(), 'delete');
        $this->notifications->documentModified($document, auth()->user(), 'deleted',
            auth()->user()->full_name . " deleted document: {$document->original_filename}"
        );

        Storage::disk('local')->delete($document->file_path);
        $document->entities()->delete();
        $document->delete();

        return response()->json(['message' => 'Document deleted.']);
    }

    private function enforceAccess(OcrDocument $document): void
    {
        $user = auth()->user();
        if ($user->isSuperUser() || $user->hasRole(['executive_boss','auditor'])) return;
        if ($document->is_public) return;
        if ($user->department_id === $document->department_id) return;
        if ($document->uploaded_by === $user->id) return;
        abort(403, 'You do not have access to this document.');
    }

    private function canEdit(OcrDocument $document): bool
    {
        $user = auth()->user();
        return $user->isSuperUser()
            || $user->hasRole(['hod','executive_boss'])
            || $document->uploaded_by === $user->id;
    }
}
