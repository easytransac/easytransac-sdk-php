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
        // The API falls back to the API key owner when the target is missing or invalid
        // (empty or zero Id, unknown Token): require an explicit Email or a positive Id.
        $email = null;
        $id = null;
        foreach ($entity->toArray() as $key => $value) {
            $key = strtolower((string) $key);
            if ($key === 'email') {
                $email = trim((string) $value);
            } elseif ($key === 'id') {
                $id = trim((string) $value);
            }
        }

        $validEmail = $email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
        $validId = $id !== null && preg_match('/^[1-9][0-9]*$/', $id) === 1;

        if (!$validEmail && !$validId) {
            return (new \EasyTransac\Responses\StandardResponse())
                ->setErrorMessage('The user to delete must be identified by a valid Email or Id');
        }

        return $this->call('/user/delete', $entity);
    }
}
