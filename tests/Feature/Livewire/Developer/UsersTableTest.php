<?php

declare(strict_types=1);

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('the developer users table displays team names as plain text', function (): void {
    $developer = User::factory()->withPersonalTeam()->create(['is_developer' => true]);
    $team      = Team::factory()->create([
        'user_id'       => $developer->id,
        'personal_team' => false,
        'name'          => '<strong>Family</strong>',
    ]);

    Livewire::actingAs($developer)->test('developer::users')
        ->assertSee($team->name)
        ->assertDontSeeHtml($team->name);
});
