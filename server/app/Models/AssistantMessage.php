<?php

namespace App\Models;

use App\Models\Concerns\BelongsToHotel;
use Illuminate\Database\Eloquent\Model;

/** A turn of a conversation, with the content blocks as the model sees them and the tokens it used. */
class AssistantMessage extends Model
{
    use BelongsToHotel;
    public $table = 'assistant_messages';
    protected $guarded = [];
    protected $casts = ['content' => 'array'];
}
