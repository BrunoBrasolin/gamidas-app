<?php

namespace Tests\Feature\Decisions;

use App\Enums\DecisionSide;
use App\Models\Decision;
use App\Models\DecisionItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesHousehold;
use Tests\TestCase;

class DecisionTest extends TestCase
{
    use CreatesHousehold, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createHousehold();
    }

    private function decision(string $title = 'Trocar de carro?'): Decision
    {
        return Decision::factory()->for($this->household)->create(['title' => $title, 'created_by_user_id' => $this->bruno->id]);
    }

    private function outsiderDecision(): Decision
    {
        return Decision::factory()->create(['household_id' => $this->createOutsider()->householdId(), 'title' => 'De fora']);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $decision = $this->decision();

        $this->get(route('decisions.index'))->assertRedirect(route('login'));
        $this->get(route('decisions.show', $decision))->assertRedirect(route('login'));
        $this->post(route('decisions.store'), ['title' => 'Mudar de casa?'])->assertRedirect(route('login'));
    }

    public function test_the_list_counts_pros_and_cons_of_the_households_decisions_only(): void
    {
        $decision = $this->decision();
        DecisionItem::factory()->count(2)->for($decision)->create();
        DecisionItem::factory()->for($decision)->create(['side' => DecisionSide::Con]);
        $this->outsiderDecision();

        $this->actingAs($this->leticia)
            ->get(route('decisions.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('decisions/index', false)
                ->has('decisions', 1)
                ->where('decisions.0.title', 'Trocar de carro?')
                ->where('decisions.0.created_by', 'Bruno')
                ->where('decisions.0.pros_count', 2)
                ->where('decisions.0.cons_count', 1));
    }

    /**
     * @return list<string>
     */
    private function listedTitles(): array
    {
        return $this->household->decisions()->orderBy('sort_order')->latest('id')->pluck('title')->all();
    }

    public function test_any_member_can_reorder_the_decisions_for_the_whole_household(): void
    {
        [$a, $b, $c] = [$this->decision('A'), $this->decision('B'), $this->decision('C')];
        $updatedAt = $a->fresh()?->updated_at;
        $this->travel(5)->minutes();

        $this->actingAs($this->leticia)
            ->put(route('decisions.order'), ['ids' => [$b->id, $c->id, $a->id]])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->actingAs($this->bruno)
            ->get(route('decisions.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('decisions.0.title', 'B')
                ->where('decisions.1.title', 'C')
                ->where('decisions.2.title', 'A'));
        $this->assertEquals($updatedAt, $a->fresh()?->updated_at);
    }

    public function test_a_new_decision_goes_to_the_top_and_changing_an_item_keeps_the_order(): void
    {
        [$a, $b] = [$this->decision('A'), $this->decision('B')];
        $this->actingAs($this->bruno);
        $this->put(route('decisions.order'), ['ids' => [$a->id, $b->id]]);
        $this->post(route('decisions.store'), ['title' => 'C']);
        $this->post(route('decisions.store'), ['title' => 'D']);
        $this->post(route('decisions.items.store', $b), ['side' => 'pro', 'title' => 'Mais espaço']);

        $this->assertSame(['D', 'C', 'A', 'B'], $this->listedTitles());
    }

    public function test_reordering_validates_the_ids_and_ignores_other_households(): void
    {
        $outside = $this->outsiderDecision();
        $own = $this->decision();
        $this->actingAs($this->bruno);

        foreach ([[], 'x', ['x'], [$own->id, $own->id]] as $ids) {
            $this->put(route('decisions.order'), ['ids' => $ids])->assertSessionHasErrors();
        }

        $this->put(route('decisions.order'), ['ids' => [$own->id, $outside->id]])->assertSessionHasNoErrors();

        $this->assertSame(1, $own->fresh()?->sort_order);
        $this->assertSame(0, $outside->fresh()?->sort_order);
    }

    public function test_a_member_creates_a_decision_and_goes_to_its_page(): void
    {
        $response = $this->actingAs($this->leticia)
            ->post(route('decisions.store'), ['title' => '  Mudar de casa? '])
            ->assertSessionHasNoErrors();

        $decision = Decision::query()->sole();
        $response->assertRedirect(route('decisions.show', $decision));
        $this->assertSame('Mudar de casa?', $decision->title);
        $this->assertSame($this->household->id, $decision->household_id);
        $this->assertSame($this->leticia->id, $decision->created_by_user_id);
    }

    public function test_the_name_is_validated(): void
    {
        foreach (['', str_repeat('a', 121), ['x']] as $title) {
            $this->actingAs($this->bruno)
                ->post(route('decisions.store'), ['title' => $title])
                ->assertSessionHasErrors('title');
        }

        $this->assertSame(0, Decision::query()->count());
    }

    public function test_the_page_shows_the_items_in_the_order_they_were_added(): void
    {
        $decision = $this->decision();

        $this->actingAs($this->bruno)
            ->post(route('decisions.items.store', $decision), ['side' => 'pro', 'title' => 'Menos manutenção', 'comment' => 'O atual vive na oficina.'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->leticia)
            ->post(route('decisions.items.store', $decision), ['side' => 'con', 'title' => 'Custa caro', 'comment' => ''])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->bruno)
            ->get(route('decisions.show', $decision))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('decisions/show', false)
                ->where('decision.title', 'Trocar de carro?')
                ->has('decision.items', 2)
                ->where('decision.items.0.side', 'pro')
                ->where('decision.items.0.title', 'Menos manutenção')
                ->where('decision.items.0.comment', 'O atual vive na oficina.')
                ->where('decision.items.0.created_by', 'Bruno')
                ->where('decision.items.1.side', 'con')
                ->where('decision.items.1.comment', null)
                ->where('decision.items.1.created_by', 'Letícia'));
    }

    public function test_an_item_needs_a_side_and_a_title(): void
    {
        $decision = $this->decision();

        $this->actingAs($this->bruno)
            ->post(route('decisions.items.store', $decision), ['side' => 'talvez', 'title' => ''])
            ->assertSessionHasErrors(['side', 'title']);
        $this->actingAs($this->bruno)
            ->post(route('decisions.items.store', $decision), ['side' => 'pro', 'title' => 'Ok', 'comment' => str_repeat('a', 1001)])
            ->assertSessionHasErrors('comment');

        $this->assertSame(0, DecisionItem::query()->count());
    }

    public function test_any_member_can_edit_an_item_and_move_it_to_the_other_side(): void
    {
        $item = DecisionItem::factory()->for($this->decision())->create(['comment' => 'Antigo', 'created_by_user_id' => $this->bruno->id]);

        $this->actingAs($this->leticia)
            ->put(route('decisions.items.update', [$item->decision_id, $item]), ['side' => 'con', 'title' => 'Seguro mais caro', 'comment' => ''])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $item->refresh();
        $this->assertSame(DecisionSide::Con, $item->side);
        $this->assertSame('Seguro mais caro', $item->title);
        $this->assertNull($item->comment);
        $this->assertSame($this->bruno->id, $item->created_by_user_id);
    }

    public function test_any_member_can_rename_a_decision_and_remove_an_item(): void
    {
        $decision = $this->decision();
        $item = DecisionItem::factory()->for($decision)->create();

        $this->actingAs($this->leticia)
            ->put(route('decisions.update', $decision), ['title' => 'Comprar moto?'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->leticia)
            ->delete(route('decisions.items.destroy', [$decision, $item]))
            ->assertRedirect();

        $this->assertSame('Comprar moto?', $decision->fresh()?->title);
        $this->assertModelMissing($item);
    }

    public function test_deleting_a_decision_removes_its_items(): void
    {
        $item = DecisionItem::factory()->for($this->decision())->create();

        $this->actingAs($this->leticia)
            ->delete(route('decisions.destroy', $item->decision_id))
            ->assertRedirect(route('decisions.index'));

        $this->assertSame(0, Decision::query()->count());
        $this->assertSame(0, DecisionItem::query()->count());
    }

    public function test_decisions_of_another_household_are_not_found(): void
    {
        $decision = $this->outsiderDecision();
        $item = DecisionItem::factory()->for($decision)->create(['title' => 'Original']);
        $payload = ['side' => 'con', 'title' => 'Invadido'];

        $this->actingAs($this->bruno);
        $this->get(route('decisions.show', $decision))->assertNotFound();
        $this->put(route('decisions.update', $decision), ['title' => 'Invadido'])->assertNotFound();
        $this->delete(route('decisions.destroy', $decision))->assertNotFound();
        $this->post(route('decisions.items.store', $decision), $payload)->assertNotFound();
        $this->put(route('decisions.items.update', [$decision, $item]), $payload)->assertNotFound();
        $this->delete(route('decisions.items.destroy', [$decision, $item]))->assertNotFound();

        $this->assertSame('De fora', $decision->fresh()?->title);
        $this->assertSame('Original', $item->fresh()?->title);
        $this->assertSame(1, $decision->items()->count());
    }

    public function test_an_item_is_only_reachable_through_its_own_decision(): void
    {
        $item = DecisionItem::factory()->for($this->outsiderDecision())->create(['title' => 'Original']);
        $own = $this->decision();

        $this->actingAs($this->bruno);
        $this->put(route('decisions.items.update', [$own, $item]), ['side' => 'con', 'title' => 'Invadido'])->assertNotFound();
        $this->delete(route('decisions.items.destroy', [$own, $item]))->assertNotFound();

        $this->assertSame('Original', $item->fresh()?->title);
    }

    /**
     * @return list<string>
     */
    private function titlesOf(Decision $decision, DecisionSide $side): array
    {
        return $decision->items()->where('side', $side)->pluck('title')->all();
    }

    public function test_any_member_can_reorder_the_items_of_a_side(): void
    {
        $decision = $this->decision();
        [$a, $b, $c] = collect(['A', 'B', 'C'])->map(fn (string $title) => DecisionItem::factory()->for($decision)->create(['title' => $title]))->all();
        DecisionItem::factory()->for($decision)->create(['title' => 'X', 'side' => DecisionSide::Con]);

        $this->actingAs($this->leticia)
            ->put(route('decisions.items.order', $decision), ['ids' => [$c->id, $a->id, $b->id]])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $this->assertSame(['C', 'A', 'B'], $this->titlesOf($decision, DecisionSide::Pro));

        // New items and items from the other side go to the end.
        $this->post(route('decisions.items.store', $decision), ['side' => 'pro', 'title' => 'D']);
        $this->put(route('decisions.items.update', [$decision, $c]), ['side' => 'con', 'title' => 'C']);
        $this->put(route('decisions.items.update', [$decision, $a]), ['side' => 'pro', 'title' => 'A2']);

        $this->assertSame(['A2', 'B', 'D'], $this->titlesOf($decision, DecisionSide::Pro));
        $this->assertSame(['X', 'C'], $this->titlesOf($decision, DecisionSide::Con));
    }

    public function test_items_of_other_decisions_are_not_reordered(): void
    {
        $outside = DecisionItem::factory()->for($this->outsiderDecision())->create();
        $this->actingAs($this->bruno);

        $this->put(route('decisions.items.order', $outside->decision_id), ['ids' => [$outside->id]])->assertNotFound();
        $this->put(route('decisions.items.order', $this->decision()), ['ids' => [$outside->id]])->assertSessionHasNoErrors();

        $this->assertSame(0, $outside->fresh()?->sort_order);
    }
}
