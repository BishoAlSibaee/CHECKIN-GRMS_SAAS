<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * A sensitive action of the administration dashboard (keys of a link, the password of a person) asks the operator to type his own password again:
 * somebody at a screen that was left open can not do it. Five wrong tries stop it for ten minutes.
 */
trait ConfirmsOperator
{
    /**
     * @return \Illuminate\Http\Response|null the answer to send when the password is missing or wrong, null when it is right
     */
    protected function confirmOperator(Request $request)
    {
        $operator = $request->attributes->get('operator');
        $key = 'admin-confirm:'.($operator ? $operator->id : $request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
          return response(['result' => 'failed', 'error' => 'too many wrong passwords, try again in a few minutes'], 429);
        }
        $given = (string) $request->input('confirm_password', '');
        if ($given === '' || $operator === null || !Hash::check($given, $operator->password)) {
          RateLimiter::hit($key, 600);
          return response(['result' => 'failed', 'error' => 'your password is wrong or missing'], 422);
        }
        RateLimiter::clear($key);
        return null;
    }
}
