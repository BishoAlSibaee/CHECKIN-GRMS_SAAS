<?php

namespace App\Models;

use App\Models\Concerns\BelongsToHotel;
use Illuminate\Database\Eloquent\Model;

/** One conversation of a booking with the assistant of the guest app. */
class AssistantConversation extends Model
{
    use BelongsToHotel;
    public $table = 'assistant_conversations';
    protected $guarded = [];
    protected $casts = ['last_at' => 'datetime'];
}
