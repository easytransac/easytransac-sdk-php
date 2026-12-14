<?php

namespace EasyTransac\Requests;

use EasyTransac\Entities\Entity;

/**
 * API function /user/payout: requests a payout of a user balance
 *
 * @package EasyTransac\Requests
 */
class UserPayout extends Request
{
    /** @object:PayoutsListResponse **/
    protected $response;

    /**
     * Calls the API function.
     *
     * @param Entity $entity Request parameters.
     * @return \EasyTransac\Responses\StandardResponse
     */
    public function execute(Entity $entity)
    {
        return $this->call('/user/payout', $entity);
    }
}
