<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use App\Entity\User as UserEntity;
use App\State\UserCollectionProvider;
use App\State\UserProvider;

#[ApiResource(operations: [
    new Get(
        uriTemplate: '/users/{id}',
        provider: UserProvider::class
    ),
    new GetCollection(
        uriTemplate: '/users',
        paginationEnabled: true,
        paginationItemsPerPage: 30,
        provider: UserCollectionProvider::class
    )
])]
class User
{
    #[ApiProperty(identifier: true)]
    public ?int $id = null;

    public function __construct(
        public string $email
    ) {
    }

    public static function fromEntity(UserEntity $user): self
    {
        $dto = new self(email: $user->getEmail());
        $dto->id = $user->getId();

        return $dto;
    }
}
