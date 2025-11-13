<?php
namespace Tests\Feature\User;

use App\Infrastructure\Persistence\Eloquent\Models\EloquentUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Configuración inicial si es necesaria
    }

    #[Test]
    public function it_can_create_a_user()
    {
        // Arrange
        $userData = [
            'name' => 'Juan Pérez',
            'email' => 'juan@example.com',
            'password' => 'password123',
        ];

        // Act
        $response = $this->postJson('/api/v1/users', $userData);

        // Assert
        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'User created successfully',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'name',
                    'email',
                    'created_at',
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'name' => 'Juan Pérez',
            'email' => 'juan@example.com',
        ]);
    }

    #[Test]
    public function it_validates_required_fields_when_creating_user()
    {
        // Act
        $response = $this->postJson('/api/v1/users', []);

        // Assert
        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ])
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    #[Test]
    public function it_validates_email_format()
    {
        // Arrange
        $userData = [
            'name' => 'Juan Pérez',
            'email' => 'invalid-email',
            'password' => 'password123',
        ];

        // Act
        $response = $this->postJson('/api/v1/users', $userData);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    #[Test]
    public function it_validates_unique_email()
    {
        // Arrange
        EloquentUser::factory()->create([
            'email' => 'existing@example.com',
        ]);

        $userData = [
            'name' => 'Nuevo Usuario',
            'email' => 'existing@example.com',
            'password' => 'password123',
        ];

        // Act
        $response = $this->postJson('/api/v1/users', $userData);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    #[Test]
    public function it_validates_minimum_password_length()
    {
        // Arrange
        $userData = [
            'name' => 'Juan Pérez',
            'email' => 'juan@example.com',
            'password' => '123',
        ];

        // Act
        $response = $this->postJson('/api/v1/users', $userData);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    #[Test]
    public function it_can_get_all_users()
    {
        // Arrange
        EloquentUser::factory()->count(3)->create();

        // Act
        $response = $this->getJson('/api/v1/users');

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'email',
                        'created_at',
                    ],
                ],
            ]);
    }

    #[Test]
    public function it_returns_empty_array_when_no_users_exist()
    {
        // Act
        $response = $this->getJson('/api/v1/users');

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [],
            ]);
    }

    #[Test]
    public function it_can_get_a_specific_user()
    {
        // Arrange
        $user = EloquentUser::factory()->create([
            'name' => 'María García',
            'email' => 'maria@example.com',
        ]);

        // Act
        $response = $this->getJson("/api/v1/users/{$user->id}");

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $user->id,
                    'name' => 'María García',
                    'email' => 'maria@example.com',
                ],
            ]);
    }

    #[Test]
    public function it_returns_404_when_user_not_found()
    {
        // Act
        $response = $this->getJson('/api/v1/users/999');

        // Assert
        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'User with ID 999 not found',
            ]);
    }

    #[Test]
    public function it_hashes_password_when_creating_user()
    {
        // Arrange
        $userData = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'plainpassword',
        ];

        // Act
        $this->postJson('/api/v1/users', $userData);

        // Assert
        $user = EloquentUser::where('email', 'test@example.com')->first();
        $this->assertNotNull($user);
        $this->assertNotEquals('plainpassword', $user->password);
        $this->assertTrue(Hash::check('plainpassword', $user->password));
    }
}