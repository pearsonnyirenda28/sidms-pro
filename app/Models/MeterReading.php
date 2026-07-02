<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class MeterReading extends Model {
    use HasFactory;
    protected $fillable = ['meter_number','customer_name','customer_id','address','department_id','previous_reading','current_reading','consumption','reading_date','billing_period','amount_due','status','reader_id','approved_by','notes'];
    protected $casts    = ['reading_date'=>'date','previous_reading'=>'decimal:3','current_reading'=>'decimal:3','consumption'=>'decimal:3','amount_due'=>'decimal:2'];
    public function department()  { return $this->belongsTo(Department::class); }
    public function reader()      { return $this->belongsTo(User::class,'reader_id'); }
    public function approvedBy()  { return $this->belongsTo(User::class,'approved_by'); }
}
