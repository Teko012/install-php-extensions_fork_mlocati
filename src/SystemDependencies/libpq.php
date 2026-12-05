<?php

namespace IPE\SystemDependencies;

use IPE\Installer\State;
use IPE\OS;
use IPE\SystemDependency;
use IPE\SystemPackager\Packages;

final class libpq extends SystemDependency
{
    /**
     * @public
     * @var string
     */
    const HANDLE = 'lib-pq';

    /**
     * {@inheritdoc}
     *
     * @see \IPE\SystemDependency::getHandle()
     */
    public static function getHandle()
    {
        return self::HANDLE;
    }

    /**
     * {@inheritdoc}
     *
     * @see \IPE\SystemDependency::getSystemPackages()
     */
    public function getSystemPackages(State $state)
    {
        if ($this->os instanceof OS\Alpine) {
            // libpq (the library) exists in every version of Alpine: postgresql-libs just depends on it, and it adds libecpg that we never use
            if ($this->os->getNumericVersion() >= 315) {
                // postgresql-dev provides the headers of the server too, and it pulls in clang and llvm
                return new Packages(
                    ['libpq'],
                    ['libpq-dev']
                );
            }

            return new Packages(
                ['libpq'],
                ['postgresql-dev']
            );
        }
        if ($this->os instanceof OS\Posix\WolfiLike) {
            return new Packages(
                ['libpq'],
                ['postgresql-dev']
            );
        }
        if ($this->os instanceof OS\Posix\DebianLike) {
            return new Packages(
                ['libpq5'],
                ['libpq-dev']
            );
        }
        if ($this->os instanceof OS\Posix\RHELLike) {
            return new Packages(
                ['libpq'],
                ['libpq-devel']
            );
        }
        if ($this->os instanceof OS\MacOS) {
            return new Packages(
                ['libpq']
            );
        }

        throw $this->createUnknownPackagesException();
    }
}
