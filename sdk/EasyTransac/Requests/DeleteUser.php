<?php

namespace EasyTransac\Requests;

use EasyTransac\Entities\Entity;

/**
 * API function /user/delete: closes a user account
 *
 * @package EasyTransac\Requests
 */
class DeleteUser extends Request
{
    /** @object:ActionResult **/
    protected $response;

    /**
     * Calls the API function.
     *
     * @param Entity $entity Request parameters.
     * @return \EasyTransac\Responses\StandardResponse
     */
    public function execute(Entity $entity)
    {
        return $this->call('/user/delete', $entity);
    }
}
