<?php

namespace EasyTransac\Requests;

use EasyTransac\Entities\Entity;

/**
 * API function /user/add/individual: creates an individual user account
 *
 * @package EasyTransac\Requests
 */
class AddIndividualUser extends Request
{
    /** @object:User **/
    protected $response;

    /**
     * Calls the API function.
     *
     * @param Entity $entity Request parameters.
     * @return \EasyTransac\Responses\StandardResponse
     */
    public function execute(Entity $entity)
    {
        return $this->call('/user/add/individual', $entity);
    }
}
