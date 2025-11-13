<?php

namespace App\Interfaces\Http\Controllers\Api;

use App\Application\User\DTOs\CreateUserDTO;
use App\Application\User\UseCases\CreateUserUseCase;
use App\Application\User\UseCases\GetUserUseCase;
use App\Domain\User\Exceptions\UserNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
    public function __construct(
        private CreateUserUseCase $createUserUseCase,
        private GetUserUseCase $getUserUseCase
    ) {}

    public function index(): JsonResponse
    {
        $users = $this->getUserUseCase->getAll();

        return response()->json([
            'success' => true,
            'data' => $users,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $dto = CreateUserDTO::fromArray($validator->validated());
        $user = $this->createUserUseCase->execute($dto);

        return response()->json([
            'success' => true,
            'message' => 'User created successfully',
            'data' => $user->toArray(),
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        try {
            $user = $this->getUserUseCase->execute($id);

            return response()->json([
                'success' => true,
                'data' => $user->toArray(),
            ]);
        } catch (UserNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        }
    }
}