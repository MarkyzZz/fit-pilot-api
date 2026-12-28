<?php

namespace Feature;

use App\Models\User;
use Database\Seeders\MuscleGroupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MuscleGroupTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guest_cannot_list_muscle_groups(): void
    {
        $this->getJson(route('muscle-groups.index'))->assertUnauthorized();
    }

    #[Test]
    public function it_returns_the_muscle_group_structure(): void
    {
        $this->seed(MuscleGroupSeeder::class);

        $this->actingAs(User::factory()->create())
            ->getJson(route('muscle-groups.index'))
            ->assertOk()
            ->assertJsonStructure(['data' => ['*' => ['id', 'slug', 'name', 'bodySide']]]);
    }

    #[Test]
    public function it_lists_all_muscle_groups(): void
    {
        $this->seed(MuscleGroupSeeder::class);

        $this->actingAs(User::factory()->create())
            ->getJson(route('muscle-groups.index'))
            ->assertOk()
            ->assertJsonCount(11, 'data')
            ->assertJsonFragment(['slug' => 'chest', 'name' => 'Chest', 'bodySide' => 'front'])
            ->assertJsonFragment(['slug' => 'triceps', 'name' => 'Triceps', 'bodySide' => 'back']);
    }
}
