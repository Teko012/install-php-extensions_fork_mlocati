<?php

namespace IPE\Test\Extensions;

use IPE\Extensions\zmq;
use IPE\Filesystem;
use IPE\OS;
use IPE\PHPInfo;
use IPE\Test\Support\TestCase;
use Mockery as M;

final class ZmqTest extends TestCase
{
    const HEADER = '/tmp/ipe/ext/php_zmq_private.h';

    /**
     * @param string|null $original the content of the header (null if it doesn't exist)
     * @param string|null $expected the expected new content of the header (null if it must not change)
     *
     * @return void
     */
    private static function assertPatch($original, $expected)
    {
        $fs = M::mock(Filesystem::class);
        $fs->shouldReceive('isFile')->once()->with(self::HEADER)->andReturn($original !== null);
        if ($original === null) {
            $fs->shouldNotReceive('readFile');
        } else {
            $fs->shouldReceive('readFile')->once()->with(self::HEADER)->andReturn($original);
        }
        if ($expected === null) {
            $fs->shouldNotReceive('writeFile');
        } else {
            $fs->shouldReceive('writeFile')->once()->with(self::HEADER, $expected);
        }
        $os = M::mock(OS\Debian::class);
        $os->shouldReceive('getFilesystem')->andReturn($fs);
        (new zmq(M::mock(PHPInfo::class), $os))->patchSourceCode(self::createBuildContext());
    }

    /**
     * @return void
     */
    public function testIncludeZmqUtilsWithLibzmq40()
    {
        self::assertPatch(
            "#include \"main/php_ini.h\"\n\n#include <zmq.h>\n\n#ifdef HAVE_CZMQ\n",
            "#include \"main/php_ini.h\"\n\n#include <zmq.h>\n#if ZMQ_VERSION_MAJOR == 4 && ZMQ_VERSION_MINOR == 0\n# include <zmq_utils.h>\n#endif\n\n#ifdef HAVE_CZMQ\n"
        );
    }

    /**
     * @return void
     */
    public function testAlreadyIncludesZmqUtils()
    {
        self::assertPatch("#include <zmq.h>\n#include <zmq_utils.h>\n", null);
    }

    /**
     * @return void
     */
    public function testHeaderWithoutZmqInclude()
    {
        self::assertPatch("#include \"php_zmq_other.h\"\n", null);
    }

    /**
     * @return void
     */
    public function testMissingHeader()
    {
        self::assertPatch(null, null);
    }
}
