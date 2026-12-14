<?php

namespace EasyTransac\Requests;

use EasyTransac\Entities\Entity;

/**
 * API function /payout/bank: payout to a bank account
 *
 * @package EasyTransac\Requests
 */
class BankPayoutPayment extends Request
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
        return $this->call('/payout/bank', $entity);
    }
}
