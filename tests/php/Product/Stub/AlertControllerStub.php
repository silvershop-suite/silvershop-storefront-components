<?php

declare(strict_types=1);

namespace SilverShop\StorefrontComponents\Tests\Product\Stub;

use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Dev\TestOnly;

/**
 * Stands in for the address of silvershop-suite/stock-alerts. A test gives it the module's name.
 */
class AlertControllerStub extends Controller implements TestOnly
{
    /**
     * @var array<string, mixed>
     */
    public static array $answer = [];

    /**
     * @var list<array<string, mixed>>
     */
    public static array $sent = [];

    public function subscribe(HTTPRequest $request): HTTPResponse
    {
        self::$sent[] = $request->postVars() + [
            'ip' => $request->getIP(),
            'accept' => $request->getHeader('Accept'),
            'hasSession' => $request->hasSession(),
        ];

        return HTTPResponse::create((string) json_encode(self::$answer));
    }
}
