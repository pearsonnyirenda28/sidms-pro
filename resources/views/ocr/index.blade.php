@extends('layouts.app')

@section('title', 'OCR Documents — SIDMS-PRO v2')

@section('content')
<div class="min-h-screen bg-gray-950 text-gray-100 p-6">

    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-white">📄 OCR Document Intelligence</h1>
            <p class="text-gray-400 text-sm mt-1">Upload scanned documents for automatic text extraction and indexing.</p>
        </div>
        @can('upload_ocr_documents')
        <button onclick="document.getElementById('upload-modal').classList.remove('hidden')"
            class="bg-blue-600 hover:bg-blue-500 text-white px-4 py-2 rounded-lg text-sm font-semibold">
            ⬆️ Upload Document
        </button>
        @endcan
    </div>

    {{-- Search & Filters --}}
    <form method="GET" class="flex flex-wrap gap-3 mb-6 bg-gray-800 p-4 rounded-xl border border-gray-700">
        <input type="text" name="search" value="{{ request('search') }}"
            placeholder="Search documents…"
            class="bg-gray-700 border border-gray-600 rounded-lg px-3 py-2 text-sm text-white flex-1 min-w-48">
        <select name="type" class="bg-gray-700 border border-gray-600 rounded-lg px-3 py-2 text-sm text-white">
            <option value="">All Types</option>
            @foreach(\App\Models\OcrDocument::DOCUMENT_TYPES as $type)
            <option value="{{ $type }}" {{ request('type') === $type ? 'selected' : '' }}>{{ ucfirst($type) }}</option>
            @endforeach
        </select>
        <select name="status" class="bg-gray-700 border border-gray-600 rounded-lg px-3 py-2 text-sm text-white">
            <option value="">All Statuses</option>
            <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
            <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
            <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
        </select>
        <button type="submit" class="bg-blue-600 hover:bg-blue-500 text-white px-4 py-2 rounded-lg text-sm">Search</button>
    </form>

    {{-- Documents Table --}}
    <div class="bg-gray-800 rounded-xl border border-gray-700 overflow-hidden">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-700/50 text-gray-400">
                    <th class="px-4 py-3 text-left">Filename</th>
                    <th class="px-4 py-3 text-left">Type</th>
                    <th class="px-4 py-3 text-left">Department</th>
                    <th class="px-4 py-3 text-left">OCR Status</th>
                    <th class="px-4 py-3 text-left">Uploaded By</th>
                    <th class="px-4 py-3 text-right">Date</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($documents as $doc)
                <tr class="border-t border-gray-700/50 hover:bg-gray-700/30">
                    <td class="px-4 py-3">
                        <a href="{{ route('ocr.show', $doc) }}" class="text-blue-400 hover:underline truncate max-w-xs block">
                            {{ $doc->original_filename }}
                        </a>
                        @if($doc->ai_summary)
                        <p class="text-xs text-gray-500 mt-0.5 truncate max-w-xs">{{ Str::limit($doc->ai_summary, 80) }}</p>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-gray-400">{{ ucfirst($doc->document_type) }}</td>
                    <td class="px-4 py-3 text-gray-400">{{ $doc->department?->name ?? '—' }}</td>
                    <td class="px-4 py-3">
                        @php
                        $statusColors = [
                            'pending'    => 'bg-yellow-900/50 text-yellow-400',
                            'processing' => 'bg-blue-900/50 text-blue-400',
                            'completed'  => 'bg-green-900/50 text-green-400',
                            'failed'     => 'bg-red-900/50 text-red-400',
                        ];
                        @endphp
                        <span class="text-xs px-2 py-0.5 rounded-full {{ $statusColors[$doc->ocr_status] ?? 'bg-gray-700 text-gray-400' }}">
                            {{ ucfirst($doc->ocr_status) }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-gray-400">{{ $doc->uploadedBy?->full_name }}</td>
                    <td class="px-4 py-3 text-right text-gray-500 text-xs">{{ $doc->created_at->format('d M Y') }}</td>
                    <td class="px-4 py-3 text-right">
                        <div class="flex gap-2 justify-end">
                            <a href="{{ route('ocr.download', $doc) }}" class="text-xs text-gray-400 hover:text-white">⬇️</a>
                            @if($doc->ocr_status === 'failed')
                            <button onclick="reprocess({{ $doc->id }})" class="text-xs text-yellow-400 hover:text-yellow-300">🔄</button>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-gray-500">No documents found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4 border-t border-gray-700">
            {{ $documents->links() }}
        </div>
    </div>

    {{-- Upload Modal --}}
    <div id="upload-modal" class="hidden fixed inset-0 bg-black/60 flex items-center justify-center z-50">
        <div class="bg-gray-800 border border-gray-700 rounded-2xl p-6 w-full max-w-lg mx-4">
            <h2 class="text-lg font-semibold text-white mb-4">⬆️ Upload Document for OCR</h2>
            <form action="{{ route('ocr.upload') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm text-gray-400 mb-1">File (PDF, JPG, PNG, TIFF — max 20MB)</label>
                        <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,.tiff,.bmp"
                            class="w-full bg-gray-700 border border-gray-600 rounded-lg px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-sm text-gray-400 mb-1">Document Type</label>
                        <select name="document_type" class="w-full bg-gray-700 border border-gray-600 rounded-lg px-3 py-2 text-sm text-white">
                            @foreach(\App\Models\OcrDocument::DOCUMENT_TYPES as $type)
                            <option value="{{ $type }}">{{ ucfirst($type) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-400 mb-1">Department</label>
                        <select name="department_id" class="w-full bg-gray-700 border border-gray-600 rounded-lg px-3 py-2 text-sm text-white">
                            @foreach($departments as $dept)
                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="flex gap-3 mt-6">
                    <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-500 text-white py-2 rounded-lg text-sm font-semibold">
                        Upload & Process
                    </button>
                    <button type="button" onclick="document.getElementById('upload-modal').classList.add('hidden')"
                        class="flex-1 bg-gray-700 hover:bg-gray-600 text-white py-2 rounded-lg text-sm">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function reprocess(id) {
    if (!confirm('Re-queue this document for OCR processing?')) return;
    fetch(`/ocr/${id}/reprocess`, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }
    }).then(r => r.json()).then(d => { alert(d.message); location.reload(); });
}
</script>
@endsection
