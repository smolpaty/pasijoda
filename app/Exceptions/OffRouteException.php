<?php

namespace App\Exceptions;

use RuntimeException;

/** Thrown when a GPS position is farther than tau from the established route. */
class OffRouteException extends RuntimeException
{
}
