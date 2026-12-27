<?php

declare(strict_types=1);

const PRODUCT_CATEGORIES = ['Mouses', 'Teclados', 'Monitores', 'Notebooks', 'Cabos', 'Acessorios'];
const USER_ROLES = ['admin', 'funcionario'];
const MAX_QUANTITY = 1000000;
const MIN_PASSWORD_LENGTH = 12;
// O bcrypt ignora o que passa de 72 bytes.
const MAX_PASSWORD_BYTES = 72;

/** Erro que pode ser mostrado ao usuario. */
final class UserError extends RuntimeException
{
}

/** Texto de um campo, sem espacos nas pontas. Listas (campo[]=x) contam como vazio. */
function inputText(array $source, string $key, string $default = ''): string
{
    $value = $source[$key] ?? $default;

    return is_string($value) ? trim($value) : $default;
}

/** ID inteiro positivo ou 0. */
function inputId(array $source, string $key): int
{
    return (int) filter_var($source[$key] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647, 'default' => 0]]);
}

/** Quantidade de caracteres, ou null se o texto nao for UTF-8 valido. */
function textLength(string $value): ?int
{
    $length = preg_match_all('/./su', $value);

    return $length === false ? null : $length;
}

function requireText(string $value, string $label, int $max): string
{
    $length = textLength($value);

    if ($length === null) {
        throw new UserError($label . ' tem caracteres invalidos.');
    }
    if ($length === 0) {
        throw new UserError($label . ' e obrigatorio.');
    }
    if ($length > $max) {
        throw new UserError($label . ' deve ter no maximo ' . $max . ' caracteres.');
    }

    return $value;
}

function requirePassword(string $password): string
{
    if ((textLength($password) ?? 0) < MIN_PASSWORD_LENGTH) {
        throw new UserError('A senha deve ter pelo menos ' . MIN_PASSWORD_LENGTH . ' caracteres.');
    }
    if (strlen($password) > MAX_PASSWORD_BYTES || str_contains($password, "\0")) {
        throw new UserError('A senha deve ter no maximo ' . MAX_PASSWORD_BYTES . ' caracteres, e menos se usar acentos.');
    }

    return $password;
}

/**
 * @param string|null $currentCategory categoria atual do produto: continua aceita mesmo fora da lista
 * @return array{name:string, category:string, price:string, quantity:int}
 */
function validateProduct(array $input, ?string $currentCategory = null): array
{
    $name = requireText(inputText($input, 'name'), 'O nome', 190);
    $category = inputText($input, 'category');
    $price = str_replace(',', '.', inputText($input, 'price'));
    $quantity = inputText($input, 'quantity');

    if (!in_array($category, PRODUCT_CATEGORIES, true) && ($currentCategory === null || $category !== $currentCategory)) {
        throw new UserError('Escolha uma categoria da lista.');
    }
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $price)) {
        throw new UserError('O preco deve ficar entre 0 e 99999999,99, com ate duas casas decimais.');
    }
    if (!preg_match('/^\d{1,7}$/D', $quantity) || (int) $quantity > MAX_QUANTITY) {
        throw new UserError('A quantidade deve ser um numero inteiro entre 0 e ' . MAX_QUANTITY . '.');
    }

    return ['name' => $name, 'category' => $category, 'price' => $price, 'quantity' => (int) $quantity];
}

/** @return array{name:string, email:string, role:string, password:string} senha vazia = manter a atual */
function validateUser(array $input, bool $passwordRequired): array
{
    $name = requireText(inputText($input, 'user_name'), 'O nome', 120);
    $email = requireText(inputText($input, 'user_email'), 'O e-mail', 190);
    $role = inputText($input, 'user_role');
    // Sem trim: espacos fazem parte da senha.
    $password = is_string($input['user_password'] ?? null) ? $input['user_password'] : '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new UserError('Informe um e-mail valido.');
    }
    if (!in_array($role, USER_ROLES, true)) {
        throw new UserError('Perfil de acesso invalido.');
    }
    if ($passwordRequired || $password !== '') {
        requirePassword($password);
    }

    return ['name' => $name, 'email' => $email, 'role' => $role, 'password' => $password];
}

/** Faz %, _ e \ valerem como texto comum dentro de um LIKE. */
function escapeLike(string $value): string
{
    return addcslashes($value, '%_\\');
}
