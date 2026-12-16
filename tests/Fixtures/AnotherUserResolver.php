<?php

declare(strict_types=1);

namespace LdapAuthBundle\Tests\Fixtures;

use LdapAuthBundle\Security\LdapUser;
use LdapAuthBundle\Security\LdapUserResolverInterface;
use Symfony\Component\Security\Core\User\UserInterface;

final class AnotherUserResolver implements LdapUserResolverInterface
{
    public function resolve(string $identifier): UserInterface
    {
        return new LdapUser($identifier, ['ROLE_OTHER']);
    }
}
