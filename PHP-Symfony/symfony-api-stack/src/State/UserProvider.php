<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Repository\UserRepository;
use App\ApiResource\User;

readonly class UserProvider implements ProviderInterface
{
    public function __construct(
        private UserRepository $repository
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        $user = $this->repository->find($uriVariables['id']);

        return User::fromEntity($user);
    }
}
