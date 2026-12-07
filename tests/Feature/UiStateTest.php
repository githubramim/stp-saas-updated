<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UiStateTest extends TestCase
{
    use RefreshDatabase;

    /**
     * List filter forms POST their fields so the values never leak into the
     * address bar. This used to return 405 because the route was GET-only.
     */
    public function test_filter_form_can_post_to_ui_set(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->post('/ui/set/pbtm.trainees', [
                'search' => 'rahim',
                'batch_id' => '3',
            ]);

        $response->assertRedirect(route('pbtm.trainees'));
        $response->assertSessionHas('clean_params.pbtm.trainees', [
            'search' => 'rahim',
            'batch_id' => '3',
        ]);
    }

    public function test_ui_set_still_accepts_get_links(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/ui/set/pbtm.trainees/period:this_month');

        $response->assertRedirect(route('pbtm.trainees'));
        $response->assertSessionHas('clean_params.pbtm.trainees', [
            'period' => 'this_month',
        ]);
    }
}
