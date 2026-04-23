<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use App\Entity\User as UserEntity;
use App\State\UserCollectionProvider;
use App\State\UserProcessor;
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
        provider: UserCollectionProvider::class,
        parameters: [
            'email' => new QueryParameter(description: 'Recherche partielle sur l\'email'),
        ]
    ),
    new Post(
        uriTemplate: '/users',
        processor: UserProcessor::class
    ),
])]
class User
{
    #[ApiProperty(identifier: true)]
    public ?int $id = null;

    public string $email = '';

    #[ApiProperty(readable: false)]
    public string $plainPassword = '';

    public array $roles = [];

    public static function fromEntity(UserEntity $user): self
    {
        $dto = new self();
        $dto->id = $user->getId();
        $dto->email = $user->getEmail();
        $dto->roles = $user->getRoles();

        return $dto;
    }
}
