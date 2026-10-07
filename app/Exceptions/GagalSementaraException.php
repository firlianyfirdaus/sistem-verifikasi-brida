<?php

namespace App\Exceptions;

use Exception;

class GagalSementaraException extends Exception
{
    // Exception khusus untuk memicu retry pada queue job
}
