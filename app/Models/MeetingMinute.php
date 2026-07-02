<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MeetingMinute extends Model {
    protected $fillable = ['meeting_id','recorded_by','content','action_items','decisions','is_approved','approved_by'];
    protected $casts = ['action_items'=>'array','decisions'=>'array','is_approved'=>'boolean'];
    public function meeting()    { return $this->belongsTo(BoardMeeting::class,'meeting_id'); }
    public function recorder()   { return $this->belongsTo(User::class,'recorded_by'); }
    public function approvedBy() { return $this->belongsTo(User::class,'approved_by'); }
}
