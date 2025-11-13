<?php

namespace App\Domain\User\Repositories;

use App\Domain\User\Models\User;

interface UserRepositoryInterface
{
    public function create(User $user): User;
    
    public function findById(int $id): ?User;
    
    public function findByEmail(string $email): ?User;
    
    public function getAll(): array;
    
    public function update(User $user): User;
    
    public function delete(int $id): bool;
}