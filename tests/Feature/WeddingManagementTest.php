<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use App\Models\WeddingDivisionAssignment;
use App\Models\WeddingEvent;
use App\Models\WeddingTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeddingManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_wedding_ordering_requires_authentication_and_creates_a_wedding_order_with_checklist(): void
    {
        $this->get(route('weddings.index'))->assertRedirect(route('login'));

        $user = User::factory()->create();
        $customer = Customer::factory()->create();
        $menu = Menu::create([
            'name' => 'Paket Wedding Uji',
            'category' => 'Wedding',
            'price' => 150000,
            'is_active' => true,
        ]);
        $eventDate = now()->addDays(30)->toDateString();

        $this->actingAs($user)
            ->get(route('orders.create', ['wedding' => 1]))
            ->assertOk()
            ->assertSee('Event Wedding')
            ->assertSee('Nama mempelai wanita');

        $response = $this->post(route('orders.store'), [
            'customer_mode' => 'existing',
            'customer_id' => $customer->id,
            'source' => 'whatsapp',
            'order_date' => today()->toDateString(),
            'event_date' => $eventDate,
            'event_location' => 'Gedung Uji Bandung',
            'event_schedule' => 'Akad 09.00, resepsi 11.00',
            'participant_count' => 300,
            'is_wedding' => 1,
            'bride_name' => 'Alya Putri',
            'groom_name' => 'Raka Pratama',
            'items' => [
                [
                    'type' => 'menu',
                    'id' => $menu->id,
                    'price' => $menu->price,
                    'qty' => 300,
                ],
            ],
        ]);

        $order = Order::latest('id')->firstOrFail();
        $weddingEvent = $order->weddingEvent()->firstOrFail();

        $response->assertRedirect(route('weddings.show', $weddingEvent));
        $this->assertDatabaseHas('wedding_events', [
            'order_id' => $order->id,
            'bride_name' => 'Alya Putri',
            'groom_name' => 'Raka Pratama',
        ]);
        $this->assertDatabaseCount('wedding_tasks', count(WeddingEvent::PREPARATION_TASKS));

        $this->get(route('weddings.show', $weddingEvent))
            ->assertOk()
            ->assertSee('Alya Putri')
            ->assertSee('Raka Pratama')
            ->assertSee('Gedung Uji Bandung')
            ->assertSee('Finalisasi jumlah tamu, menu, dan kebutuhan porsi');

        $this->get(route('weddings.index'))
            ->assertOk()
            ->assertSee('Alya Putri')
            ->assertSee($order->order_number);
    }

    public function test_admin_can_assign_division_leaders_and_update_event_preparation_tasks(): void
    {
        $user = User::factory()->create();
        $weddingEvent = WeddingEvent::factory()->create();

        $this->actingAs($user)
            ->post(route('weddings.divisions.store', $weddingEvent), [
                'name' => 'Catering',
                'leader_name' => 'Dina Sari',
                'leader_phone' => '081234567890',
                'responsibilities' => 'Koordinasi menu dan waktu penyajian.',
            ])
            ->assertRedirect(route('weddings.show', $weddingEvent));

        $division = $weddingEvent->divisions()->firstOrFail();

        $this->assertDatabaseHas('wedding_division_assignments', [
            'wedding_event_id' => $weddingEvent->id,
            'name' => 'Catering',
            'leader_name' => 'Dina Sari',
        ]);

        $this->post(route('weddings.tasks.store', $weddingEvent), [
            'title' => 'Konfirmasi jumlah tamu',
            'division_assignment_id' => $division->id,
            'due_date' => today()->addDays(3)->toDateString(),
            'status' => WeddingTask::STATUS_NOT_STARTED,
            'notes' => 'Minta jumlah final dari pemesan.',
        ])->assertRedirect(route('weddings.show', $weddingEvent));

        $task = $weddingEvent->tasks()->where('title', 'Konfirmasi jumlah tamu')->firstOrFail();

        $this->put(route('weddings.tasks.update', [$weddingEvent, $task]), [
            'title' => 'Konfirmasi jumlah tamu',
            'division_assignment_id' => $division->id,
            'due_date' => today()->addDays(3)->toDateString(),
            'status' => WeddingTask::STATUS_COMPLETED,
            'notes' => 'Jumlah final sudah dikonfirmasi.',
        ])->assertRedirect(route('weddings.show', $weddingEvent));

        $this->assertDatabaseHas('wedding_tasks', [
            'id' => $task->id,
            'division_assignment_id' => $division->id,
            'status' => WeddingTask::STATUS_COMPLETED,
            'notes' => 'Jumlah final sudah dikonfirmasi.',
        ]);

        $this->delete(route('weddings.divisions.destroy', [$weddingEvent, $division]))
            ->assertRedirect(route('weddings.show', $weddingEvent));

        $this->assertDatabaseHas('wedding_tasks', [
            'id' => $task->id,
            'division_assignment_id' => null,
        ]);
    }

    public function test_wedding_task_cannot_be_assigned_to_another_events_division(): void
    {
        $user = User::factory()->create();
        $weddingEvent = WeddingEvent::factory()->create();
        $otherEvent = WeddingEvent::factory()->create();
        $otherDivision = WeddingDivisionAssignment::factory()->for($otherEvent)->create();

        $this->post(route('weddings.tasks.store', $weddingEvent), [
            'title' => 'Persiapan tanpa login',
            'status' => WeddingTask::STATUS_NOT_STARTED,
        ])->assertRedirect(route('login'));

        $response = $this->actingAs($user)
            ->post(route('weddings.tasks.store', $weddingEvent), [
                'title' => 'Konfirmasi vendor',
                'division_assignment_id' => $otherDivision->id,
                'status' => WeddingTask::STATUS_NOT_STARTED,
            ]);

        $response->assertSessionHasErrors('division_assignment_id');
        $this->assertDatabaseMissing('wedding_tasks', [
            'wedding_event_id' => $weddingEvent->id,
            'title' => 'Konfirmasi vendor',
        ]);

        $this->put(route('weddings.divisions.update', [$weddingEvent, $otherDivision]), [
            'name' => 'Dekorasi',
            'leader_name' => 'Leader lain',
        ])->assertNotFound();
    }

    public function test_wedding_details_escape_user_provided_content(): void
    {
        $user = User::factory()->create();
        $weddingEvent = WeddingEvent::factory()->create([
            'bride_name' => '<script>alert(1)</script>',
            'groom_name' => 'Groom',
        ]);
        $weddingEvent->divisions()->create([
            'name' => 'Catering',
            'leader_name' => '<img src=x onerror=alert(1)>',
            'leader_phone' => null,
            'responsibilities' => 'Koordinasi hidangan',
        ]);

        $response = $this->actingAs($user)->get(route('weddings.show', $weddingEvent));

        $response->assertOk()
            ->assertSee('&lt;script&gt;', false)
            ->assertSee('&lt;img', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false);
    }
}
