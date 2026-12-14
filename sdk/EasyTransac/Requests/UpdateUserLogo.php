<?php

namespace EasyTransac\Requests;

use EasyTransac\Entities\Entity;

/**
 * API function /user/logo: sets the logo of a user
 *
 * @package EasyTransac\Requests
 */
class UpdateUserLogo extends Request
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
        return $this->call('/user/logo', $entity);
    }
}
