<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShoppingListTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_a_weekly_list_grouped_by_ingredient_and_limited_to_their_meals(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->createMeal($user, '2026-11-02', 'Monday bowl', [
            ['name' => 'Rice', 'quantity' => '60 g'],
            ['name' => 'Chicken', 'quantity' => '120 g'],
        ]);
        $this->createMeal($user, '2026-11-04', 'Wednesday bowl', [
            ['name' => 'rice', 'quantity' => '80 g'],
            ['name' => 'Spinach', 'quantity' => '30 g'],
        ]);
        $this->createMeal($user, '2026-11-06', 'Friday bowl', [
            ['name' => 'Rice', 'quantity' => '60 g'],
        ]);
        $this->createMeal($user, '2026-10-26', 'Previous week meal', [
            ['name' => 'Previous week ingredient', 'quantity' => '1 pack'],
        ]);
        $this->createMeal($user, '2026-11-09', 'Next week meal', [
            ['name' => 'Next week ingredient', 'quantity' => '1 pack'],
        ]);
        $this->createMeal($otherUser, '2026-11-03', 'Private meal', [
            ['name' => 'Private ingredient', 'quantity' => '1 pack'],
        ]);

        $this->actingAs($user)
            ->get(route('shopping-list.index', ['week' => '2026-11-03']))
            ->assertOk()
            ->assertSee('3 ingredients')
            ->assertSee('3 meals')
            ->assertSee('Rice')
            ->assertSee('60 g × 2')
            ->assertSee('80 g')
            ->assertSee('Chicken')
            ->assertSee('Spinach')
            ->assertDontSee('Previous week ingredient')
            ->assertDontSee('Next week ingredient')
            ->assertDontSee('Private ingredient');
    }

    public function test_shopping_list_requires_authentication(): void
    {
        $this->get(route('shopping-list.index'))
            ->assertRedirect(route('login'));
    }

    public function test_user_supplied_titles_and_ingredients_are_escaped_in_the_list(): void
    {
        $user = User::factory()->create();
        $this->createMeal($user, '2026-11-02', '<script>alert(1)</script>', [
            ['name' => '<img src=x onerror=alert(1)>', 'quantity' => '1 pack'],
        ]);

        $html = $this->actingAs($user)
            ->get(route('shopping-list.index', ['week' => '2026-11-02']))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('&lt;img', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<img src=', $html);
    }

    public function test_week_filter_requires_a_date_in_the_expected_format(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('shopping-list.index', ['week' => 'not-a-date']))
            ->assertSessionHasErrors([
                'week' => 'The week field must match the format Y-m-d.',
            ]);
    }

    /**
     * @param  array<int, array{name: string, quantity: string}>  $ingredients
     */
    private function createMeal(User $user, string $date, string $title, array $ingredients): void
    {
        $user->mealPlanEntries()->create([
            'meal_date' => $date,
            'meal_type' => 'Lunch',
            'title' => $title,
            'ingredients' => $ingredients,
        ]);
    }
}
