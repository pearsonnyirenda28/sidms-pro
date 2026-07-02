<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Workflow extends Model
{
    protected $fillable = ['file_id', 'submitted_by', 'approver_id', 'status', 'comments', 'submitted_at', 'approved_at'];
    protected $casts = ['submitted_at' => 'datetime', 'approved_at' => 'datetime'];

    public function file() { return $this->belongsTo(File::class); }
    public function submitter() { return $this->belongsTo(User::class, 'submitted_by'); }
    public function approver() { return $this->belongsTo(User::class, 'approver_id'); }
}