<?php

namespace Tests\Unit\Support;

use PHPUnit\Framework\TestCase;
use TSSGGSModule\Server\ClientArea;
use TSSGGSModule\Server\app\Client\Home;

/** Client actions that change a service need the WHMCS user permission (review 2.14.0, item 19) */
class ClientPermissionsTest extends TestCase
{
    /** @return string[] action names of the client page (method without HTML / JSON) */
    private static function actions(): array
    {
        $names = [];
        foreach((new \ReflectionClass(Home::class))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method)
        {
            if(!$method->isStatic() && preg_match('/^(\w+)(HTML|JSON)$/', $method->name, $m))
            {
                $names[] = $m[1];
            }
        }

        return array_unique($names);
    }

    public function testEveryListedActionExists(): void
    {
        $actions = self::actions();
        foreach(array_keys(ClientArea::PERMISSIONS) as $action)
        {
            $this->assertContains($action, $actions, $action);
        }
        $this->assertSame([], array_diff(array_unique(ClientArea::PERMISSIONS), ['orders', 'manageproducts', 'productsso']));
    }

    /** a new action that changes something is not open to a user who may only look */
    public function testEveryChangingActionNeedsAPermission(): void
    {
        foreach(self::actions() as $action)
        {
            if(preg_match('/^(create|cancel|change|confirm|buy|renew|reissue|remove|resend|revalidate|send|stop|submit|update|upgrade|install|generate|open)/', $action))
            {
                $this->assertArrayHasKey($action, ClientArea::PERMISSIONS, $action);
            }
        }
    }

    /** the answer comes from the user's own link to the account; a user without a link may do nothing */
    public function testPermissionIsReadFromTheUsersLink(): void
    {
        $ask = \Closure::bind(static function($user, $permission) {
            return self::userHasPermission($user, $permission, 7);
        }, null, ClientArea::class);

        $this->assertTrue($ask(self::userWith(['products', 'manageproducts']), 'manageproducts'));
        $this->assertFalse($ask(self::userWith(['products']), 'manageproducts'));
        $this->assertFalse($ask(self::userWith(null), 'manageproducts'));
    }

    /** @param string[]|null $granted null = not linked to the account */
    private static function userWith(?array $granted): object
    {
        return new class($granted) {
            public ?object $pivot = null;

            public function __construct(public ?array $granted)
            {
                $this->pivot = $this;
            }

            public function clients(): self
            {
                return $this;
            }

            public function where(string $column, int $id): self
            {
                return $this;
            }

            public function first(): ?self
            {
                return $this->granted === null ? null : $this;
            }

            public function getPermissions(): self
            {
                return $this;
            }

            public function hasPermission(string $permission): bool
            {
                return in_array($permission, (array)$this->granted, true);
            }
        };
    }
}
