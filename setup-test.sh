#!/bin/bash

echo "🔍 Verificando archivos de test..."
echo ""

# Colores
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m'

# Buscar archivos con @test deprecado
echo -e "${YELLOW}Buscando doc-comments deprecados...${NC}"
deprecated_files=$(grep -r "\/\*\* @test \*\/" tests/ 2>/dev/null | wc -l)

if [ $deprecated_files -gt 0 ]; then
    echo -e "${RED}⚠ Encontrados $deprecated_files archivos con @test deprecado:${NC}"
    grep -r "/** @test */" tests/ 2>/dev/null | cut -d: -f1 | sort | uniq
    echo ""
    echo "Para corregir manualmente, reemplaza:"
    echo "  /** @test */"
    echo "  public function test_name()"
    echo ""
    echo "Por:"
    echo "  #[Test]"
    echo "  public function test_name()"
    echo ""
else
    echo -e "${GREEN}✓ No se encontraron doc-comments deprecados${NC}"
fi
echo ""

# Verificar imports de Test attribute
echo -e "${YELLOW}Verificando imports de PHPUnit...${NC}"
files_without_import=$(find tests -name "*Test.php" -exec grep -L "use PHPUnit\\\\Framework\\\\Attributes\\\\Test;" {} \; 2>/dev/null)

if [ ! -z "$files_without_import" ]; then
    echo -e "${YELLOW}⚠ Archivos sin import de Test attribute:${NC}"
    echo "$files_without_import"
    echo ""
    echo "Agrega al inicio del archivo:"
    echo "  use PHPUnit\Framework\Attributes\Test;"
    echo ""
else
    echo -e "${GREEN}✓ Todos los archivos tienen el import correcto${NC}"
fi
echo ""

# Verificar estructura de carpetas del factory
echo -e "${YELLOW}Verificando factory...${NC}"
factory_path="database/factories/Infrastructure/Persistence/Eloquent/Models/EloquentUserFactory.php"
if [ -f "$factory_path" ]; then
    echo -e "${GREEN}✓ Factory encontrado en la ruta correcta${NC}"
else
    echo -e "${RED}✗ Factory no encontrado en: $factory_path${NC}"
    echo "Buscar factory en otras ubicaciones:"
    find database/factories -name "EloquentUserFactory.php" 2>/dev/null
fi
echo ""

# Verificar .env.testing
echo -e "${YELLOW}Verificando .env.testing...${NC}"
if [ -f ".env.testing" ]; then
    if grep -q "DB_CONNECTION=sqlite" .env.testing && grep -q "DB_DATABASE=:memory:" .env.testing; then
        echo -e "${GREEN}✓ .env.testing configurado correctamente${NC}"
    else
        echo -e "${YELLOW}⚠ .env.testing existe pero puede necesitar ajustes${NC}"
    fi
else
    echo -e "${RED}✗ .env.testing no encontrado${NC}"
fi
echo ""

# Limpiar cache
echo -e "${YELLOW}Limpiando cache...${NC}"
php artisan optimize:clear > /dev/null 2>&1
echo -e "${GREEN}✓ Cache limpiado${NC}"
echo ""

# Ejecutar tests
echo -e "${GREEN}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
echo -e "${GREEN}Ejecutando tests...${NC}"
echo -e "${GREEN}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
echo ""

php artisan test --stop-on-failure

exit_code=$?

echo ""
if [ $exit_code -eq 0 ]; then
    echo -e "${GREEN}✅ ¡Todos los tests pasaron exitosamente!${NC}"
else
    echo -e "${RED}❌ Algunos tests fallaron${NC}"
    echo ""
    echo "Comandos útiles para debug:"
    echo "  php artisan test --filter=nombre_del_test"
    echo "  php artisan test tests/Feature/User/UserApiTest.php"
    echo "  php artisan test --stop-on-failure"
fi

echo ""