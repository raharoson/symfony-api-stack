<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\Pagination\Pagination;
use ApiPlatform\State\Pagination\TraversablePaginator;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\User;
use App\Repository\UserRepository;

readonly class UserCollectionProvider implements ProviderInterface
{
    public function __construct(
        private UserRepository $repository,
        private Pagination $pagination,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): TraversablePaginator
    {
        [$page, , $itemsPerPage] = $this->pagination->getPagination($operation, $context);

        $offset = (int) (($page - 1) * $itemsPerPage);
        $limit  = (int) $itemsPerPage;

        $items = array_map(
            static fn ($entity) => User::fromEntity($entity),
            $this->repository->findBy([], [], $limit, $offset)
        );

        $total = $this->repository->count([]);

        return new TraversablePaginator(
            new \ArrayIterator($items),
            $page,
            $itemsPerPage,
            $total,
        );
    }
}
