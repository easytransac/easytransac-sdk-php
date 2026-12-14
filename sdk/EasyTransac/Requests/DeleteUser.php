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
        // Without a target the API closes the account of the API key owner itself.
        $target = $entity->toArray();
        $hasTarget = false;
        foreach ($target as $key => $value) {
            if (in_array(strtolower((string) $key), ['email', 'id', 'token'], true) && trim((string) $value) !== '') {
                $hasTarget = true;
            }
        }

        if (!$hasTarget) {
            return (new \EasyTransac\Responses\StandardResponse())
                ->setErrorMessage('The user to delete must be identified by Email or Id');
        }

        return $this->call('/user/delete', $entity);
    }
}
