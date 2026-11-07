<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * An outside service did not answer or was busy: trying again later may work.
 */
class TransientFailure extends RuntimeException
{
}
