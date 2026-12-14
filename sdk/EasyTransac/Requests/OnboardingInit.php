<?php

namespace EasyTransac\Requests;

use EasyTransac\Entities\Entity;

/**
 * API function /onboarding/init: starts the onboarding (KYC) of a user
 *
 * @package EasyTransac\Requests
 */
class OnboardingInit extends Request
{
    /** @object:Onboarding **/
    protected $response;

    /**
     * Calls the API function.
     *
     * @param Entity $entity Request parameters.
     * @return \EasyTransac\Responses\StandardResponse
     */
    public function execute(Entity $entity)
    {
        return $this->call('/onboarding/init', $entity);
    }
}
