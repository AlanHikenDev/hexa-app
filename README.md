<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

## hexagonal infrastructure - Laravel Example 

```
app/
├── Domain/                          # Capa de Dominio (núcleo)
│   └── User/
│       ├── Models/
│       │   └── User.php            # Entidad de dominio
│       ├── Repositories/
│       │   └── UserRepositoryInterface.php  # Puerto
│       ├── Services/
│       │   └── UserService.php     # Lógica de negocio
│       └── Exceptions/
│           └── UserNotFoundException.php
│
├── Application/                     # Capa de Aplicación
│   └── User/
│       ├── UseCases/
│       │   ├── CreateUserUseCase.php
│       │   └── GetUserUseCase.php
│       └── DTOs/
│           ├── CreateUserDTO.php
│           └── UserDTO.php
│
├── Infrastructure/                  # Capa de Infraestructura (adaptadores)
│   └── Persistence/
│       └── Eloquent/
│           ├── Models/
│           │   └── EloquentUser.php    # Modelo Eloquent
│           └── Repositories/
│               └── EloquentUserRepository.php  # Implementación
│
└── Interfaces/                      # Capa de Interfaces (entrada)
    └── Http/
        └── Controllers/
            └── Api/
                └── UserController.php
```

## Flujo de Datos
```
Request → Controller → UseCase → Repository (Interface) 
                                      ↓
                         Repository (Implementation) → Database
                                      ↓
                         Domain Model ← Database
                                      ↓
                         DTO ← Domain Model
                                      ↓
Response ← Controller ← DTO
```