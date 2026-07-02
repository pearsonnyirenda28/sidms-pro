<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PoliceEvidence extends Model {
    protected $fillable = ['incident_id','file_path','file_name','file_type','description','uploaded_by','chain_of_custody'];
    public function incident()   { return $this->belongsTo(PoliceIncident::class,'incident_id'); }
    public function uploadedBy() { return $this->belongsTo(User::class,'uploaded_by'); }
}
