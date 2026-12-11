<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

/** The key is missing, wrong, or its phone was removed. The app gets a 401 and is never told which one it was. */
class UnknownAlarmPhone extends HttpException
{
    public function __construct()
    {
        parent::__construct(401, 'This phone is not connected.', headers: ['WWW-Authenticate' => 'Bearer']);
    }
}
