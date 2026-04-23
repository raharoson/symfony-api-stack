<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\User as UserDto;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

readonly class UserProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): UserDto
    {
        $entity = new User();
        $entity->setEmail($data->email);
        $entity->setPassword($this->passwordHasher->hashPassword($entity, $data->plainPassword));
        $entity->setRoles($data->roles ?? []);

        $this->entityManager->persist($entity);
        $this->entityManager->flush();

        return UserDto::fromEntity($entity);
    }
}
