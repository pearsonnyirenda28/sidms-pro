<?php

namespace App\Policies;

use App\Models\User;
use App\Models\OcrDocument;

class OcrDocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('view_ocr_documents');
    }

    public function view(User $user, OcrDocument $document): bool
    {
        if ($user->isSuperUser() || $user->hasRole(['executive_boss', 'auditor'])) return true;
        return $user->department_id === $document->department_id && $user->hasPermissionTo('view_ocr_documents');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('upload_ocr_documents');
    }

    public function update(User $user, OcrDocument $document): bool
    {
        if ($user->isSuperUser()) return true;
        return $user->department_id === $document->department_id && $user->hasRole(['hod', 'executive_boss']);
    }

    public function delete(User $user, OcrDocument $document): bool
    {
        if ($user->isSuperUser()) return true;
        return $user->department_id === $document->department_id && $user->hasPermissionTo('delete_ocr_documents');
    }
}
