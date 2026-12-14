<?php

namespace EasyTransac\Requests;

use EasyTransac\Core\Services;
use EasyTransac\Entities\Entity;
use EasyTransac\Responses\StandardResponse;
use EasyTransac\Core\CommentParser;
use EasyTransac\Core\Security;
use EasyTransac\Core\Logger;

/**
 * Gerenic request
 * @copyright EasyTransac
 */
abstract class Request
{
    protected $requiredFields = [];

    /**
     * Calls the API function
     * @param Entity $entity
     * @return \EasyTransac\Responses\StandardResponse
     */
    abstract public function execute(Entity $entity);

    /**
     * Call a EasyTransac API function
     * @param String $funcName
     * @param Entity $entity
     */
    protected function call($funcName, Entity $entity)
    {
        try {
            $params = $entity->toArray();
            $response = Services::getInstance()->call($funcName, $params);
            $json = json_decode($response);

            if (!$json) {
                return (new StandardResponse())
                    ->setErrorMessage('Unable to json decode, response is malformed or empty');
            }

            if ($json->Code != '0') {
                return (new StandardResponse($json))
                    ->setErrorMessage($json->Error)
                    ->setErrorCode($json->Code);
            } else {
                $apiKey = (string) Services::getInstance()->getAPIKey();
                $sameSignature = property_exists($json, 'Signature')
                    && Security::verifySignature($json->Result ?? null, $apiKey, $json->Signature);

                if (!$sameSignature) {
                    Logger::getInstance()->write('Signature diff failed');
                    Logger::getInstance()->write('Response: ');
                    Logger::getInstance()->write($json);
                    Logger::getInstance()->write('Used API key fingerprint: ' . Security::keyFingerprint($apiKey));

                    return (new StandardResponse($json))
                        ->setErrorMessage('The signature is incorrect');
                }

                if (!$this->checkRequiredFields($json->Result)) {
                    return (new StandardResponse($json))
                        ->setErrorMessage('One or more required fields in the response are missing');
                }

                return $this->mapResponse($json->Result, $json);
            }
        } catch (\Throwable $e) {
            Logger::getInstance()->write(sprintf(
                '%s: %s in %s:%d',
                get_class($e),
                $e->getMessage(),
                $e->getFile(),
                $e->getLine()
            ));

            return (new StandardResponse())->setErrorMessage($e->getMessage());
        }
    }

    /**
     * Makes the relation between API field names and entity attributes and hydrates the correct entity
     * @param \stdClass $fields
     * @param \stdClass $json
     * @return \EasyTransac\Responses\StandardResponse
     */
    protected function mapResponse($fields, \stdClass $json)
    {
        $sr = new StandardResponse($json);
        $sr->setSuccess(true);
        $sr->setSameSignature(true);

        $parser = new CommentParser($this);

        $entity = null;
        foreach ($parser->parse() as $result) {
            if ($result['type'] == 'object') {
                $className = '\\EasyTransac\\Entities\\' . $result['name'];
                $entity = new $className();
                $entity->hydrate($fields, true);
                break;
            }
        }

        $sr->setContent($entity);

        return $sr;
    }

    /**
     * Returns true if all required fields are in the json response
     * @param Array|\stdClass $json
     * @return boolean
     */
    private function checkRequiredFields($json)
    {
        foreach ($this->requiredFields as $field) {
            if (
                (is_string($field) && is_object($json) && !property_exists($json, $field)) ||
                (!is_string($field) && (!$this->checkRequiredFields($field)))
            ) {
                return false;
            }
        }

        return true;
    }
}
