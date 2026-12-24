<?php

namespace App\Services\WebDav;

/** Laravel sends the response, including Sabre's early conditional-request responses. */
class LaravelSapi extends \Sabre\HTTP\Sapi
{
    public static function sendResponse(\Sabre\HTTP\ResponseInterface $response)
    {
        // Intentionally do not send PHP headers or echo from inside the controller.
    }
}
