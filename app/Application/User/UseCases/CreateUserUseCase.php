<?php

namespace App\Application\User\UseCases;

use App\Application\User\DTOs\CreateUserDTO;
use App\Application\User\DTOs\UserDTO;
use App\Domain\User\Models\User;
use App\Domain\User\Repositories\UserRepositoryInterface;
use Illuminate\Support\Facades\Hash;

class CreateUserUseCase
{
    public function __construct(
        private UserRepositoryInterface $userRepository
    ) {}

    public function execute(CreateUserDTO $dto): UserDTO
    {
        // Crear entidad de dominio
        $user = new User(
            id: null,
            name: $dto->name,
            email: $dto->email,
            password: Hash::make($dto->password)
        );

        // Persistir a través del repositorio
        $createdUser = $this->userRepository->create($user);

        // Retornar DTO de respuesta
        return UserDTO::fromDomainModel($createdUser);
    }
}