<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\User;
use App\Support\Codes;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandGmailFooterTest extends TestCase
{
    use RefreshDatabase;

    private function registerData(string $email, string $phone = '081234567891'): array
    {
        return ['name' => 'Budi Santoso', 'email' => $email, 'phone' => $phone, 'password' => 'Password#123', 'password_confirmation' => 'Password#123'];
    }

    public function test_register_only_accepts_gmail(): void
    {
        $this->post('/register', $this->registerData('budi@yahoo.com'))->assertSessionHasErrors('email');
        $this->post('/register', $this->registerData('budi.santoso@gmail.com.evil.com'))->assertSessionHasErrors('email');
        $this->post('/register', $this->registerData('budi+alias@gmail.com'))->assertSessionHasErrors('email');
        $this->assertSame(0, User::count());

        $this->post('/register', $this->registerData('Budi.Santoso@Gmail.com'))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('budi.santoso@gmail.com', User::first()->email);          // huruf besar dinormalkan
    }

    public function test_device_brand_must_match_selected_category(): void
    {
        $this->seed(MasterDataSeeder::class);
        $u = new User(['name' => 'C', 'email' => 'cust.test@gmail.com', 'password' => 'Password#123']);
        $u->role = Role::Customer;
        $u->is_active = true;
        $u->save();
        $c = new Customer(['customer_code' => Codes::placeholder(), 'name' => 'C', 'phone' => '081234567890', 'email' => $u->email]);
        $c->user_id = $u->id;
        $c->save();

        $laptop = Category::where('name', 'Laptop')->value('id');
        $asus = Brand::where('name', 'Asus')->value('id');
        $epson = Brand::where('name', 'Epson')->value('id');          // merek printer

        $this->actingAs($u)->post(route('customer.devices.store'), ['category_id' => $laptop, 'brand_id' => $epson, 'model' => 'X1'])
            ->assertSessionHasErrors('brand_id');
        $this->actingAs($u)->post(route('customer.devices.store'), ['category_id' => $laptop, 'brand_id' => $asus, 'model' => 'VivoBook 14'])
            ->assertSessionHasNoErrors();
    }

    public function test_custom_brand_is_attached_to_the_chosen_category(): void
    {
        $this->seed(MasterDataSeeder::class);
        $laptop = Category::where('name', 'Laptop')->value('id');

        $id = Brand::resolveId('other', 'Axioo', $laptop);

        $this->assertFalse(Brand::find($id)->is_active);
        $this->assertTrue(Brand::find($id)->categories->contains('id', $laptop));
    }

    public function test_footer_shows_configured_social_links_only(): void
    {
        config(['contact.whatsapp' => '081234567890', 'contact.instagram' => '@tokoservice', 'contact.facebook' => '', 'contact.x' => '']);

        $this->get('/')->assertOk()
            ->assertSee('https://wa.me/6281234567890', false)
            ->assertSee('instagram.com/tokoservice', false)
            ->assertDontSee('facebook.com/', false);
    }
}
