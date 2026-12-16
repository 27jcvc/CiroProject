<?php
/** Pruebas sin base de datos. Los casos inválidos deben fallar antes de consultar cuentas. */
if (PHP_SAPI !== 'cli') exit;

use App\Services\AccountRules;
use App\Services\Jewel;

require_once __DIR__ . '/../app/Helpers/FunctionsHelper.php';
require_once __DIR__ . '/../app/Helpers/Format.php';
require_once __DIR__ . '/../app/Services/Jewel.php';
require_once __DIR__ . '/../app/Services/AccountRules.php';
require_once __DIR__ . '/../model/ApiArticleModel.php';

// Las claves describen el caso comprobado para poder identificar la regla que falla sin deducirla
// por su posición.
$checks = [
    'título del catálogo en catalán' => \App\Helpers\Format::catalogText('Collar Perlas Aurora') === 'Collaret de perles Aurora',
    'texto personalizado intacto' => \App\Helpers\Format::catalogText('Joia personalitzada') === 'Joia personalitzada',
    'orden permitido' => articleOrdering('preu', 'asc') === ['preu', 'ASC'],
    'orden por defecto' => articleOrdering('otro', 'otro') === ['id', 'DESC'],
    'sin búsqueda' => apiArticleSearch('') === ['', []],
    'marcadores independientes' => apiArticleSearch('or')[1] === [':search_title' => '%or%', ':search_body' => '%or%'],
    'categoría del panel' => App\Helpers\Format::adminProduct(['titol' => 'Anillo'])[7] === 'Anells',
    'escape del panel' => App\Helpers\Format::adminProduct(['titol' => '<a>'])[1] === '&lt;a&gt;',
    'panel vacío' => pageCount(0, 6) === 1,
    'API vacía' => pageCount(0, 6, 0) === 0,
    'página parcial' => pageCount(7, 6) === 2,
    'página completa' => pageCount(6, 6) === 1,
    'formato de precio' => App\Helpers\Format::price(1200.5) === '1.200,50 €',
    'caché' => assetVersion('js/shop.js') === filemtime(__DIR__ . '/../public/js/shop.js'),
    'categoría antigua' => Jewel::category(['titol' => 'Anell']) === 'Anells',
    'prioridad explícita' => Jewel::category(['titol' => 'Anell', 'categoria' => 'altres']) === 'Joies',
    'orden de fotos' => Jewel::gallery(['imatge' => 'a', 'galeria' => '["b"]']) === ['a', 'b'],
    'sin fotos' => Jewel::gallery(['imatge' => '', 'galeria' => '']) === [],
    'alta débil' => count(AccountRules::registration('Ana', 'ana@example.com', 'abcdefgh', 'abcdefgh')) === 2,
    'perfil inválido' => count(AccountRules::profile(['nom' => '', 'email' => 'x', 'telefon' => '1'], 7)) === 3,
];
$input = ['titol' => ' A ', 'cos' => ' B ', 'categoria' => 'anells', 'diametres' => ['15','99'], 'stock' => '3', 'preu' => '22.5'];
[$item, $errors] = Jewel::edit($input, [], 0, ['anells' => 'Anells'], ['15']);
$checks['alta válida'] = !$errors && $item['diametres'] === '15' && $item['stock'] === 3 && $item['titol'] === 'A';
$input['stock'] = '-1';
$input['preu'] = 'x';
[, $errors] = Jewel::edit($input, [], 0, ['anells' => 'Anells'], ['15']);
$checks['precio y stock inválidos'] = count($errors) === 2;
foreach ($checks as $case => $passed) {
    if (!$passed) throw new RuntimeException($case);
}
echo count($checks), " reglas verificadas", PHP_EOL;

