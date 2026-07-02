<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DocumentEntity extends Model {
    protected $fillable = ['document_id','entity_type','entity_value','confidence','position'];
    protected $casts    = ['confidence'=>'decimal:4','position'=>'array'];
    public function document() { return $this->belongsTo(OcrDocument::class,'document_id'); }
}
