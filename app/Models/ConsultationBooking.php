<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConsultationBooking extends Model
{
    use HasFactory;

    protected $table = 'consultation_bookings';

    protected $fillable = [
        'name',
        'phone',
        'email',
        'subject',
        'message',
        'time',
        'date',
    ];
}
