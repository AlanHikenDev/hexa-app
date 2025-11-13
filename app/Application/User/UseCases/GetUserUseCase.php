<?php

namespace App\Application\User\UseCases;

use App\Application\User\DTOs\UserDTO;
use App\Domain\User\Exceptions\UserNotFoundException;
use App\Domain\User\Repositories\UserRepositoryInterface;

class GetUserUseCase
{
    public function __construct(
        private UserRepositoryInterface $userRepository
    ) {}

    public function execute(int $userId): UserDTO
    {
        $user = $this->userRepository->findById($userId);

        if (!$user) {
            throw new UserNotFoundException($userId);
        }

        return UserDTO::fromDomainModel($user);
    }

    public function getAll(): array
    {
        $users = $this->userRepository->getAll();

        return array_map(
            fn($user) => UserDTO::fromDomainModel($user)->toArray(),
            $users
        );
    }
}