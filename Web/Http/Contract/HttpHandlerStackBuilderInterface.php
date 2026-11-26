<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Web\Http\Contract;

use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandlerContract;
use Heptacom\HeptaConnect\Portal\Base\Web\Http\Contract\HttpHandlerStackInterface;

/**
 * Assembles HTTP handlers of a portal node, that handle the same path, into an HTTP handler stack.
 */
interface HttpHandlerStackBuilderInterface
{
    /**
     * Adds the given HTTP handler, when it handles the path of the stack.
     */
    public function push(HttpHandlerContract $httpHandler): self;

    /**
     * Adds the source HTTP handler of the portal node for the path, unless it is already added.
     */
    public function pushSource(): self;

    /**
     * Adds the remaining HTTP handlers of the portal node for the path as decorators of the ones added before.
     */
    public function pushDecorators(): self;

    /**
     * Creates an HTTP handler stack of the added HTTP handlers, in which the last added one is called first.
     */
    public function build(): HttpHandlerStackInterface;

    /**
     * Returns true, when no HTTP handler has been added.
     */
    public function isEmpty(): bool;
}
