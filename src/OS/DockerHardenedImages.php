<?php

namespace IPE\OS;

use IPE\Exception;
use IPE\Service\Container;

/**
 * The Debian-based Docker Hardened Images: they report ID=dhi and ID_LIKE=debian in /etc/os-release, and some of them don't define VERSION.
 */
class DockerHardenedImages extends Debian
{
    /**
     * {@inheritdoc}
     *
     * @see \IPE\OS::getIdentifier()
     */
    public static function getIdentifier()
    {
        return 'dhi';
    }

    /**
     * {@inheritdoc}
     *
     * @see \IPE\OS\Debian::fromOSRelease()
     */
    public static function fromOSRelease(array $data, Container $app)
    {
        if (!isset($data['ID_LIKE']) || !preg_match('/(?:^|\s)debian(?:\s|$)/', $data['ID_LIKE'])) {
            throw new Exception\UnsupportedOS("'/etc/os-release' defines ID=dhi without ID_LIKE=debian");
        }
        if ((!isset($data['VERSION']) || $data['VERSION'] === '') && isset($data['VERSION_ID'], $data['VERSION_CODENAME'])) {
            $data['VERSION'] = $data['VERSION_ID'] . ' (' . $data['VERSION_CODENAME'] . ')';
        }

        return parent::fromOSRelease($data, $app);
    }

    /**
     * {@inheritdoc}
     *
     * @see \IPE\OS::getDisplayName()
     */
    public function getDisplayName()
    {
        return 'Docker Hardened Images (based on ' . parent::getDisplayName() . ')';
    }
}
