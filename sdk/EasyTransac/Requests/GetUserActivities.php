<?php

namespace EasyTransac\Requests;

use EasyTransac\Entities\Entity;

/**
 * API function /user/activity/get: gets the activity questionnaire of a user
 *
 * @package EasyTransac\Requests
 */
class GetUserActivities extends Request
{
    /** @object:Activities **/
    protected $response;

    /**
     * Calls the API function.
     *
     * @param Entity $entity Request parameters.
     * @return \EasyTransac\Responses\StandardResponse
     */
    public function execute(Entity $entity)
    {
        return $this->call('/user/activity/get', $entity);
    }
}
