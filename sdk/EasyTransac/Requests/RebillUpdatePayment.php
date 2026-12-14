<?php

namespace EasyTransac\Requests;

use EasyTransac\Entities\Entity;

/**
 * API function /payment/rebill/update: updates a recurring payment
 *
 * @package EasyTransac\Requests
 */
class RebillUpdatePayment extends Request
{
    /** @object:Rebill **/
    protected $response;

    /**
     * Calls the API function.
     *
     * @param Entity $entity Request parameters.
     * @return \EasyTransac\Responses\StandardResponse
     */
    public function execute(Entity $entity)
    {
        return $this->call('/payment/rebill/update', $entity);
    }
}
