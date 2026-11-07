<?php

namespace App\Services;

use App\Models\PersonalAccessToken;
use App\Models\Serviceemployee;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\Sanctum;

/**
 * The login tokens of the apps (Laravel Sanctum): made when somebody logs in, checked on every
 * request that needs a login. A token is stored hashed, belongs to one hotel and one device.
 */
class TokenService
{
    /**
     * A new token for $tokenable (a staff member, a facility user...). Returns the text the app
     * keeps, it can not be read again later.
     *
     * @param array $abilities  what the token is for, for example ['staff', 'department:Reception']
     * @param int|null $hours   hours it stays valid, null for a token that does not end (a device)
     */
    public function issue(Model $tokenable, string $device, array $abilities, ?int $hours = null): string
    {
        $new = $tokenable->createToken(substr($device, 0, 100), $abilities);
        $new->accessToken->forceFill([
          'hotel_id' => $this->hotelIdOf($tokenable),
          'expires_at' => $hours ? now()->addHours($hours) : null,
        ])->save();

        $this->keepNewest($tokenable);
        return $new->plainTextToken;
    }

    /**
     * The token behind the text an app sent, or null when it is unknown, ended, belongs to another
     * hotel or is not allowed to do what the abilities say.
     */
    public function find(?string $plain, array $abilities = []): ?PersonalAccessToken
    {
        if ($plain === null || trim($plain) === '') {
          return null;
        }
        $model = Sanctum::personalAccessTokenModel();
        $token = $model::findToken(trim($plain));
        if ($token === null || $token->isExpired()) {
          return null;
        }
        if (Tenant::check() && (int) $token->hotel_id !== (int) Tenant::id()) {
          return null;
        }
        foreach ($abilities as $ability) {
          if (!$token->can($ability)) {
            return null;
          }
        }
        $this->touch($token);
        return $token;
    }

    /**
     * The staff member who owns the token. $departments limits it to some departments.
     */
    public function staff(?string $plain, ?array $departments = null): ?Serviceemployee
    {
        $token = $this->find($plain, ['staff']);
        if ($token === null || !($token->tokenable instanceof Serviceemployee)) {
          return null;
        }
        $employee = $token->tokenable;
        if ($departments !== null && !in_array($employee->department, $departments)) {
          return null;
        }
        return $employee;
    }

    /**
     * The tokens a room tablet or a control device keeps: [token, refresh_token, expires_at, refresh_expires_at].
     * It works with `token` and swaps `refresh_token` for a new pair before it ends (see refreshTokens).
     * Any older token of the room / device stops working.
     */
    public function issueRoomToken(Model $room): array
    {
        $this->revokeAll($room);
        return $this->newPair($room, 'room');
    }

    public function issueDeviceToken(Model $device): array
    {
        $this->revokeAll($device);
        return $this->newPair($device, 'device');
    }

    /**
     * The token a guest keeps. It is good for the stay: RequireToken asks the reservation every time, so the day a stay
     * is extended the token goes on working, and the day it ends (or the guest checks out) it stops.
     */
    public function issueGuestToken(Model $booking): string
    {
        return $this->issue($booking, 'guest app', ['guest'], (int) config('tokens.guest_max_days') * 24);
    }

    private function newPair(Model $owner, string $kind): array
    {
        $access = (int) config('tokens.'.$kind.'_access_days') * 24;
        $refresh = (int) config('tokens.'.$kind.'_refresh_days') * 24;
        return [
          'token' => $this->issue($owner, $kind.' app', [$kind], $access),
          'refresh_token' => $this->issue($owner, $kind.' app refresh', [$kind.'-refresh'], $refresh),
          'expires_at' => now()->addHours($access)->toIso8601String(),
          'refresh_expires_at' => now()->addHours($refresh)->toIso8601String(),
        ];
    }

    /**
     * A tablet ($kind room) or a control device ($kind device) swaps its refresh token for a new pair.
     * Returns [pair or null, why not].
     * The refresh token it used stays valid for a few minutes (the answer may not arrive), after that
     * a second use means somebody copied it: every token of the owner is ended and it has to be paired again.
     */
    public function refreshTokens(?string $plain, string $kind, int $ownerId): array
    {
        if ($plain === null || trim($plain) === '') {
          return [null, 'missing'];
        }
        $class = $kind === 'room' ? \App\Models\Room::class : \App\Models\Serverdevice::class;
        $model = Sanctum::personalAccessTokenModel();
        $token = $model::findToken(trim($plain));
        if ($token === null || !$token->can($kind.'-refresh') || !($token->tokenable instanceof $class)) {
          return [null, 'invalid'];
        }
        if (Tenant::check() && (int) $token->hotel_id !== (int) Tenant::id()) {
          return [null, 'invalid'];
        }
        $owner = $token->tokenable;
        if ((int) $owner->id !== $ownerId) {
          return [null, 'another '.$kind];
        }
        $grace = (int) config('tokens.refresh_grace_minutes');
        if ($token->rotated_at !== null && $token->rotated_at->lt(now()->subMinutes($grace))) {
          $this->revokeAll($owner);
          $owner->forceFill(['paired_at' => null])->save();
          return [null, 'reused'];
        }
        if ($token->isExpired() && $token->rotated_at === null) {
          return [null, 'expired'];
        }
        if ($token->rotated_at === null) {
          $token->forceFill(['rotated_at' => now(), 'expires_at' => now()->addMinutes($grace)])->save();
        }
        $this->revokeAll($owner, $token->id);
        return [$this->newPair($owner, $kind), ''];
    }

    public function revoke(?string $plain): bool
    {
        $token = $this->find($plain);
        return $token !== null && $token->delete();
    }

    // log out of every device, except the one that is asked to stay
    public function revokeAll(Model $tokenable, ?int $exceptTokenId = null): int
    {
        $query = $tokenable->tokens();
        if ($exceptTokenId !== null) {
          $query->where('id', '!=', $exceptTokenId);
        }
        return $query->delete();
    }

    // remove the tokens that ended
    public function pruneExpired(): int
    {
        $model = Sanctum::personalAccessTokenModel();
        return $model::whereNotNull('expires_at')->where('expires_at', '<', now())->delete();
    }

    // save the last use, and renew the end date, at most every few minutes
    private function touch(PersonalAccessToken $token): void
    {
        $every = (int) config('tokens.touch_minutes');
        if ($token->last_used_at !== null && $token->last_used_at->gt(now()->subMinutes($every))) {
          return;
        }
        $changes = ['last_used_at' => now()];
        if (config('tokens.slide') && $token->expires_at !== null && ($token->can('staff') || $token->can('facility'))) {
          $changes['expires_at'] = now()->addHours((int) config('tokens.staff_hours'));
        }
        $token->forceFill($changes)->save();
    }

    private function keepNewest(Model $tokenable): void
    {
        $max = (int) config('tokens.max_per_user');
        if ($max < 1) {
          return;
        }
        $keep = $tokenable->tokens()->orderByDesc('id')->limit($max)->pluck('id');
        $tokenable->tokens()->whereNotIn('id', $keep)->delete();
    }

    private function hotelIdOf(Model $tokenable)
    {
        $column = Tenant::columnFor($tokenable->getTable());
        return $column && $tokenable->{$column} ? $tokenable->{$column} : Tenant::id();
    }
}
