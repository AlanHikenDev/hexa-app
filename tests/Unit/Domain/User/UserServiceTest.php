<?php
namespace Tests\Unit\Domain\User;

use App\Domain\User\Exceptions\UserNotFoundException;
use App\Domain\User\Models\User;
use App\Domain\User\Repositories\UserRepositoryInterface;
use App\Domain\User\Services\UserService;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Mockery;
use Mockery\MockInterface;

class UserServiceTest extends TestCase
{
    /** @var UserRepositoryInterface&MockInterface */
    private $repository;
    // private UserRepositoryInterface $repository;
    private UserService $service;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->repository = Mockery::mock(UserRepositoryInterface::class);
        $this->service = new UserService($this->repository);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    #[Test]
    public function it_returns_true_when_email_exists()
    {
        $email = 'existing@example.com';
        $user = new User(1, 'Test User', $email, 'hashed_password');
        
        $this->repository
            ->shouldReceive('findByEmail')
            ->once()
            ->with($email)
            ->andReturn($user);

        $result = $this->service->emailExists($email);

        $this->assertTrue($result);
    }

    #[Test]
    public function it_returns_false_when_email_does_not_exist()
    {
        $email = 'nonexistent@example.com';
        
        $this->repository
            ->shouldReceive('findByEmail')
            ->once()
            ->with($email)
            ->andReturn(null);

        $result = $this->service->emailExists($email);

        $this->assertFalse($result);
    }

    #[Test]
    public function it_can_check_if_user_can_be_deleted()
    {
        $userId = 1;
        $user = new User($userId, 'Test User', 'test@example.com', 'hashed_password');
        
        $this->repository
            ->shouldReceive('findById')
            ->once()
            ->with($userId)
            ->andReturn($user);

        $result = $this->service->canBeDeleted($userId);

        $this->assertTrue($result);
    }

    #[Test]
    public function it_throws_exception_when_checking_deletion_for_non_existent_user()
    {
        $userId = 999;
        
        $this->repository
            ->shouldReceive('findById')
            ->once()
            ->with($userId)
            ->andReturn(null);

        $this->expectException(UserNotFoundException::class);
        $this->expectExceptionMessage('User with ID 999 not found');

        $this->service->canBeDeleted($userId);
    }

    #[Test]
    public function it_calculates_user_statistics_correctly()
    {
        $userId = 1;
        $createdAt = new \DateTime('-45 days');
        $user = new User($userId, 'Test User', 'test@example.com', 'hashed_password', $createdAt);
        
        $this->repository
            ->shouldReceive('findById')
            ->once()
            ->with($userId)
            ->andReturn($user);

        $statistics = $this->service->getUserStatistics($userId);

        $this->assertIsArray($statistics);
        $this->assertArrayHasKey('account_age_days', $statistics);
        $this->assertArrayHasKey('is_new_user', $statistics);
        $this->assertArrayHasKey('email_domain', $statistics);
        $this->assertEquals(45, $statistics['account_age_days']);
        $this->assertFalse($statistics['is_new_user']);
        $this->assertEquals('example.com', $statistics['email_domain']);
    }

    #[Test]
    public function it_identifies_new_users_correctly()
    {
        $userId = 1;
        $createdAt = new \DateTime('-15 days');
        $user = new User($userId, 'New User', 'new@example.com', 'hashed_password', $createdAt);
        
        $this->repository
            ->shouldReceive('findById')
            ->once()
            ->with($userId)
            ->andReturn($user);

        $statistics = $this->service->getUserStatistics($userId);

        $this->assertTrue($statistics['is_new_user']);
    }

    #[Test]
    public function it_validates_email_uniqueness_for_updates()
    {
        $currentUser = new User(1, 'User 1', 'user1@example.com', 'hashed_password');
        $existingUser = new User(2, 'User 2', 'user2@example.com', 'hashed_password');
        
        $this->repository
            ->shouldReceive('findByEmail')
            ->once()
            ->with('user2@example.com')
            ->andReturn($existingUser);

        $errors = $this->service->validateUpdate($currentUser, [
            'email' => 'user2@example.com'
        ]);

        $this->assertCount(1, $errors);
        $this->assertContains('Email already in use by another user', $errors);
    }

    #[Test]
    public function it_allows_user_to_keep_same_email()
    {
        $currentUser = new User(1, 'User 1', 'user1@example.com', 'hashed_password');
        
        $this->repository
            ->shouldReceive('findByEmail')
            ->once()
            ->with('user1@example.com')
            ->andReturn($currentUser);

        $errors = $this->service->validateUpdate($currentUser, [
            'email' => 'user1@example.com',
            'name' => 'Updated Name'
        ]);

        $this->assertEmpty($errors);
    }

    #[Test]
    public function it_validates_name_length()
    {
        $user = new User(1, 'User', 'user@example.com', 'hashed_password');

        $errors = $this->service->validateUpdate($user, [
            'name' => 'AB'
        ]);

        $this->assertCount(1, $errors);
        $this->assertContains('Name must be at least 3 characters', $errors);
    }

    #[Test]
    public function it_determines_if_users_are_similar()
    {
        $user1 = new User(1, 'John Doe', 'john@example.com', 'hashed_password');
        $user2 = new User(2, 'John Doe', 'jane@example.com', 'hashed_password');

        $result = $this->service->areSimilar($user1, $user2);

        $this->assertTrue($result);
    }

    #[Test]
    public function it_determines_users_are_not_similar()
    {
        $user1 = new User(1, 'John Doe', 'john@example.com', 'hashed_password');
        $user2 = new User(2, 'Jane Smith', 'jane@different.com', 'hashed_password');

        $result = $this->service->areSimilar($user1, $user2);

        $this->assertFalse($result);
    }

    #[Test]
    public function it_generates_username_from_name_and_email()
    {
        $username = $this->service->generateUsername('John Doe', 'john@example.com');

        $this->assertEquals('johndoe_examp', $username);
    }

    #[Test]
    public function it_truncates_long_names_in_username_generation()
    {
        $username = $this->service->generateUsername(
            'Very Long Name That Exceeds Limit', 
            'email@domain.com'
        );

        $this->assertLessThanOrEqual(16, strlen($username));
        $this->assertStringStartsWith('verylongna', $username);
        $this->assertStringEndsWith('domai', $username);
    }
}