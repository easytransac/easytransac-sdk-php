<?php

namespace EasyTransac\Requests;

use EasyTransac\Entities\Entity;

/**
 * API function /user/activity/update: updates the activity questionnaire of a user
 *
 * @package EasyTransac\Requests
 */
class UpdateUserActivities extends Request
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
        return $this->call('/user/activity/update', $entity);
    }
}
