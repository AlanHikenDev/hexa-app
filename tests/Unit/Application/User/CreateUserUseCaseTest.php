<?php

namespace Tests\Unit\Application\User;

use App\Application\User\DTOs\CreateUserDTO;
use App\Application\User\UseCases\CreateUserUseCase;
use App\Domain\User\Models\User;
use App\Domain\User\Repositories\UserRepositoryInterface;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CreateUserUseCaseTest extends TestCase
{
    /** @var UserRepositoryInterface&MockInterface */
    private $repository;
    
    private CreateUserUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Usando anotación PHPDoc para que el IDE reconozca los métodos
        /** @var UserRepositoryInterface&MockInterface $repository */
        $repository = Mockery::mock(UserRepositoryInterface::class);
        $this->repository = $repository;
        
        $this->useCase = new CreateUserUseCase($this->repository);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    #[Test]
    public function it_creates_a_user_successfully(): void
    {
        $dto = new CreateUserDTO(
            name: 'John Doe',
            email: 'john@example.com',
            password: 'password123'
        );

        $createdUser = new User(
            id: 1,
            name: 'John Doe',
            email: 'john@example.com',
            password: Hash::make('password123'),
            createdAt: new \DateTime()
        );

        $this->repository
            ->shouldReceive('create')
            ->once()
            ->with(Mockery::on(function ($user) {
                return $user instanceof User &&
                       $user->getName() === 'John Doe' &&
                       $user->getEmail() === 'john@example.com' &&
                       $user->getId() === null;
            }))
            ->andReturn($createdUser);

        $result = $this->useCase->execute($dto);

        $this->assertEquals(1, $result->id);
        $this->assertEquals('John Doe', $result->name);
        $this->assertEquals('john@example.com', $result->email);
    }

    #[Test]
    public function it_hashes_password_before_creating_user(): void
    {
        $plainPassword = 'plainpassword123';
        $dto = new CreateUserDTO(
            name: 'Test User',
            email: 'test@example.com',
            password: $plainPassword
        );

        $this->repository
            ->shouldReceive('create')
            ->once()
            ->with(Mockery::on(function ($user) use ($plainPassword) {
                return $user instanceof User &&
                       $user->getPassword() !== $plainPassword &&
                       Hash::check($plainPassword, $user->getPassword());
            }))
            ->andReturn(new User(
                id: 1,
                name: 'Test User',
                email: 'test@example.com',
                password: Hash::make($plainPassword),
                createdAt: new \DateTime()
            ));

        $result = $this->useCase->execute($dto);

        $this->assertNotNull($result);
    }

    #[Test]
    public function it_returns_user_dto_after_creation(): void
    {
        $dto = new CreateUserDTO(
            name: 'Jane Smith',
            email: 'jane@example.com',
            password: 'password123'
        );

        $createdAt = new \DateTime('2024-01-01 10:00:00');
        $createdUser = new User(
            id: 5,
            name: 'Jane Smith',
            email: 'jane@example.com',
            password: Hash::make('password123'),
            createdAt: $createdAt
        );

        $this->repository
            ->shouldReceive('create')
            ->once()
            ->andReturn($createdUser);

        $result = $this->useCase->execute($dto);

        $this->assertEquals(5, $result->id);
        $this->assertEquals('Jane Smith', $result->name);
        $this->assertEquals('jane@example.com', $result->email);
        $this->assertEquals('2024-01-01 10:00:00', $result->createdAt);
    }

    #[Test]
    public function it_can_create_dto_from_array(): void
    {
        $data = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
        ];

        $dto = CreateUserDTO::fromArray($data);

        $this->assertInstanceOf(CreateUserDTO::class, $dto);
        $this->assertEquals('Test User', $dto->name);
        $this->assertEquals('test@example.com', $dto->email);
        $this->assertEquals('password123', $dto->password);
    }
}