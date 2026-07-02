<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SystemNotification extends Model {
    protected $fillable = [
        'user_id','triggered_by','type','title','body','data',
        'url','icon','severity','is_read','read_at','expires_at',
    ];
    protected $casts = ['data'=>'array','is_read'=>'boolean','read_at'=>'datetime','expires_at'=>'datetime'];

    public function user()        { return $this->belongsTo(User::class); }
    public function triggeredBy() { return $this->belongsTo(User::class,'triggered_by'); }

    public function markRead(): void {
        $this->update(['is_read'=>true,'read_at'=>now()]);
    }
    public function scopeUnread($q)  { return $q->where('is_read',false); }
    public function scopeForUser($q, int $userId) { return $q->where('user_id',$userId); }
}
