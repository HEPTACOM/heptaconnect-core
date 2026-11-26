<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Web\Http\Contract;

use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandleContextInterface;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandlerStackInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

interface HttpHandlingActorInterface
{
    /**
     * Passes the request and the prepared response through the HTTP handler stack and returns the resulting response.
     */
    public function performHttpHandling(
        ServerRequestInterface $request,
        ResponseInterface $response,
        HttpHandlerStackInterface $stack,
        HttpHandleContextInterface $context
    ): ResponseInterface;
}
