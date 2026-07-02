<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
class OcrDocument extends Model {
    use HasFactory, SoftDeletes;
    protected $fillable = ['department_id','uploaded_by','last_edited_by','file_path','storage_name','original_filename','document_type','ocr_status','extracted_text','extracted_text_hash','ai_summary','classification','is_public','print_protected','download_protected','is_searchable','file_hash','edit_count','version','is_tampered','file_size','mime_type','virus_scanned','virus_scan_result','metadata'];
    protected $casts    = ['is_public'=>'boolean','print_protected'=>'boolean','download_protected'=>'boolean','is_searchable'=>'boolean','is_tampered'=>'boolean','virus_scanned'=>'boolean','metadata'=>'array'];
    const DOCUMENT_TYPES = ['invoice','receipt','letter','contract','form','report','id','resolution','application','other'];
    public function department()  { return $this->belongsTo(Department::class); }
    public function uploadedBy()  { return $this->belongsTo(User::class,'uploaded_by'); }
    public function lastEditedBy(){ return $this->belongsTo(User::class,'last_edited_by'); }
    public function entities()    { return $this->hasMany(DocumentEntity::class,'document_id'); }
    public function scopeSearch($q,string $t) { return $q->where('extracted_text','LIKE',"%{$t}%")->orWhere('original_filename','LIKE',"%{$t}%"); }
    public function scopeForDepartment($q,int $id) { return $q->where('department_id',$id); }
    public function isCompleted(): bool { return $this->ocr_status === 'completed'; }
}
