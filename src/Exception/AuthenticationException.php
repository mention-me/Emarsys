<?php

declare(strict_types=1);

namespace Snowcap\Emarsys\Exception;

/**
 * Emarsys answered HTTP 401: the credentials or access token were rejected.
 */
class AuthenticationException extends ClientException
{
}
