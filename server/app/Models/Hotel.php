<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Support\Tenant;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class Hotel extends Model
{
    use HasFactory;
    public $table = 'hotels';
    protected $fillable = ['name','slug','domain','base_url','firebase_prefix','country','timezone','active'];
    protected $casts = ['active' => 'boolean'];
    protected $hidden = ['enrollment_hash'];

    private static $lookupColumns = ['id','slug','domain'];

    protected static function booted()
    {
        $forget = function ($hotel) {
          foreach (self::$lookupColumns as $column) {
            Cache::forget(self::cacheKey($column,$hotel->getOriginal($column)));
            Cache::forget(self::cacheKey($column,$hotel->{$column}));
          }
        };
        static::saved($forget);
        static::deleted($forget);
    }

    private static function cacheKey($column,$value)
    {
        return 'hotel:'.$column.':'.$value;
    }

    // a hotel by id, slug or domain, kept in the cache for a few minutes
    public static function findCached($column,$value): ?Hotel
    {
        if (!in_array($column,self::$lookupColumns)) {
          return null;
        }
        $hotel = Cache::remember(self::cacheKey($column,$value), config('tenancy.cache_seconds'), function () use ($column,$value) {
          return Hotel::where($column,$value)->first() ?? false;
        });
        return $hotel ?: null;
    }

    /**
     * The secret the installers type into a tablet or a control device the first time it is added to this hotel.
     * Returns it in plain text, only a hash is kept. A new one replaces the old (devices that are paired already
     * keep working, they have their own tokens).
     */
    public function newEnrollmentSecret(): string
    {
        $secret = Str::random(20);
        $this->forceFill(['enrollment_hash' => hash('sha256', $secret)])->save();
        return $secret;
    }

    public function checkEnrollmentSecret(?string $secret): bool
    {
        return $this->enrollment_hash !== null && is_string($secret) && $secret !== ''
          && hash_equals($this->enrollment_hash, hash('sha256', $secret));
    }

    // the address the apps of this hotel use to reach the server
    public function baseUrl(): string
    {
        if ($this->base_url) {
          return rtrim($this->base_url,'/');
        }
        if ($this->domain) {
          return 'https://'.$this->domain;
        }
        return rtrim(config('app.url'),'/');
    }

    /**
     * The settings row every hotel needs (the application reads it for the checkout time,
     * the check in and check out modes and so on). Returns the project password in plain
     * text, it is only stored hashed.
     */
    public function createDefaultSettings(): string
    {
        $password = Str::random(10);
        Tenant::runAs($this, function () use ($password) {
          $settings = new Projectsvariable();
          $settings->projectName = Str::limit($this->name, 25, '');
          $settings->projectPassword = password_hash($password, PASSWORD_DEFAULT);
          $settings->ServiceSwitchButtons = '';
          $settings->Temp = 25;
          $settings->Interval = 10;
          $settings->DoorWarning = 0;
          $settings->CheckinModeActive = 0;
          $settings->CheckInModeTime = 1;
          $settings->CheckinActions = '';
          $settings->CheckoutModeActive = 0;
          $settings->CheckOutModeTime = 1;
          $settings->CheckoutActions = '';
          $settings->WelcomeMessage = 'welcome *G';
          $settings->Logo = '';
          $settings->PoweroffClientIn = 0;
          $settings->PoweroffAfterHK = 0;
          $settings->ACSenarioActive = 0;
          $settings->OnClientBack = '';
          $settings->HKCleanupTime = 30;
          $settings->TuyaClientId = '';
          $settings->TuyaClientSecret = '';
          $settings->GuestApp = 0;
          $settings->PowerSaver = 0;
          $settings->PowerScenarioActive = 1;
          $settings->PowerScenarioBookedOnly = 1;
          $settings->CheckoutTime = '14:00:00';
          $settings->CheckinTime = '15:00:00';
          $settings->save();
        });
        return $password;
    }

    // the outside service accounts of this hotel (SMS, door locks, WhatsApp codes)
    public function integration() {
      return $this->hasOne(HotelIntegration::class);
    }

    public function rooms() {
      return $this->hasMany(Room::class,'hotel')->withoutGlobalScopes();
    }

    public function suites() {
      return $this->hasMany(Suite::class,'Hotel')->withoutGlobalScopes();
    }

    public function bookings() {
      return $this->hasMany(Booking::class,'Hotel')->withoutGlobalScopes();
    }

    public function clients() {
      return $this->hasMany(Client::class,'Hotel')->withoutGlobalScopes();
    }

    public function facilitys() {
      return $this->hasMany(Facility::class,'Hotel')->withoutGlobalScopes();
    }
}
