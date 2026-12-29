<?php

namespace Tests\Feature\Front;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Destination;
use App\Models\Hotel;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Vendor\Enums\VendorStatus;
use Tests\Concerns\ActsAsAgent;
use Tests\TestCase;

class CatalogPagesTest extends TestCase
{
    use ActsAsAgent, CreatesCatalog, RefreshDatabase;

    /** @return array<int, string> */
    private function pages(): array
    {
        $this->makeTransfer();
        $package = $this->makePackage(['featured' => true]);
        $activity = $this->makePackage(['type' => 'activity', 'slug' => 'island-tour', 'activity_mode' => 'sic']);
        $destination = Destination::create(['name' => 'Phuket', 'slug' => 'phuket', 'country' => 'Thailand', 'description' => 'Island', 'status' => 'published']);
        $hotel = Hotel::create(['name' => 'Sea View', 'slug' => 'sea-view', 'location' => 'Phuket, Thailand', 'description' => 'Hotel', 'price' => 10, 'status' => 'published']);
        $category = BlogCategory::create(['name' => 'Tips', 'slug' => 'tips']);
        $post = BlogPost::create(['title' => 'Packing', 'slug' => 'packing', 'content' => 'Pack light', 'category_id' => $category->id, 'status' => 'published']);

        return [
            route('home'), route('activities'), route('activities', ['keyword' => 'island', 'location' => 'Phuket']),
            route('packages'), route('packages', ['keyword' => 'phuket trip']), route('packages', ['tab' => 'customize']),
            route('packages.details', $package->slug), route('packages.details', $activity->slug),
            route('destinations'), route('destinations.details', $destination->slug),
            route('hotels'), route('hotels.details', $hotel->slug),
            route('blog'), route('blog', ['category' => 'tips', 'keyword' => 'pack']), route('blog.details', $post->slug),
            route('about'), route('contact'), route('package-request'),
        ];
    }

    public function test_approved_vendor_can_open_every_page(): void
    {
        $pages = $this->pages();
        $this->actingAsAgent();

        foreach (['modern', 'classic'] as $theme) {
            Setting::set('frontend_theme', $theme);
            foreach ($pages as $page) {
                $response = $this->get($page);
                $this->assertSame(200, $response->status(), "{$theme}: {$page}");
                $response->assertSee('noindex', false)
                    ->assertSee('Raj Travels')
                    ->assertSee(route('agent.dashboard'), false)
                    ->assertSee(route('agent.bookings.index'), false)
                    ->assertSee(route('agent.logout'), false)
                    ->assertDontSee('googletagmanager', false)
                    ->assertDontSee('Traveller Login');
            }
        }
    }

    public function test_guest_is_sent_to_login_from_every_page(): void
    {
        foreach ($this->pages() as $page) {
            $this->get($page)->assertRedirect(route('agent.login'));
        }
    }

    public function test_unapproved_vendor_cannot_open_the_catalog(): void
    {
        $this->actingAsAgent(['status' => VendorStatus::Pending]);

        $this->get(route('home'))->assertRedirect(route('agent.status'));
    }

    public function test_unpublished_items_are_not_shown(): void
    {
        $draft = $this->makePackage(['status' => 'draft', 'title' => 'Secret Trip']);
        Destination::create(['name' => 'Phuket', 'slug' => 'phuket', 'country' => 'Thailand', 'description' => 'Island', 'status' => 'published']);
        BlogPost::create(['title' => 'Hidden post', 'slug' => 'hidden', 'content' => 'needle', 'status' => 'draft']);
        $this->actingAsAgent();

        $this->get(route('packages.details', $draft->slug))->assertNotFound();
        $this->get(route('destinations.details', 'phuket'))->assertOk()->assertDontSee('Secret Trip');
        $this->get(route('blog', ['keyword' => 'needle']))->assertOk()->assertDontSee('Hidden post');
    }

