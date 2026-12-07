<?php

use PHPUnit\Framework\TestCase;

final class AuthFacadeConstructionCoverageTest extends TestCase
{
    public function testConstructionIsPrivateAndCannotChangeTheDriverRegistry(): void
    {
        $constructor = new ReflectionMethod(\Auth\Auth::class, '__construct');
        self::assertTrue($constructor->isPrivate());
        self::assertTrue($constructor->isFinal());
        $registry = new ReflectionProperty(\Auth\Auth::class, '_instances');
        $before = $registry->getValue();

        // Exercise the class-scope construction boundary without weakening it:
        // internal factories must not replace or initialize global drivers.
        $internalFactory = Closure::bind(static fn () => new \Auth\Auth(), null, \Auth\Auth::class);
        self::assertInstanceOf(\Auth\Auth::class, $internalFactory());
        self::assertSame($before, $registry->getValue());

        $this->expectException(Error::class);
        new \Auth\Auth();
    }
}
