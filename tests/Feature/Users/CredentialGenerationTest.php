<?php

declare(strict_types=1);

use App\Domain\Users\Actions\GeneratePasswordAction;
use App\Domain\Users\Actions\GenerateUsernameAction;
use App\Domain\Users\Models\User;

it('builds a username from the name', function (string $name, string $expected) {
    expect(app(GenerateUsernameAction::class)->execute($name))->toBe($expected);
})->with([
    ['Budi Santoso', 'budi.santoso'],
    ['  Ir. Hj. Siti   Aminah, S.T. ', 'ir.hj.siti.aminah.s.t'],
    ['Ahmad Muhammad Abdurrahman Wijayakusuma', 'ahmad.muhammad.abdurrahman'],
    ['!!!', 'user'],
]);

it('appends a number when the username is taken', function () {
    User::factory()->create(['username' => 'budi.santoso']);
    User::factory()->create(['username' => 'budi.santoso2']);

    expect(app(GenerateUsernameAction::class)->execute('Budi Santoso'))->toBe('budi.santoso3');
});

it('generates strong random passwords', function () {
    $action = new GeneratePasswordAction();
    $passwords = collect(range(1, 20))->map(fn () => $action->execute());

    expect($passwords->unique())->toHaveCount(20);

    $passwords->each(function (string $password): void {
        expect(strlen($password))->toBe(GeneratePasswordAction::LENGTH)
            ->and($password)->toMatch('/[A-Z]/')
            ->and($password)->toMatch('/[a-z]/')
            ->and($password)->toMatch('/\d/')
            ->and($password)->toMatch('/[^A-Za-z\d]/');
    });
});
