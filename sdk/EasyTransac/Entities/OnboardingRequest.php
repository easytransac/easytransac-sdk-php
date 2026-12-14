<?php

namespace EasyTransac\Entities;

/**
 * Start of the onboarding (KYC) of a user (/onboarding/init).
 *
 * @package EasyTransac\Entities
 */
class OnboardingRequest extends Entity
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
     * URL the user returns to after the onboarding (required).
     *
     * @var string|null
     * @map:ReturnUrl
     */
    protected $returnUrl = null;

    /**
     * yes to also send the onboarding link by email.
     *
     * @var string|null
     * @map:SendEmail
     */
    protected $sendEmail = null;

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
    public function getReturnUrl()
    {
        return $this->returnUrl;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setReturnUrl($value)
    {
        $this->returnUrl = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getSendEmail()
    {
        return $this->sendEmail;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setSendEmail($value)
    {
        $this->sendEmail = $value;
        return $this;
    }
}
