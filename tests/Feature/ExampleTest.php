<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_install_controls_are_available_on_login(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('crossorigin="use-credentials" href="'.url('manifest.json').'?v=2"', false)
            ->assertSee('src="'.url('pwa.js').'"', false)
            ->assertSee('id="install-app"', false);
    }

    public function test_mobile_navigation_links_to_manual_entry(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['profile', 'reports', 'dashboard'] as $page) {
            $this->get('/'.$page)->assertOk()
                ->assertSee('href="'.url('dashboard').'?add=1"', false)
                ->assertSee('aria-current="page"', false);
        }

        $this->get('/dashboard?add=1')->assertOk()
            ->assertSee('id="manual"', false)
            ->assertSee('history.replaceState', false);
    }

    public function test_session_and_tracking(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/register')->assertOk();
        $login = ['email' => 'test@example.com', 'password' => 'password'];
        $this->post('/register', $login + ['name' => 'Test', 'password_confirmation' => 'password'])->assertRedirect('/dashboard');
        $this->post('/logout')->assertRedirect('/login');
        $this->get('/login')->assertOk();
        $this->post('/login', $login)->assertRedirect('/dashboard');
        $this->travelTo(today()->addHours(10));
        $this->post('/timer', ['category' => 'study'])->assertRedirect();
        $this->get('/dashboard')->assertOk()->assertSee('Take Break');
        $this->post('/timer', ['category' => 'work'])->assertSessionHasErrors();
        $this->travel(90)->minutes();
        $this->post('/timer/1/save')->assertRedirect();
        $this->assertDatabaseHas('time_entries', ['duration_seconds' => 5400]);
        $this->post('/entries', ['category' => 'work', 'hours' => 1, 'minutes' => 15, 'entry_date' => today()->toDateString()])->assertRedirect();
        $this->get('/dashboard')->assertOk()->assertSee('2h 45m');
        $this->get('/reports')->assertOk()->assertSee('2.75 hrs');
        $this->get('/reports?from=2000-01-01&to=2000-01-02')->assertSee('No completed entries');
        $range = ['from' => today()->toDateString(), 'to' => today()->toDateString(), 'page' => 1];
        $report = '/reports?'.http_build_query($range);
        $this->get($report)->assertSee('Manual')->assertSee('Delete')->assertSee('entries/2/edit');
        $this->delete('/entries/2', ['return_to' => 'reports'] + $range)->assertRedirect($report);
        $this->get($report)->assertDontSee('Manual')->assertSee('1.50 hrs');
        $this->actingAs(User::factory()->create());
        $this->delete('/entries/1')->assertNotFound();
        $this->get('/reports')->assertDontSee('1.50 hrs');
        $this->assertDatabaseCount('time_entries', 1);
    }

    public function test_breaks_survive_refresh_and_are_excluded_from_saved_time(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/timer', ['category' => 'work']);
        $this->travel(5)->minutes();
        $this->post('/timer/1/break', ['category' => 'Walk', 'notes' => 'Park'])->assertRedirect();
        $this->post('/timer/1/break')->assertRedirect();
        $this->assertDatabaseCount('time_breaks', 1);
        $this->travel(10)->minutes();
        $this->get('/dashboard')->assertSee('Resume')->assertSee('const initial = 300');
        $this->get('/reports')->assertSee('No completed entries');
        $this->post('/timer/1/resume')->assertRedirect();
        $this->travel(2)->minutes();
        $this->post('/timer/1/break');
        $this->travel(1)->hour();
        $this->post('/timer/1/save')->assertRedirect();
        $this->assertDatabaseHas('time_entries', ['duration_seconds' => 420, 'paused_seconds' => 4200]);
        $this->assertDatabaseHas('time_breaks', ['duration_seconds' => 600, 'category' => 'Walk']);
        $this->assertDatabaseHas('time_breaks', ['duration_seconds' => 3600]);
        $this->get('/reports')->assertSee('0h 7m')->assertSee('9.1%')->assertSee('Park');
        $this->delete('/entries/1')->assertRedirect();
        $this->assertDatabaseCount('time_breaks', 0);
    }

    public function test_six_hour_pause_after_break(): void
    {
        $this->travelTo(today()->addHours(8));
        $this->actingAs(User::factory()->create());
        $this->post('/timer', ['category' => 'work']);
        $this->travel(120)->minutes();
        $this->post('/timer/1/break');
        $this->travel(15)->minutes();
        $this->post('/timer/1/pause');
        $this->travel(6)->hours();
        $this->get('/dashboard')->assertSee('Paused')->assertDontSee('Current break');
        $this->post('/timer/1/resume');
        $this->travel(165)->minutes();
        $this->post('/timer/1/save');
        $this->assertDatabaseCount('time_breaks', 2);
        $this->assertDatabaseHas('time_breaks', ['duration_seconds' => 900]);
        $this->get('/reports')->assertSee('95.0%')->assertSee('6h 0m')->assertSee('4h 45m');
    }

    public function test_switching_requires_a_pause_or_save(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/timer', ['category' => 'study']);
        $this->post('/timer', ['category' => 'work'])->assertSessionHasErrors('timer');
        $this->post('/timer/1/break');
        $this->post('/timer', ['category' => 'work'])->assertSessionHasErrors('timer');
        $this->post('/timer/1/pause');
        $this->post('/timer', ['category' => 'work'])->assertSessionHasNoErrors();
        $this->post('/timer/1/resume')->assertSessionHasErrors('timer');
        $this->post('/timer/2/pause');
        $this->post('/timer/1/resume')->assertSessionHasNoErrors();
        $this->post('/timer/1/save');
        $this->post('/timer/2/resume')->assertSessionHasNoErrors();
    }

    public function test_timer_switches_are_excluded_from_pauses(): void
    {
        $this->travelTo(today()->addHours(10));
        $this->actingAs(User::factory()->create());
        $this->post('/timer', ['category' => 'study']);
        $this->travel(2)->hours();
        $this->post('/timer/1/pause');
        $this->travel(5)->minutes();
        $this->post('/timer', ['category' => 'work']);
        $this->travel(7)->hours();
        $this->get('/dashboard')->assertSee('On hold');
        $this->post('/timer/2/pause');
        $this->travel(10)->minutes();
        $this->post('/timer/1/resume');
        $this->travel(1)->hour();
        $this->post('/timer/1/save');
        $this->post('/timer/2/save');

        $study = \App\Models\TimeEntry::findOrFail(1);
        $this->assertEquals(10800, $study->duration_seconds);
        $this->assertEquals(25200, \App\Models\TimeEntry::findOrFail(2)->duration_seconds);
        $this->assertDatabaseCount('time_breaks', 0);
        $this->get('/reports')->assertOk()->assertDontSee('Paused');
    }

    public function test_pause_and_break_can_switch_without_resuming(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/timer', ['category' => 'study']);
        $this->travel(1)->minute();
        $this->post('/timer/1/pause');
        $this->travel(10)->minutes();
        $this->get('/dashboard')->assertSee('/timer/1/break')->assertDontSee('total-pauses');
        $this->post('/timer/1/break', ['notes' => 'Tea']);
        $this->travel(2)->minutes();
        $this->post('/timer/1/break');
        $this->post('/timer', ['category' => 'work'])->assertSessionHasErrors('timer');
        $this->get('/dashboard')->assertSee('timer-conflict')->assertSee('Study is on a break.');
        $this->post('/timer/1/pause');
        $this->travel(3)->minutes();
        $this->post('/timer/1/save');
        $this->assertDatabaseHas('time_entries', ['duration_seconds' => 60]);
        $this->assertDatabaseCount('time_breaks', 1);
        $this->assertDatabaseHas('time_breaks', ['duration_seconds' => 120, 'notes' => 'Tea']);
    }

    public function test_login_remember_me_is_optional(): void
    {
        $user = User::factory()->create();
        $this->get('/login')->assertSee('Remember me');
        $this->post('/login', ['email' => $user->email, 'password' => 'password', 'remember' => '1'])
            ->assertCookie(auth()->guard()->getRecallerName());
    }

    public function test_profile_and_password(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/profile')->assertOk()->assertSee('data-reveal');
        $this->patch('/profile', ['name' => 'Alex', 'email' => $user->email, 'contact' => '123', 'gender' => 'Other'])->assertSessionHasNoErrors();
        $this->assertSame('Alex', $user->refresh()->name);
        $data = ['password' => 'new-password', 'password_confirmation' => 'new-password'];
        $this->patch('/profile/password', $data + ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->patch('/profile/password', $data + ['current_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
    }
}
