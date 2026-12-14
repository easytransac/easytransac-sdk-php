<?php

namespace EasyTransac\Entities;

/**
 * Result of an action returning a confirmation message (user deletion, logo update).
 *
 * @package EasyTransac\Entities
 */
class ActionResult extends Entity
{
    /**
     * User ID.
     *
     * @var int|null
     * @map:Id
     */
    protected $id = null;

    /**
     * Localized confirmation message.
     *
     * @var string|null
     * @map:Message
     */
    protected $message = null;

    /**
     * @return int|null
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * @param int $value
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
    public function getMessage()
    {
        return $this->message;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setMessage($value)
    {
        $this->message = $value;
        return $this;
    }
}
