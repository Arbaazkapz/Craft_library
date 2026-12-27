<?php

namespace App;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class Credentials
{
    /** Hash of a discarded random value, at the default cost of 12. */
    private const NOBODY = '$2y$12$6O.rcCWGwkIVb/UJ.FFzMOKryXe1gEQLCS904Cw0BJjOv60TPARGu';

    /** Do the same work for unknown addresses, so response time does not reveal who has an account. */
    public static function match(?User $user, string $password): bool
    {
        return Hash::check($password, $user->password ?? self::NOBODY) && $user !== null;
    }
}
