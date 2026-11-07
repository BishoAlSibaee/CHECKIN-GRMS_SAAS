<?php

namespace App\Rules;

use App\Models\Hotel;
use Illuminate\Contracts\Validation\Rule;

/**
 * The name of the one node a hotel has in the Firebase database (hotels.firebase_prefix).
 * Every other node of the hotel (Rooms, ServiceUsers, ProjectVariables...) is a child of it.
 */
class FirebasePrefix implements Rule
{
    private $ignoreHotelId;
    private $problem = '';

    public function __construct($ignoreHotelId = null)
    {
        $this->ignoreHotelId = $ignoreHotelId;
    }

    public function passes($attribute, $value)
    {
        $value = (string) $value;
        // a letter first (names that start with . _ $ or a digit are for Firebase or for the server's own tests),
        // then letters, digits, - and _ . None of . $ # [ ] / which Firebase does not allow in a key.
        if (!preg_match('/^[A-Za-z][A-Za-z0-9_-]{1,59}$/', $value)) {
          $this->problem = 'must be 2 to 60 characters: letters, digits, - and _ , starting with a letter';
          return false;
        }
        $taken = Hotel::where('firebase_prefix', $value)
                      ->when($this->ignoreHotelId, fn ($query) => $query->where('id', '!=', $this->ignoreHotelId))
                      ->exists();
        if ($taken) {
          $this->problem = 'is already the node of another hotel';
          return false;
        }
        return true;
    }

    public function message()
    {
        return 'The :attribute '.$this->problem.'.';
    }
}
