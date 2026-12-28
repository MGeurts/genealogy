<?php

declare(strict_types=1);

use App\Models\Couple;
use App\Models\Person;
use App\Models\Team;
use Livewire\Livewire;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

test('partner edits reject unavailable people without changing either partner', function (bool $reverse, string $reason): void {
    $editor = test()->memberWithRole('editor');
    test()->actingAs($editor);

    $team        = ['team_id' => $editor->current_team_id];
    $first       = Person::factory()->create($team);
    $second      = Person::factory()->create($team);
    $candidateId = match ($reason) {
        'deleted' => Person::factory()->create($team + ['deleted_at' => now()])->id,
        'foreign' => Person::factory()->create(['team_id' => Team::factory()->create()->id])->id,
        'missing' => 0,
    };
    $partners = ['person1_id' => $first->id, 'person2_id' => $second->id];
    $couple   = Couple::factory()->create($team + $partners + ['date_start' => '2005-01-01', 'date_end' => '2015-01-01']);

    Livewire::test('people::edit.partner', ['person' => $reverse ? $second : $first, 'couple' => $couple])
        ->set('partner_id', $candidateId)
        ->call('savePartner')
        ->assertHasErrors(['partner_id' => 'exists'])
        ->assertNotDispatched('couple_updated');

    test()->assertDatabaseHas('couples', ['id' => $couple->id] + $partners);
})->with([false, true])->with(['foreign', 'deleted', 'missing']);

test('the couples tab hides existing links outside the team in either position', function (): void {
    $editor = test()->memberWithRole('editor');
    test()->actingAs($editor);

    $team    = ['team_id' => $editor->current_team_id];
    $first   = Person::factory()->create($team + ['firstname' => 'LocalPartner']);
    $second  = Person::factory()->create($team);
    $foreign = Person::factory()->create(['team_id' => Team::factory()->create()->id, 'firstname' => 'ForeignPartner']);

    foreach ([[$first, $second], [$first, $foreign], [$foreign, $second]] as [$left, $right]) {
        Couple::factory()->create($team + ['person1_id' => $left->id, 'person2_id' => $right->id]);
    }

    Livewire::test('livewire::team')
        ->set('activeTab', 'couples')
        ->assertSee('LocalPartner')
        ->assertDontSee('ForeignPartner');
});

test('an editor cannot link a father, mother, or partner from another team', function (): void {
    $editor = $this->memberWithRole('editor');
    $this->actingAs($editor);

    $person      = Person::factory()->create(['sex' => 'f', 'team_id' => $editor->current_team_id]);
    $foreignTeam = Team::factory()->create();
    $father      = Person::factory()->create(['sex' => 'm', 'team_id' => $foreignTeam->id]);
    $mother      = Person::factory()->create(['sex' => 'f', 'team_id' => $foreignTeam->id]);
    $partner     = Person::factory()->create(['team_id' => $foreignTeam->id]);

    Livewire::test('people::add.father', ['person' => $person])
        ->set('form.person_id', $father->id)
        ->call('saveFather')
        ->assertStatus(404);

    Livewire::test('people::add.mother', ['person' => $person])
        ->set('form.person_id', $mother->id)
        ->call('saveMother')
        ->assertStatus(404);

    Livewire::test('people::add.partner', ['person' => $person])
        ->set('form.person_id', $partner->id)
        ->call('savePartner')
        ->assertStatus(404);

    expect($person->fresh()->father_id)->toBeNull()
        ->and($person->fresh()->mother_id)->toBeNull();
});

test('an editor cannot assign parents from another team through the family editor', function (): void {
    $editor = $this->memberWithRole('editor');
    $this->actingAs($editor);

    $person      = Person::factory()->create(['team_id' => $editor->current_team_id]);
    $foreignTeam = Team::factory()->create();
    $father      = Person::factory()->create(['sex' => 'm', 'team_id' => $foreignTeam->id]);
    $parentOne   = Person::factory()->create(['team_id' => $foreignTeam->id]);
    $parentTwo   = Person::factory()->create(['team_id' => $foreignTeam->id]);
    $parents     = Couple::query()->create([
        'person1_id' => $parentOne->id,
        'person2_id' => $parentTwo->id,
        'team_id'    => $foreignTeam->id,
        'is_married' => false,
        'has_ended'  => false,
    ]);

    Livewire::test('people::edit.family', ['person' => $person])
        ->set('father_id', $father->id)
        ->call('saveFamily')
        ->assertStatus(404);

    Livewire::test('people::edit.family', ['person' => $person])
        ->set('parents_id', $parents->id)
        ->call('saveFamily')
        ->assertStatus(404);

    expect($person->fresh()->father_id)->toBeNull()
        ->and($person->fresh()->parents_id)->toBeNull();
});
