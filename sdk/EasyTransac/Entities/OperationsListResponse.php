<?php

namespace EasyTransac\Entities;

/**
 * Response of the /user/operations API function: read the operations with getItems().
 *
 * Extends PaymentPageInfos for backward compatibility with previous versions of the SDK.
 *
 * @package EasyTransac\Entities
 */
class OperationsListResponse extends PaymentPageInfos
{
    /**
     * @var Operation[]|null
     * @array:Operation
     */
    protected $operations = null;

    /**
     * Operations of the list response.
     *
     * @return Operation[]
     */
    public function getItems()
    {
        return $this->operations ?? [];
    }
}
