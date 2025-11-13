<?php

namespace App\Domain\User\Services;

use App\Domain\User\Models\User;
use App\Domain\User\Repositories\UserRepositoryInterface;
use App\Domain\User\Exceptions\UserNotFoundException;

/**
 * Servicio de dominio que encapsula lógica de negocio compleja
 * relacionada con usuarios que no pertenece a un caso de uso específico
 */
class UserService
{
    public function __construct(
        private UserRepositoryInterface $userRepository
    ) {}

    /**
     * Valida si un email ya está en uso
     */
    public function emailExists(string $email): bool
    {
        return $this->userRepository->findByEmail($email) !== null;
    }

    /**
     * Verifica si un usuario puede ser eliminado
     * (puede incluir lógica de negocio compleja)
     */
    public function canBeDeleted(int $userId): bool
    {
        $user = $this->userRepository->findById($userId);
        
        if (!$user) {
            throw new UserNotFoundException($userId);
        }

        // Ejemplo: Un usuario puede ser eliminado si no es admin
        // o si no tiene ciertas condiciones de negocio
        return true; // Aquí irían validaciones de negocio reales
    }

    /**
     * Calcula estadísticas o métricas sobre el usuario
     */
    public function getUserStatistics(int $userId): array
    {
        $user = $this->userRepository->findById($userId);
        
        if (!$user) {
            throw new UserNotFoundException($userId);
        }

        // Ejemplo de lógica de dominio compleja
        $accountAge = $user->getCreatedAt()->diff(new \DateTime())->days;
        
        return [
            'account_age_days' => $accountAge,
            'is_new_user' => $accountAge < 30,
            'email_domain' => $this->extractDomain($user->getEmail()),
        ];
    }

    /**
     * Valida reglas de negocio para actualización de usuario
     */
    public function validateUpdate(User $user, array $newData): array
    {
        $errors = [];

        // Validar que el nuevo email no esté en uso por otro usuario
        if (isset($newData['email'])) {
            $existingUser = $this->userRepository->findByEmail($newData['email']);
            
            // Solo es error si existe otro usuario con ese email
            if ($existingUser && $existingUser->getId() !== $user->getId()) {
                $errors[] = 'Email already in use by another user';
            }
        }

        // Validar reglas de dominio específicas
        if (isset($newData['name']) && strlen($newData['name']) < 3) {
            $errors[] = 'Name must be at least 3 characters';
        }

        return $errors;
    }

    /**
     * Determina si dos usuarios son similares (por ejemplo, para detectar duplicados)
     */
    public function areSimilar(User $user1, User $user2): bool
    {
        // Lógica de negocio para determinar similitud
        $emailSimilar = $this->extractDomain($user1->getEmail()) === 
                       $this->extractDomain($user2->getEmail());
        
        $nameSimilar = strtolower($user1->getName()) === 
                      strtolower($user2->getName());

        return $emailSimilar && $nameSimilar;
    }

    /**
     * Genera un nombre de usuario único basado en el nombre y email
     */
    public function generateUsername(string $name, string $email): string
    {
        $baseName = strtolower(str_replace(' ', '', $name));
        $domain = $this->extractDomain($email);
        
        return substr($baseName, 0, 10) . '_' . substr($domain, 0, 5);
    }

    /**
     * Método privado auxiliar
     */
    private function extractDomain(string $email): string
    {
        $parts = explode('@', $email);
        return $parts[1] ?? '';
    }
}