    public function test_menu_lists_published_places_in_both_designs(): void
    {
        $this->makePlace('Phuket');
        $this->makePlace('Koh Samui & Krabi');
        $this->makePlace('Hidden Bay', 'draft');
        $this->actingAsAgent();

        foreach (['modern', 'classic'] as $theme) {
            Setting::set('frontend_theme', $theme);
            $this->get(route('about'))->assertOk()
                ->assertSee('<a href="'.e(route('packages', ['tab' => 'ready', 'location' => 'Phuket'])).'">Phuket</a>', false)
                ->assertSee('<a href="'.e(route('packages', ['tab' => 'ready', 'location' => 'Koh Samui & Krabi'])).'">Koh Samui &amp; Krabi</a>', false)
                ->assertDontSee('Hidden Bay')
                // A menu item of its own, outside the Packages list.
                ->assertSeeInOrder($theme === 'modern'
                    ? ['Customize Package', '</ul>', 'sub-menu--places', 'Phuket</a>']
                    : ['hkc-submenu--places', 'Phuket</a>', '</ul>', 'Prebuild Package'], false);
        }
    }

    public function test_menu_has_no_place_list_without_published_places(): void
    {
        $this->makePlace('Hidden Bay', 'draft');
        $this->actingAsAgent();

        foreach (['modern' => 'sub-menu--places', 'classic' => 'hkc-submenu--places'] as $theme => $list) {
            Setting::set('frontend_theme', $theme);
            $this->get(route('about'))->assertOk()->assertDontSee($list, false);
        }
    }

    public function test_place_link_lists_only_packages_of_that_place(): void
    {
        $this->makePlace('Phuket');
        $this->makePackage(['title' => 'Beach Week', 'location' => 'Patong, Phuket, Thailand']);
        $this->makePackage(['title' => 'City Week', 'location' => 'Bangkok']);
        $this->makePackage(['title' => 'Island Day Tour', 'type' => 'activity', 'activity_mode' => 'sic']);
        $this->makePackage(['title' => 'Draft Week', 'status' => 'draft']);
        $this->actingAsAgent();

        foreach (['modern', 'classic'] as $theme) {
            Setting::set('frontend_theme', $theme);
            $this->get(route('packages', ['tab' => 'ready', 'location' => 'Phuket']))->assertOk()
                ->assertSee('Beach Week')
                ->assertDontSee('City Week')
                ->assertDontSee('Island Day Tour')
                ->assertDontSee('Draft Week');
        }
    }

    public function test_place_without_packages_shows_the_empty_message(): void
    {
        $longName = str_repeat('Long Place ', 22).'Bay';
        $this->makePlace($longName);
        $this->makePackage(['title' => 'Beach Week']);
        $this->actingAsAgent();

        foreach (['Krabi', $longName] as $place) {
            $this->get(route('packages', ['tab' => 'ready', 'location' => $place]))->assertOk()
                ->assertSee('No ready packages found')
                ->assertDontSee('Beach Week');
        }
    }

    public function test_place_filter_stays_on_the_next_page(): void
    {
        foreach (range(1, 10) as $number) {
            $this->makePackage();
        }
        $this->makePackage(['title' => 'City Week', 'location' => 'Bangkok']);
        $this->actingAsAgent();

        $packages = $this->get(route('packages', ['tab' => 'ready', 'location' => 'Phuket']))->assertOk()->viewData('packages');

        $this->assertSame(10, $packages->total());
        $this->assertStringContainsString('location=Phuket', $packages->nextPageUrl());
    }

    private function makePlace(string $name, string $status = 'published'): Destination
    {
        return Destination::create([
            'name' => $name, 'slug' => str($name)->slug()->limit(60, ''), 'country' => 'Thailand', 'description' => 'Place', 'status' => $status,
        ]);
    }

    public function test_contact_message_is_linked_to_the_vendor(): void
    {
        $vendor = $this->actingAsAgent();

        $this->post(route('contact.submit'), ['name' => 'Asha', 'email' => 'asha@example.test', 'message' => 'Hello'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('inquiries', ['b2b_vendor_id' => $vendor->id, 'name' => 'Asha', 'status' => 'unread']);
    }
}
