<?php

namespace EasyTransac\Requests;

use EasyTransac\Entities\Entity;

/**
 * API function /payout/card: payout to a payment card
 *
 * @package EasyTransac\Requests
 */
class CardPayoutPayment extends Request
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
        return $this->call('/payout/card', $entity);
    }
}
