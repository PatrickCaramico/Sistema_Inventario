<?php

declare(strict_types=1);

// Regras de validacao, sem banco nem servidor.

require dirname(__DIR__) . '/includes/validation.php';

$failures = 0;
function check(string $name, bool $ok): void
{
    global $failures;
    echo($ok ? 'ok    ' : 'FALHOU'), ' ', $name, PHP_EOL;
    $failures += $ok ? 0 : 1;
}

function rejects(callable $run): bool
{
    try {
        $run();
    } catch (UserError) {
        return true;
    }

    return false;
}

$product = ['name' => ' Mouse ', 'category' => 'Mouses', 'price' => '129,90', 'quantity' => '12'];
check('produto valido e normalizado', validateProduct($product) === ['name' => 'Mouse', 'category' => 'Mouses', 'price' => '129.90', 'quantity' => 12]);

$invalid = [
    'nome vazio' => ['name' => '   '],
    'nome longo' => ['name' => str_repeat('a', 191)],
    'nome em lista' => ['name' => ['x']],
    'nome com UTF-8 invalido' => ['name' => "\xC3\x28"],
    'categoria fora da lista' => ['category' => 'Qualquer'],
    'preco negativo' => ['price' => '-1'],
    'preco vazio' => ['price' => ''],
    'preco em texto' => ['price' => 'abc'],
    'preco com tres casas' => ['price' => '1.999'],
    'preco acima do limite' => ['price' => '100000000'],
    'preco em notacao cientifica' => ['price' => '1e5'],
    'quantidade negativa' => ['quantity' => '-1'],
    'quantidade decimal' => ['quantity' => '1.5'],
    'quantidade acima do limite' => ['quantity' => '1000001'],
];
foreach ($invalid as $name => $change) {
    check('recusa ' . $name, rejects(static fn () => validateProduct($change + $product)));
}
check('nome com 190 letras acentuadas passa', validateProduct(['name' => str_repeat('é', 190)] + $product)['name'] !== '');
check('categoria antiga do proprio produto passa', validateProduct(['category' => 'Antiga'] + $product, 'Antiga')['category'] === 'Antiga');
check('outra categoria fora da lista nao passa', rejects(static fn () => validateProduct(['category' => 'Outra'] + $product, 'Antiga')));

$user = ['user_name' => 'Ana', 'user_email' => 'ana@example.test', 'user_role' => 'funcionario', 'user_password' => 'doze-letras!'];
check('usuario valido passa', validateUser($user, true)['role'] === 'funcionario');
check('recusa senha com 11 caracteres', rejects(static fn () => validateUser(['user_password' => 'onze-letras'] + $user, true)));
check('recusa senha com mais de 72 bytes', rejects(static fn () => validateUser(['user_password' => str_repeat('é', 40)] + $user, true)));
check('recusa senha vazia no cadastro', rejects(static fn () => validateUser(['user_password' => ''] + $user, true)));
check('senha vazia na edicao mantem a atual', validateUser(['user_password' => ''] + $user, false)['password'] === '');
check('recusa e-mail invalido', rejects(static fn () => validateUser(['user_email' => 'ana'] + $user, true)));
check('recusa perfil desconhecido', rejects(static fn () => validateUser(['user_role' => 'root'] + $user, true)));

check('curingas do LIKE viram texto', escapeLike('50%_a\\b') === '50\\%\\_a\\\\b');
check('ID invalido vira 0', inputId(['id' => '3x'], 'id') === 0 && inputId(['id' => '-3'], 'id') === 0 && inputId(['id' => '3'], 'id') === 3);

echo $failures === 0 ? "\nTudo certo.\n" : "\n$failures falha(s).\n";
exit($failures === 0 ? 0 : 1);
