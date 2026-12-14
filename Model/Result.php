<?php
declare(strict_types=1);

namespace MageDock\Core\Model;

use MageDock\Core\Api\Data\ResultInterface;

class Result implements ResultInterface
{
    /**
     * @param mixed $data
     */
    public function __construct(private readonly mixed $data = null)
    {
    }

    /**
     * @inheritdoc
     */
    public function getData()
    {
        return $this->data;
    }
}
