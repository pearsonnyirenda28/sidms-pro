<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Session;
// Resolve Document model dynamically to avoid hard type dependency in different app structures

class DocumentController extends Controller
{
    /**
     * Handle both GET (show form) and POST (verify password) requests
     * for a signed document link.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string  $signature  Encrypted document ID
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    public function show(Request $request, $signature)
    {
        // 1. Validate the signed URL (expiration and integrity)
        if (! $request->hasValidSignature()) {
            abort(403, 'This link is invalid or has expired.');
        }

        // 2. Decrypt the signature to get the actual document ID
        try {
            $documentId = Crypt::decryptString($signature);
        } catch (\Exception $e) {
            abort(403, 'Invalid link signature.');
        }

        // 3. Retrieve the document (or fail with 404)
        $modelClass = null;
        if (class_exists('\\App\\Models\\Document')) {
            $modelClass = '\\App\\Models\\Document';
        } elseif (class_exists('\\App\\Document')) {
            $modelClass = '\\App\\Document';
        }

        if (! $modelClass) {
            abort(500, 'Document model not found.');
        }

        $document = $modelClass::findOrFail($documentId);

        // 4. Check if this session already unlocked this document
        $unlockSessionKey = 'unlocked_doc_' . $document->id;
        if (Session::get($unlockSessionKey) === true) {
            // Already unlocked – show the document immediately
            return $this->showDocument($document);
        }

        // 5. Handle POST request (password verification)
        if ($request->isMethod('post')) {
            $request->validate([
                'password' => 'required|string',
            ]);

            // Verify the submitted password against the document’s stored password
            // (Assuming the password is hashed in the database)
            if (password_verify($request->password, $document->share_password)) {
                // Unlock for this session
                Session::put($unlockSessionKey, true);
                return $this->showDocument($document);
            }

            // Incorrect password – redirect back with error
            return back()->withErrors([
                'password' => 'The provided password is incorrect.'
            ])->withInput();
        }

        // 6. GET request – show the password entry form
        return view('document.password_form', [
            'actionUrl' => $request->url(), // same URL for POST
            'document'  => $document,
        ]);
    }

    /**
     * Display the actual document content.
     *
     * @param  mixed  $document
     * @return \Illuminate\View\View
     */
    public function showDocument($document)
    {
        // You can return a view, a file download, or inline content
        return view('document.view', compact('document'));
    }
}