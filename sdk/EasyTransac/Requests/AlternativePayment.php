<?php

namespace EasyTransac\Requests;

use EasyTransac\Entities\Entity;

/**
 * API function /payment/alternative: payment with an alternative payment method
 *
 * @package EasyTransac\Requests
 */
class AlternativePayment extends Request
{
    /** @object:DoneTransaction **/
    protected $response;

    /**
     * Calls the API function.
     *
     * @param Entity $entity Request parameters.
     * @return \EasyTransac\Responses\StandardResponse
     */
    public function execute(Entity $entity)
    {
        return $this->call('/payment/alternative', $entity);
    }
}
