<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Domain\User\Models\User;
use App\Domain\User\Repositories\UserRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Models\EloquentUser;

class EloquentUserRepository implements UserRepositoryInterface
{
    public function create(User $user): User
    {
        $eloquentUser = EloquentUser::create([
            'name' => $user->getName(),
            'email' => $user->getEmail(),
            'password' => $user->getPassword(),
        ]);

        return $this->toDomainModel($eloquentUser);
    }

    public function findById(int $id): ?User
    {
        $eloquentUser = EloquentUser::find($id);

        return $eloquentUser ? $this->toDomainModel($eloquentUser) : null;
    }

    public function findByEmail(string $email): ?User
    {
        $eloquentUser = EloquentUser::where('email', $email)->first();

        return $eloquentUser ? $this->toDomainModel($eloquentUser) : null;
    }

    public function getAll(): array
    {
        return EloquentUser::all()
            ->map(fn($eloquentUser) => $this->toDomainModel($eloquentUser))
            ->toArray();
    }

    public function update(User $user): User
    {
        $eloquentUser = EloquentUser::findOrFail($user->getId());
        
        $eloquentUser->update([
            'name' => $user->getName(),
            'email' => $user->getEmail(),
        ]);

        return $this->toDomainModel($eloquentUser);
    }

    public function delete(int $id): bool
    {
        return EloquentUser::destroy($id) > 0;
    }

    // Mapea el modelo Eloquent al modelo de dominio
    private function toDomainModel(EloquentUser $eloquentUser): User
    {
        return new User(
            id: $eloquentUser->id,
            name: $eloquentUser->name,
            email: $eloquentUser->email,
            password: $eloquentUser->password,
            createdAt: $eloquentUser->created_at ? new \DateTime($eloquentUser->created_at) : null
        );
    }
}