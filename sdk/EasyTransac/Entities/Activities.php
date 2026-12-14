<?php

namespace EasyTransac\Entities;

/**
 * Activity questionnaire of a user (/user/activity/get and /user/activity/update).
 * Each answer (getActivityDescription(), getExpectedVolumes(), getNotProhibited(), getWebsitesUrl())
 * is an array with LastUpdate, Response, Status and Comment.
 *
 * @package EasyTransac\Entities
 */
class Activities extends Entity
{
}
