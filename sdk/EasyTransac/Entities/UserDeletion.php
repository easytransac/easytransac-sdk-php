<?php

namespace EasyTransac\Entities;

/**
 * Closing of a user account (/user/delete). Irreversible.
 *
 * @package EasyTransac\Entities
 */
class UserDeletion extends Entity
{
    /**
     * Target user (or Id).
     *
     * @var string|null
     * @map:Email
     */
    protected $email = null;

    /**
     * Target user (or Email).
     *
     * @var string|null
     * @map:Id
     */
    protected $id = null;

    /**
     * @var string|null
     * @map:Reason
     */
    protected $reason = null;

    /**
     * @return string|null
     */
    public function getEmail()
    {
        return $this->email;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setEmail($value)
    {
        $this->email = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setId($value)
    {
        $this->id = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getReason()
    {
        return $this->reason;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setReason($value)
    {
        $this->reason = $value;
        return $this;
    }
}
