<?php

namespace EasyTransac\Entities;

/**
 * Identifies a user by Email or Id (e.g. /user/activity/get).
 *
 * @package EasyTransac\Entities
 */
class UserReference extends Entity
{
    /**
     * @var string|null
     * @map:Email
     */
    protected $email = null;

    /**
     * @var string|null
     * @map:Id
     */
    protected $id = null;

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
}
