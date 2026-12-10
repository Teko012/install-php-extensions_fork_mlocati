<?php

namespace IPE\Test\Extensions;

use IPE\Extension\Resolved;
use IPE\Extensions\statgrab;
use IPE\Filesystem;
use IPE\Option;
use IPE\OS;
use IPE\PHPInfo;
use IPE\SystemDependencies;
use IPE\SystemPackager\Package;
use IPE\Test\Support\TestCase;
use Mockery as M;

final class StatgrabTest extends TestCase
{
    /**
     * @return array<array{class-string<\IPE\OS>, list<string>, array<string, string>}>
     */
    public static function provideOperatingSystems()
    {
        return [
            [OS\Debian::class, [SystemDependencies\automake::HANDLE, SystemDependencies\libtool::HANDLE, SystemDependencies\linuxheaders::HANDLE], []],
            [OS\Alpine::class, [SystemDependencies\automake::HANDLE, SystemDependencies\libtool::HANDLE, SystemDependencies\linuxheaders::HANDLE], []],
            [OS\Wolfi::class, [SystemDependencies\automake::HANDLE, SystemDependencies\libtool::HANDLE, SystemDependencies\linuxheaders::HANDLE], []],
            [OS\AlmaLinux::class, [SystemDependencies\automake::HANDLE, SystemDependencies\libtool::HANDLE, SystemDependencies\linuxheaders::HANDLE], []],
            [OS\MacOS::class, [SystemDependencies\automake::HANDLE, SystemDependencies\libtool::HANDLE], ['LDFLAGS' => '-Wl,-framework,IOKit -Wl,-framework,CoreFoundation']],
        ];
    }

    /**
     * @dataProvider provideOperatingSystems
     *
     * @param class-string<\IPE\OS> $osClass
     * @param list<string> $expectedDependencies
     * @param array<string, string> $expectedEnvironment
     *
     * @return void
     */
    public function testBundledLibrary($osClass, array $expectedDependencies, array $expectedEnvironment)
    {
        $php = M::mock(PHPInfo::class);
        /** @var \IPE\OS&\Mockery\MockInterface $os */
        $os = M::mock($osClass);
        $extension = new statgrab($php, $os, self::createBuildTools($php, M::mock(Filesystem::class), $os));
        $context = self::createBuildContext();
        self::assertTrue($extension->supportsNTS());
        self::assertTrue($extension->supportsZTS());
        self::assertFalse($extension->canUseVersion(Resolved::ORIGIN_PECL, '2.2.0'));
        self::assertTrue($extension->canUseVersion(Resolved::ORIGIN_COMPOSER, '2.3.3'));
        self::assertSame($expectedDependencies, $extension->getRequiredSystemDependencies('2.3.3', new Option\Values()));
        self::assertSame(['--with-statgrab=bundled'], $extension->getConfigureArguments($context));
        self::assertSame($expectedEnvironment, $extension->getConfigureEnvironment($context));
        self::assertSame([], $extension->getSystemPackageNames(new Package('php86-php-cli', '8.6.0-1.el9.remi', 'php86-php')));
    }
}
