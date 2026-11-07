<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The outside service accounts of one hotel. Not filtered by the current hotel:
 * it is always reached through a Hotel.
 */
class HotelIntegration extends Model
{
    public $table = 'hotel_integrations';

    protected $fillable = [
      'sms_enabled','otp_enabled',
      'sms_url','sms_sender','sms_token','sms_template',
      'tuya_client_id','tuya_client_secret',
      'authentica_key',
      'smart_user','smart_password','lock_user','lock_password',
    ];

    // secrets are encrypted in the database and never sent in a response
    protected $casts = [
      'sms_enabled' => 'boolean',
      'otp_enabled' => 'boolean',
      'sms_token' => 'encrypted',
      'tuya_client_secret' => 'encrypted',
      'authentica_key' => 'encrypted',
      'smart_user' => 'encrypted',
      'smart_password' => 'encrypted',
      'lock_user' => 'encrypted',
      'lock_password' => 'encrypted',
    ];

    protected $hidden = ['sms_token','tuya_client_secret','authentica_key','smart_user','smart_password','lock_user','lock_password'];

    public function hotel() {
      return $this->belongsTo(Hotel::class);
    }
}
