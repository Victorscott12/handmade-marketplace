<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesMarketplaceData;
use Tests\TestCase;

/** Kiểm thử sổ địa chỉ. Chạy: php artisan test --filter=AddressTest */
class AddressTest extends TestCase
{
    use RefreshDatabase, CreatesMarketplaceData;

    private function payload(array $o = []): array
    {
        return array_merge([
            'receiver_name' => 'Quỳnh', 'receiver_phone' => '0912345678', 'province' => 'Hà Nội',
            'district' => '', 'ward' => 'Thanh Xuân', 'address_line' => '12 Khuất Duy Tiến',
        ], $o);
    }

    public function test_first_address_becomes_default_and_default_can_move(): void
    {
        $buyer = $this->makeUser();

        $this->actingAs($buyer)->post(route('shop.addresses.store'), $this->payload())->assertRedirect(route('shop.addresses.index'));
        $this->actingAs($buyer)->post(route('shop.addresses.store'), $this->payload(['address_line' => '34 Nguyễn Trãi', 'is_default' => 1]));

        $this->assertSame(2, $buyer->addresses()->count());
        $this->assertSame(1, $buyer->addresses()->where('is_default', true)->count());
        $this->assertSame('34 Nguyễn Trãi', $buyer->addresses()->where('is_default', true)->first()->address_line);
    }

    public function test_validation_and_ownership(): void
    {
        $buyer = $this->makeUser();
        $intruder = $this->makeUser();

        $this->actingAs($buyer)->post(route('shop.addresses.store'), $this->payload(['receiver_phone' => '123']))
            ->assertSessionHasErrors('receiver_phone');
        $this->actingAs($buyer)->post(route('shop.addresses.store'), [])->assertSessionHasErrors(['receiver_name', 'province', 'ward', 'address_line']);

        $this->actingAs($buyer)->post(route('shop.addresses.store'), $this->payload());
        $address = $buyer->addresses()->first();

        $this->actingAs($intruder)->put(route('shop.addresses.update', $address), $this->payload())->assertForbidden();
        $this->actingAs($intruder)->delete(route('shop.addresses.destroy', $address))->assertForbidden();
        $this->actingAs($intruder)->get(route('shop.addresses.edit', $address))->assertForbidden();
    }

    public function test_update_and_delete_default_moves_default_to_remaining(): void
    {
        $buyer = $this->makeUser();
        $this->actingAs($buyer)->post(route('shop.addresses.store'), $this->payload());
        $this->actingAs($buyer)->post(route('shop.addresses.store'), $this->payload(['address_line' => 'Địa chỉ B']));
        $default = $buyer->addresses()->where('is_default', true)->first();

        $this->actingAs($buyer)->put(route('shop.addresses.update', $default), $this->payload(['ward' => 'Phường mới']))
            ->assertRedirect(route('shop.addresses.index'));
        $this->assertSame('Phường mới', $default->fresh()->ward);

        $this->actingAs($buyer)->delete(route('shop.addresses.destroy', $default));
        $this->assertSame(1, $buyer->addresses()->count());
        $this->assertTrue((bool) $buyer->addresses()->first()->is_default);
    }

    public function test_address_pages_render(): void
    {
        $buyer = $this->makeUser();
        $this->actingAs($buyer)->post(route('shop.addresses.store'), $this->payload());

        $this->actingAs($buyer)->get(route('shop.addresses.index'))->assertOk()->assertSee('12 Khuất Duy Tiến');
        $this->actingAs($buyer)->get(route('shop.addresses.edit', $buyer->addresses()->first()))->assertOk()->assertSee('Cập nhật');
    }
}
