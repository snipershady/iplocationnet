<?php

declare(strict_types=1);

namespace IpLocationNet\Exception;

use Throwable;

/**
 * Marker implemented by every exception thrown by this library.
 *
 * Catch it to handle any failure of the client in a single place.
 */
interface IpLocationNetExceptionInterface extends Throwable
{
}
