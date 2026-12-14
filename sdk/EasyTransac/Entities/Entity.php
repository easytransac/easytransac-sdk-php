<?php

namespace EasyTransac\Entities;

use EasyTransac\Core\CommentParser;
use EasyTransac\Core\Services;
use EasyTransac\Core\Logger;
use EasyTransac\Converters\BooleanToString;
use EasyTransac\Converters\YesNoLowerCase;

/**
 * Generic entity
 * @copyright EasyTransac
 */
abstract class Entity
{
    protected $mapping = [];
    protected $additionalFields = [];
    protected $converters = [];

    public function __construct()
    {
        $this->addConverter(new BooleanToString());
        $this->addConverter(new YesNoLowerCase());
        $this->makeMapping();
    }

    /**
     * Attach a api argument converter
     * @param \EasyTransac\Converters\IConverter $converter
     * @return \EasyTransac\Entities\Entity
     */
    public function addConverter(\EasyTransac\Converters\IConverter $converter)
    {
        $this->converters[] = $converter;

        return $this;
    }

    /**
     * Call all registred converters
     * @param Mixed $value
     * @return Mixed
     */
    public function callConverters($value)
    {
        if ($this->converters) {
            foreach ($this->converters as $converter) {
                $value = $converter->convert($value) ;
            }
        }

        return $value;
    }

    /**
     * Allows to set a value not yet implemented in the SDK but available in the API
     * @param String $name Name of the parameter to set
     * @param Array $arguments
     * @return mixed
     */
    public function __call($name, $arguments)
    {
        if (preg_match('#^get(.*)$#', $name, $matches)) {
            // Mapped field without an explicit getter (e.g. request entities used as responses).
            foreach ($this->mapping as $property => $field) {
                if ($field['type'] === 'map' && strcasecmp($field['name'], $matches[1]) === 0) {
                    return $this->{$property};
                }
            }

            if (array_key_exists($matches[1], $this->additionalFields)) {
                return $this->additionalFields[$matches[1]];
            }

            // API field names are case-insensitive (e.g. getClientIp() for "ClientIP").
            foreach ($this->additionalFields as $key => $value) {
                if (strcasecmp((string) $key, $matches[1]) === 0) {
                    return $value;
                }
            }

            return null;
        } elseif (preg_match('#^set(.*)$#', $name, $matches) && count($arguments) > 0) {
            $this->additionalFields[$matches[1]] = $arguments[0];
            return $this;
        }
    }

    /**
     * Allows to fill the entity with data returned by the EasyTransac API
     * @param Mixed $fields Array or \stdClass
     * @param Boolean $checkRequired
     * @return \EasyTransac\Entities\Entity
     */
    public function hydrate($fields, $checkRequired = false)
    {
        if (is_array($fields)) {
            $this->hydrateWithArray($fields, $checkRequired);
        } elseif (is_object($fields)) {
            $this->hydrateWithObject($fields, $checkRequired);
        }

        Logger::getInstance()->write($this->toArray());

        return $this;
    }

    /**
     * Prepares an array with the class fields formatted for the API
     * @return Array
     */
    public function toArray()
    {
        $out = [];
        foreach ($this->mapping as $key => $value) {
            if ($this->{$key} === null) {
                continue;
            }

            if ($value['type'] == 'map') {
                $out[$value['name']] = $this->callConverters($this->{$key});
            } elseif ($value['type'] == 'array') {
                $list = [];
                foreach ($this->{$key} as $c) {
                    $list[] = $c->toArray();
                }
                $out[$value['name']] = $list;
            } elseif ($value['type'] == 'object') {
                $out += $this->{$key}->toArray();
            }
        }

        // Add also the additional fields
        if (!empty($this->additionalFields)) {
            foreach ($this->additionalFields as $key => $additionalField) {
                if (is_array($additionalField)) {
                    $list = [];
                    foreach ($additionalField as $index => $c) {
                        $list[$index] = $c instanceof Entity ? $c->toArray() : $c;
                    }

                    $out[$key] = $list;
                } elseif ($additionalField instanceof Entity) {
                    $out += $additionalField->toArray();
                } else {
                    $out[$key] = $this->callConverters($additionalField);
                }
            }
        }

        return $out;
    }

    /**
     * Fill the entity with an list of entity (see: CreditCardList with comment tag @array)
     * @param Array<Entity> $itemsList
     * @param Boolean $checkRequired
     */
    protected function hydrateWithArray($itemsList, $checkRequired = false)
    {
        $field = null;
        foreach ($this->mapping as $key => $value) {
            if ($value['type'] == 'array') {
                $field = $value;
            }
        }

        if ($field == null) {
            return;
        }

        $list = [];
        foreach ($itemsList as $item) {
            $className = '\\EasyTransac\\Entities\\' . $field['name'];
            $e = new $className();
            $e->hydrate($item);
            $list[] = $e;
        }
        $this->{$field['field']} = $list;
    }

    /**
     * Fill the entity with the API json response
     * @param \stdClass $fields
     * @param Boolean $checkRequired
     */
    protected function hydrateWithObject($fields, $checkRequired = false)
    {
        $mapped = [];
        foreach ($this->mapping as $value) {
            $mapped[$value['name']] = true;
        }

        // Fields not described by the entity are kept, readable with getXxx().
        foreach (get_object_vars($fields) as $name => $field) {
            if (!isset($mapped[$name])) {
                $this->additionalFields[$name] = self::toPlainValue($field);
            }
        }

        foreach ($this->mapping as $key => $value) {
            if ($value['type'] == 'map' && property_exists($fields, $value['name'])) {
                $this->{$key} = $fields->{$value['name']};
            } elseif ($value['type'] == 'object' && property_exists($fields, $value['name'])) {
                $className = '\\EasyTransac\\Entities\\' . $value['name'];
                $e = new $className();
                $e->hydrate($fields->{$value['name']});
                $this->{$key} = $e;
            }
        }
    }

    /**
     * Make the mapping between class attributes and API fields
     */
    /**
     * Converts decoded JSON objects into associative arrays, recursively.
     *
     * @param mixed $value
     * @return mixed
     */
    private static function toPlainValue($value)
    {
        if (is_object($value)) {
            $value = get_object_vars($value);
        }

        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = self::toPlainValue($item);
            }
        }

        return $value;
    }

    private function makeMapping()
    {
        $parser = new CommentParser($this);

        foreach ($parser->parse() as $result) {
            $this->mapping[$result['field']] = $result;
        }
    }
}
