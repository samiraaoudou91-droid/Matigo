<?php

declare(strict_types=1);

require dirname(__DIR__).'/app/Modules/Inventory/Domain/ValueObjects/DecimalAmount.php';

use App\Modules\Inventory\Domain\ValueObjects\DecimalAmount;

$assertSame = static function (string $expected, string $actual, string $label): void {
    if ($expected !== $actual) {
        throw new RuntimeException($label.' : attendu '.$expected.', reçu '.$actual);
    }
    echo "[OK] {$label}\n";
};

$assertSame('0.30', DecimalAmount::fromInput('0.10')->plus(DecimalAmount::fromInput('0.20'))->toDatabase(), 'Addition décimale exacte');
$assertSame('9.65', DecimalAmount::fromInput('10')->minus(DecimalAmount::fromInput('0.35'))->toDatabase(), 'Soustraction décimale exacte');
$assertSame('-1.25', DecimalAmount::fromDatabase('-1.25')->toDatabase(), 'Agrégat signé PostgreSQL');
$assertSame('9999999999999.99', DecimalAmount::fromInput('9999999999999.99')->toDatabase(), 'Limite DECIMAL(15,2)');

foreach (['1.234', '-1', '1,25', '10000000000000.00'] as $invalid) {
    try {
        DecimalAmount::fromInput($invalid);
        throw new RuntimeException('Une valeur invalide a été acceptée : '.$invalid);
    } catch (\InvalidArgumentException) {
        echo "[OK] Valeur refusée : {$invalid}\n";
    }
}

try {
    DecimalAmount::fromInput('9999999999999.99')->plus(DecimalAmount::fromInput('0.01'));
    throw new RuntimeException('Le dépassement DECIMAL(15,2) a été accepté.');
} catch (\InvalidArgumentException) {
    echo "[OK] Dépassement de précision refusé\n";
}

echo "Vérification DecimalAmount réussie.\n";
