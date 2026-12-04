<?php

namespace IPE\Extensions;

use IPE\Extension;
use IPE\Option;
use IPE\OS;
use IPE\SystemDependencies;

final class yar extends Extension implements
    Extension\AvailableAsComposerPackage,
    Extension\AvailableOnPECL,
    Extension\DeclaresDefaultVersion,
    Extension\DependsOnExtensions,
    Extension\PatchesSourceCode,
    Extension\ProvidesConfigureArguments,
    Extension\RequiresSystemDependencies
{
    /**
     * @public
     * @var string
     */
    const HANDLE = 'yar';

    /**
     * {@inheritdoc}
     *
     * @see \IPE\Extension::getHandle()
     */
    public static function getHandle()
    {
        return self::HANDLE;
    }

    /**
     * {@inheritdoc}
     *
     * @see \IPE\Extension::getSupportedPHPVersions()
     */
    public static function getSupportedPHPVersions()
    {
        return ['5.5', '5.6', '7.0', '7.1', '7.2', '7.3', '7.4', '8.0', '8.1', '8.2', '8.3', '8.4', '8.5'];
    }

    /**
     * {@inheritdoc}
     *
     * @see \IPE\Extension::getInstalledNames()
     */
    public static function getInstalledNames()
    {
        return ['yar'];
    }

    /**
     * {@inheritdoc}
     *
     * @see \IPE\Extension\AvailableAsComposerPackage::getComposerPackageName()
     */
    public static function getComposerPackageName()
    {
        return 'laruence/yar';
    }

    /**
     * {@inheritdoc}
     *
     * @see \IPE\Extension\AvailableOnPECL::getPECLHandle()
     */
    public static function getPECLHandle()
    {
        return 'yar';
    }

    /**
     * {@inheritdoc}
     *
     * @see \IPE\Extension\AvailableOnPECL::getPECLCategory()
     */
    public static function getPECLCategory()
    {
        return 'Web Services';
    }

    /**
     * {@inheritdoc}
     *
     * @see \IPE\Extension\DeclaresDefaultVersion::getDefaultVersionRequirements()
     */
    public function getDefaultVersionRequirements()
    {
        return $this->php->getMajorMinorVersion() <= 506 ? '1.2.5' : '';
    }

    /**
     * {@inheritdoc}
     *
     * @see \IPE\Extension\DependsOnExtensions::getRequiredExtensions()
     */
    public function getRequiredExtensions($version)
    {
        return [];
    }

    /**
     * {@inheritdoc}
     *
     * @see \IPE\Extension\DependsOnExtensions::getOptionalExtensions()
     */
    public function getOptionalExtensions($version)
    {
        return [msgpack::HANDLE];
    }

    /**
     * {@inheritdoc}
     *
     * @see \IPE\Extension\RequiresSystemDependencies::getRequiredSystemDependencies()
     */
    public function getRequiredSystemDependencies($version, Option\Values $options)
    {
        return [SystemDependencies\libcurl::HANDLE, SystemDependencies\libopenssl::HANDLE];
    }

    /**
     * {@inheritdoc}
     *
     * @see \IPE\Extension\ProvidesConfigureArguments::getConfigureArguments()
     */
    public function getConfigureArguments(Extension\BuildContext $context)
    {
        $result = [];
        // On macOS, configure looks for libcurl only in /usr and /usr/local
        if ($this->os instanceof OS\MacOS) {
            $result[] = '--with-curl=' . $this->os->getSystemPackager()->getFormulaPrefix('curl');
        }
        if (self::isVersionAtLeast($context->getVersion(), '1.2.4') && in_array(msgpack::HANDLE, $this->php->getInstalledExtensions(), true)) {
            $result[] = '--enable-msgpack';
        }

        return $result;
    }

    /**
     * {@inheritdoc}
     *
     * config.m4 looks for the headers of curl only in /usr/include, /usr/local/include and the multiarch directory of x86_64, so it fails on the other architectures (for example, on ARM64 with the PHP of Debian or Ubuntu).
     *
     * @see \IPE\Extension\PatchesSourceCode::patchSourceCode()
     */
    public function patchSourceCode(Extension\BuildContext $context)
    {
        $fs = $this->os->getFilesystem();
        $file = "{$context->getSourceDirectory()}/config.m4";
        $code = $fs->readFile($file);
        $search = '/usr/include /usr/local/include /usr/include/x86_64-linux-gnu; do';
        if (strpos($code, $search) === false) {
            return;
        }
        $replace = '/usr/include /usr/local/include /usr/include/x86_64-linux-gnu /usr/include/aarch64-linux-gnu /usr/include/arm-linux-gnueabihf /usr/include/i386-linux-gnu /usr/include/riscv64-linux-gnu /usr/include/powerpc64le-linux-gnu /usr/include/s390x-linux-gnu; do';
        $fs->writeFile($file, str_replace($search, $replace, $code));
    }
}
