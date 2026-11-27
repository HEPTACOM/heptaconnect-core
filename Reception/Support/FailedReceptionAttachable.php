<?php

declare(strict_types=1);

namespace Heptacom\HeptaConnect\Core\Reception\Support;

use Heptacom\HeptaConnect\Dataset\Base\Contract\AttachableInterface;

/**
 * Marks an entity whose reception failed, so the job that brought the entity fails instead of finishing.
 * It keeps only the message and the code of the failure, as the entities are walked and kept after the reception.
 */
final class FailedReceptionAttachable implements AttachableInterface
{
    private string $message;

    /**
     * @var int|string
     */
    private $code;

    /**
     * @param int|string $code
     */
    public function __construct(string $message, $code)
    {
        $this->message = $message;
        $this->code = $code;
    }

    public static function fromThrowable(\Throwable $throwable): self
    {
        return new self($throwable->getMessage(), $throwable->getCode());
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    /**
     * @return int|string
     */
    public function getCode()
    {
        return $this->code;
    }
}
