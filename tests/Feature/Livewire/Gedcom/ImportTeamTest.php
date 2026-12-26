<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('failed imports show only a translated error and keep diagnostics out of Livewire state', function (string $extension, string $mime, string $content): void {
    Livewire::actingAs(User::factory()->withPersonalTeam()->create());

    $file = UploadedFile::fake()->createWithContent('tree.' . $extension, $content)->mimeType($mime);

    $component = Livewire::test('gedcom::importteam')
        ->set('name', 'Family')
        ->set('file', $file)
        ->call('importteam')
        ->assertHasNoErrors()
        ->assertDispatched('ts-ui:toast', description: __('gedcom.import_failed'));

    expect($component->instance())->not->toHaveProperty('result');
})->with([
    'GEDCOM rejected by content checks' => ['ged', 'text/gedcom', str_repeat('a', 10001)],
    'invalid archive'                   => ['zip', 'application/zip', 'invalid archive'],
]);
