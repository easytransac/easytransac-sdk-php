<?php

namespace EasyTransac\Entities;

/**
 * Logo of a user (/user/logo): square PNG or JPEG image, at least 256x256, 200 KB maximum.
 *
 * @package EasyTransac\Entities
 */
class UserLogo extends Entity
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
     * Base64 encoded image (required).
     *
     * @var string|null
     * @map:Content
     */
    protected $content = null;

    /**
     * jpg, jpeg or png (required).
     *
     * @var string|null
     * @map:Extension
     */
    protected $extension = null;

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
    public function getContent()
    {
        return $this->content;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setContent($value)
    {
        $this->content = $value;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getExtension()
    {
        return $this->extension;
    }

    /**
     * @param string $value
     * @return $this
     */
    public function setExtension($value)
    {
        $this->extension = $value;
        return $this;
    }

    /**
     * Builds the logo from an image file (PNG or JPEG).
     *
     * @param string $path Path to a readable image file.
     * @return static
     * @throws \InvalidArgumentException If the file is not readable or not a PNG/JPEG file.
     */
    public static function fromFile($path)
    {
        $extension = strtolower(pathinfo((string) $path, PATHINFO_EXTENSION));
        if (!in_array($extension, ['png', 'jpg', 'jpeg'], true)) {
            throw new \InvalidArgumentException('Logo must be a PNG or JPEG file');
        }

        $content = is_readable($path) ? file_get_contents($path) : false;
        if ($content === false) {
            throw new \InvalidArgumentException(sprintf('Logo file not readable: %s', $path));
        }

        return (new static())
            ->setContent(base64_encode($content))
            ->setExtension($extension);
    }
}
