<?php

namespace EasyTransac\Requests;

use EasyTransac\Entities\Entity;

/**
 * API function /payment/sdd/list: lists the bank accounts (SDD mandates) of a customer
 *
 * @package EasyTransac\Requests
 */
class SddList extends Request
{
    /** @object:BankAccount **/
    protected $response;

    /**
     * Calls the API function.
     *
     * @param Entity $entity Request parameters.
     * @return \EasyTransac\Responses\StandardResponse
     */
    public function execute(Entity $entity)
    {
        return $this->call('/payment/sdd/list', $entity);
    }
}
