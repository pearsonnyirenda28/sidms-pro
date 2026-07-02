<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MeetingAttendee extends Model {
    protected $fillable = ['meeting_id','user_id','status','joined_at','left_at'];
    protected $casts = ['joined_at'=>'datetime','left_at'=>'datetime'];
    public function meeting() { return $this->belongsTo(BoardMeeting::class,'meeting_id'); }
    public function user()    { return $this->belongsTo(User::class); }
}
