<?php

namespace Tests\Feature;

use App\Models\Court;
use App\Models\Facility;
use App\Models\Schedule;
use App\Models\User;
use App\Models\Venue;
use App\Services\ScheduleGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PadelFacilityPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_facilities_are_managed_by_admin_and_attached_by_owner(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->post('/facilities', ['name' => 'Kolam', 'icon' => 'bi-droplet'])->assertSessionHas('success');
        $this->post('/facilities', ['name' => 'Kolam', 'icon' => 'x'])->assertSessionHasErrors(['name', 'icon']);
        $facility = Facility::sole();
        $this->get('/facilities')->assertOk()->assertSee('Kolam');
        $this->put("/facilities/$facility->id", ['name' => 'Kolam Renang', 'icon' => 'bi-droplet'])->assertSessionHas('success');

        $court = Court::factory()->create();
        $venue = $court->venue;
        $this->actingAs($venue->owner)->get('/facilities')->assertForbidden();
        $this->get("/venues/$venue->id/edit")->assertOk()->assertSee('Kolam Renang');
        $data = $venue->only(['name', 'address', 'city', 'open_time', 'close_time', 'status']);
        $this->put("/venues/$venue->id", [...$data, 'facilities' => [999]])->assertSessionHasErrors('facilities.0');
        $this->put("/venues/$venue->id", [...$data, 'facilities' => [$facility->id]])->assertSessionHasNoErrors();
        $this->assertTrue($venue->facilities()->whereKey($facility->id)->exists());

        $other = Court::factory()->create()->venue;
        $this->get("/?facility=$facility->id")->assertSee($venue->name)->assertDontSee($other->name);
    }

    public function test_photos_upload_cover_and_delete(): void
    {
        Storage::fake('public');
        $venue = Venue::factory()->create();
        $this->actingAs(User::factory()->owner()->create())->post("/venues/$venue->id/photos", ['photo' => UploadedFile::fake()->image('a.jpg')])->assertForbidden();

        $this->actingAs($venue->owner);
        $this->post("/venues/$venue->id/photos", ['photo' => UploadedFile::fake()->create('a.pdf', 10)])->assertSessionHasErrors('photo');
        for ($i = 0; $i < 7; $i++) {
            $response = $this->post("/venues/$venue->id/photos", ['photo' => UploadedFile::fake()->image("$i.jpg")]);
        }
        $response->assertSessionHas('error');
        [$first, $second] = $venue->photos;
        $this->assertSame([true, false, 6], [$first->is_cover, $second->is_cover, $venue->photos()->count()]);

        $this->patch("/photos/$second->id/cover");
        $this->assertSame([$second->id], $venue->photos()->where('is_cover', true)->pluck('id')->all());
        $this->delete("/photos/$second->id");
        Storage::disk('public')->assertMissing($second->path);
        $this->assertSame(1, $venue->photos()->where('is_cover', true)->count());
        $this->get("/venues/$venue->id")->assertOk()->assertSee('Sampul');
    }

    public function test_pricing_rules_apply_by_day_and_hour(): void
    {
        $court = Court::factory()->create(['price_per_hour' => 100000]);
        $venue = $court->venue;
        $this->actingAs($venue->owner);
        $rule = ['name' => 'Malam', 'days' => 'weekday', 'start_time' => '18:00', 'end_time' => '20:00', 'percent' => 25];
        $this->post("/venues/$venue->id/pricing", [...$rule, 'percent' => 0])->assertSessionHasErrors('percent');
        $this->post("/venues/$venue->id/pricing", $rule)->assertSessionHasNoErrors();
        $this->get("/venues/$venue->id/pricing")->assertOk()->assertSee('+25%');

        $monday = CarbonImmutable::parse('next monday');
        app(ScheduleGenerator::class)->generate($court->fresh(), $monday, $monday);
        app(ScheduleGenerator::class)->generate($court->fresh(), $monday->addDays(5), $monday->addDays(5));
        $price = fn ($date, $time) => (int) Schedule::where('date', $date->toDateString())->where('start_time', "$time:00")->value('price');
        $this->assertSame([100000, 125000, 125000, 100000], [$price($monday, '17:00'), $price($monday, '18:00'), $price($monday, '19:00'), $price($monday, '20:00')]);
        $this->assertSame(100000, $price($monday->addDays(5), '18:00'));
    }

    public function test_reprice_leaves_booked_slots_alone(): void
    {
        $free = Schedule::factory()->create(['price' => 150000]);
        $booked = Schedule::factory()->for($free->court)->create(['start_time' => '11:00', 'end_time' => '12:00', 'price' => 150000, 'status' => 'booked']);
        $venue = $free->court->venue;
        $venue->pricingRules()->create(['name' => 'Naik', 'days' => 'all', 'start_time' => '08:00', 'end_time' => '22:00', 'percent' => 10]);

        $this->actingAs(User::factory()->owner()->create())->post("/venues/$venue->id/pricing/apply")->assertForbidden();
        $this->actingAs($venue->owner)->post("/venues/$venue->id/pricing/apply")->assertSessionHas('success', 'Harga 1 slot kosong diperbarui.');
        $this->assertEquals(165000, $free->fresh()->price);
        $this->assertEquals(150000, $booked->fresh()->price);
    }
}
