<?php

namespace EasyTransac\Entities;

/**
 * Update of the activity questionnaire of a user (/user/activity/update): at least one answer.
 *
 * @package EasyTransac\Entities
 */
class ActivitiesUpdate extends Entity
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
     * @map:ActivityDescription
     */
    protected $activityDescription = null;

    /**
     * 0-1000, 1000-5000, 5000-10000, 10000-50000, 50000-100000 or +100000.
     *
     * @var string|null
     * @map:ExpectedVolumes
     */
    protected $expectedVolumes = null;

    /**
     * yes or no.
     *
     * @var string|null
     * @map:NotProhibited
     */
    protected $notProhibited = null;

    /**
     * URLs separated by ";;".
     *
     * @var string|null
     * @map:WebsitesUrl
     */
    protected $websitesUrl = null;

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
    public function getActivityDescription()
    {
        return $this->activityDescription;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setActivityDescription($value)
    {
        $this->activityDescription = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getExpectedVolumes()
    {
        return $this->expectedVolumes;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setExpectedVolumes($value)
    {
        $this->expectedVolumes = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getNotProhibited()
    {
        return $this->notProhibited;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setNotProhibited($value)
    {
        $this->notProhibited = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getWebsitesUrl()
    {
        return $this->websitesUrl;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setWebsitesUrl($value)
    {
        $this->websitesUrl = $value;
        return $this;
    }
}
