<?php

namespace EasyTransac\Entities;

/**
 * Onboarding session: redirect the user to RedirectUrl.
 *
 * @package EasyTransac\Entities
 */
class Onboarding extends Entity
{
    /**
     * @var string|null
     * @map:Id
     */
    protected $id = null;

    /**
     * @var string|null
     * @map:Status
     */
    protected $status = null;

    /**
     * @var int|null
     * @map:UserId
     */
    protected $userId = null;

    /**
     * Current KYC level.
     *
     * @var string|null
     * @map:KYC
     */
    protected $kYC = null;

    /**
     * @var string|null
     * @map:RedirectUrl
     */
    protected $redirectUrl = null;

    /**
     * Expiry as a Unix timestamp.
     *
     * @var int|null
     * @map:Expires
     */
    protected $expires = null;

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
    public function getStatus()
    {
        return $this->status;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setStatus($value)
    {
        $this->status = $value;
        return $this;
    }

    /**
     * @return int|null
     */
    public function getUserId()
    {
        return $this->userId;
    }

    /**
     * @param int $value
     * @return $this
     */
    public function setUserId($value)
    {
        $this->userId = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getKYC()
    {
        return $this->kYC;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setKYC($value)
    {
        $this->kYC = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getRedirectUrl()
    {
        return $this->redirectUrl;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setRedirectUrl($value)
    {
        $this->redirectUrl = $value;
        return $this;
    }

    /**
     * @return int|null
     */
    public function getExpires()
    {
        return $this->expires;
    }

    /**
     * @param int $value
     * @return $this
     */
    public function setExpires($value)
    {
        $this->expires = $value;
        return $this;
    }
}
