<?php

namespace Tests\Unit\Domains\Contact\ManageContact\Api\Controllers;

use App\Models\Contact;
use App\Models\User;
use App\Models\Vault;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\ApiTestCase;

class ContactControllerTest extends ApiTestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_gets_a_list_of_contacts(): void
    {
        Carbon::setTestNow(Carbon::create(2018, 1, 1));
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'John',
            'last_name' => 'Doe',
            'prefix' => null,
            'suffix' => null,
            'listed' => true,
            'is_favorite' => false,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $contact->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts");

        $response->assertStatus(200);
        $response->assertExactJson([
            'data' => [
                0 => [
                    'id' => $contact->id,
                    'first_name' => 'John',
                    'last_name' => 'Doe',
                    'middle_name' => $contact->middle_name,
                    'nickname' => $contact->nickname,
                    'maiden_name' => $contact->maiden_name,
                    'name' => 'John Doe',
                    'listed' => true,
                    'is_favorite' => false,
                    'personal_note' => null,
                    'created_at' => '2018-01-01T00:00:00Z',
                    'updated_at' => '2018-01-01T00:00:00Z',
                    'links' => [
                        'self' => env('APP_URL')."/api/vaults/{$vault->id}/contacts/{$contact->id}",
                    ],
                ],
            ],
            'links' => $this->links("/api/vaults/{$vault->id}/contacts"),
            'meta' => $this->meta("/api/vaults/{$vault->id}/contacts"),
        ]);
    }

    /** @test */
    public function it_gets_a_list_of_contacts_with_pagination(): void
    {
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        // Create 15 contacts
        $contacts = Contact::factory()->count(15)->create([
            'vault_id' => $vault->id,
            'listed' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $contacts->first()->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts?limit=5");

        $response->assertStatus(200);
        $response->assertJsonCount(5, 'data');
        $this->assertEquals(5, $response->json('meta.per_page'));
        $this->assertEquals(15, $response->json('meta.total'));
    }

    /** @test */
    public function it_only_lists_contacts_that_are_listed(): void
    {
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        // Create listed contact
        $listedContact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'listed' => true,
        ]);

        // Create unlisted contact
        Contact::factory()->create([
            'vault_id' => $vault->id,
            'listed' => false,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $listedContact->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts");

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $listedContact->id);
    }

    /** @test */
    public function it_returns_404_when_vault_does_not_exist(): void
    {
        $this->createUser(['read']);

        $uuid = (string) Str::orderedUuid();

        $this->expectException(ModelNotFoundException::class);
        $response = $this->get("/api/vaults/$uuid/contacts");

        $this->expectNotFound($response);
    }

    /** @test */
    public function it_returns_403_when_vault_does_not_belong_to_account(): void
    {
        $user = $this->createUser(['read']);

        // Create vault for different account
        $otherVault = Vault::factory()->create();

        $response = $this->get("/api/vaults/{$otherVault->id}/contacts");

        $response->assertForbidden();
    }

    /** @test */
    public function it_gets_a_single_contact(): void
    {
        Carbon::setTestNow(Carbon::create(2018, 1, 1));
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Jane',
            'last_name' => 'Smith',
            'middle_name' => 'Marie',
            'nickname' => 'Janey',
            'maiden_name' => 'Johnson',
            'listed' => true,
            'is_favorite' => false,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $contact->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts/{$contact->id}");

        $response->assertStatus(200);
        $response->assertExactJson([
            'data' => [
                'id' => $contact->id,
                'first_name' => 'Jane',
                'last_name' => 'Smith',
                'middle_name' => 'Marie',
                'nickname' => 'Janey',
                'maiden_name' => 'Johnson',
                'name' => $contact->name,
                'listed' => true,
                'is_favorite' => false,
                'personal_note' => null,
                'created_at' => '2018-01-01T00:00:00Z',
                'updated_at' => '2018-01-01T00:00:00Z',
                'links' => [
                    'self' => env('APP_URL')."/api/vaults/{$vault->id}/contacts/{$contact->id}",
                ],
            ],
        ]);
    }

    /** @test */
    public function it_returns_404_when_contact_does_not_exist(): void
    {
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $contact->id,
        ]);

        $uuid = (string) Str::orderedUuid();

        $this->expectException(ModelNotFoundException::class);
        $response = $this->get("/api/vaults/{$vault->id}/contacts/$uuid");

        $this->expectNotFound($response);
    }

    /** @test */
    public function it_requires_read_permission_to_list_contacts(): void
    {
        $user = $this->createUser([]);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $contact->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts");

        $response->assertStatus(403);
    }

    /** @test */
    public function it_requires_read_permission_to_show_contact(): void
    {
        $user = $this->createUser([]);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $contact->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts/{$contact->id}");

        $response->assertStatus(403);
    }

    /** @test */
    public function it_gets_a_list_of_favorite_contacts(): void
    {
        Carbon::setTestNow(Carbon::create(2018, 1, 1));
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        // Create favorite contact
        $favoriteContact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Alice',
            'last_name' => 'Favorite',
            'prefix' => null,
            'suffix' => null,
            'is_favorite' => true,
            'listed' => true,
        ]);

        // Create non-favorite contact
        Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Bob',
            'last_name' => 'Regular',
            'is_favorite' => false,
            'listed' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $favoriteContact->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts/favorites");

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $favoriteContact->id);
        $response->assertJsonPath('data.0.first_name', 'Alice');
        $response->assertJsonPath('data.0.last_name', 'Favorite');
        $response->assertJsonPath('data.0.is_favorite', true);
    }

    /** @test */
    public function it_gets_favorite_contacts_with_pagination(): void
    {
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        // Create 15 favorite contacts
        $contacts = Contact::factory()->count(15)->create([
            'vault_id' => $vault->id,
            'is_favorite' => true,
            'listed' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $contacts->first()->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts/favorites?limit=5");

        $response->assertStatus(200);
        $response->assertJsonCount(5, 'data');
        $this->assertEquals(5, $response->json('meta.per_page'));
        $this->assertEquals(15, $response->json('meta.total'));
    }

    /** @test */
    public function it_only_returns_listed_favorite_contacts(): void
    {
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        // Create listed favorite contact
        $listedFavorite = Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => true,
            'listed' => true,
        ]);

        // Create unlisted favorite contact (archived)
        Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => true,
            'listed' => false,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $listedFavorite->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts/favorites");

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $listedFavorite->id);
    }

    /** @test */
    public function it_returns_empty_list_when_no_favorites_exist(): void
    {
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        // Create only non-favorite contacts
        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => false,
            'listed' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $contact->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts/favorites");

        $response->assertStatus(200);
        $response->assertJsonCount(0, 'data');
        $this->assertEquals(0, $response->json('meta.total'));
    }

    /** @test */
    public function it_requires_read_permission_to_list_favorites(): void
    {
        $user = $this->createUser([]);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $contact->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts/favorites");

        $response->assertStatus(403);
    }

    /** @test */
    public function it_returns_404_when_vault_does_not_exist_for_favorites(): void
    {
        $this->createUser(['read']);

        $uuid = (string) Str::orderedUuid();

        $this->expectException(ModelNotFoundException::class);
        $response = $this->get("/api/vaults/$uuid/contacts/favorites");

        $this->expectNotFound($response);
    }

    /** @test */
    public function it_filters_contacts_by_favorite_status(): void
    {
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        // Create favorite contact
        $favoriteContact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Alice',
            'last_name' => 'Favorite',
            'is_favorite' => true,
            'listed' => true,
        ]);

        // Create non-favorite contact
        Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Bob',
            'last_name' => 'Regular',
            'is_favorite' => false,
            'listed' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $favoriteContact->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts?favorite=1");

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $favoriteContact->id);
        $response->assertJsonPath('data.0.is_favorite', true);
    }

    /** @test */
    public function it_returns_all_contacts_when_favorite_filter_is_not_set(): void
    {
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        // Create favorite contact
        $favoriteContact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => true,
            'listed' => true,
        ]);

        // Create non-favorite contact
        $regularContact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => false,
            'listed' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $favoriteContact->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts");

        $response->assertStatus(200);
        $response->assertJsonCount(2, 'data');
    }

    /** @test */
    public function it_returns_all_contacts_when_favorite_filter_is_0(): void
    {
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        // Create favorite contact
        $favoriteContact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => true,
            'listed' => true,
        ]);

        // Create non-favorite contact
        $regularContact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => false,
            'listed' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $favoriteContact->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts?favorite=0");

        $response->assertStatus(200);
        $response->assertJsonCount(2, 'data');
    }

    /** @test */
    public function it_combines_search_with_favorite_filter(): void
    {
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        // Create favorite contact with searchable name
        $favoriteAlice = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Alice',
            'last_name' => 'Smith',
            'is_favorite' => true,
            'listed' => true,
        ]);

        // Create favorite contact without matching name
        Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Bob',
            'last_name' => 'Johnson',
            'is_favorite' => true,
            'listed' => true,
        ]);

        // Create non-favorite contact with matching name
        Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Alice',
            'last_name' => 'Brown',
            'is_favorite' => false,
            'listed' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $favoriteAlice->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts?search=Alice&favorite=1");

        $response->assertStatus(200);
        // Should only return favorite Alice, not regular Alice
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $favoriteAlice->id);
        $response->assertJsonPath('data.0.first_name', 'Alice');
        $response->assertJsonPath('data.0.is_favorite', true);
    }

    /** @test */
    public function it_searches_contacts_without_favorite_filter(): void
    {
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        // Create contact with searchable name (favorite)
        $favoriteAlice = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Alice',
            'last_name' => 'Smith',
            'is_favorite' => true,
            'listed' => true,
        ]);

        // Create contact with searchable name (non-favorite)
        $regularAlice = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Alice',
            'last_name' => 'Brown',
            'is_favorite' => false,
            'listed' => true,
        ]);

        // Create contact with different name
        Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Bob',
            'last_name' => 'Johnson',
            'is_favorite' => false,
            'listed' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $favoriteAlice->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts?search=Alice");

        $response->assertStatus(200);
        // Should return both Alices
        $response->assertJsonCount(2, 'data');
    }

    /** @test */
    public function it_only_filters_listed_contacts_with_favorite_filter(): void
    {
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        // Create listed favorite contact
        $listedFavorite = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Alice',
            'is_favorite' => true,
            'listed' => true,
        ]);

        // Create unlisted favorite contact (archived)
        Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Bob',
            'is_favorite' => true,
            'listed' => false,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $listedFavorite->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts?favorite=1");

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $listedFavorite->id);
    }

    /** @test */
    public function it_sorts_contacts_by_first_name_ascending(): void
    {
        $user = $this->createUser(['read']);
        $user->name_order = '%first_name% %last_name%';
        $user->contact_sort_order = User::CONTACT_SORT_ORDER_ASC;
        $user->save();

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        // Create contacts in non-alphabetical order
        $charlie = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Charlie',
            'last_name' => 'Smith',
            'listed' => true,
        ]);

        $alice = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Alice',
            'last_name' => 'Johnson',
            'listed' => true,
        ]);

        $bob = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Bob',
            'last_name' => 'Williams',
            'listed' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $alice->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts");

        $response->assertStatus(200);
        $response->assertJsonCount(3, 'data');
        // Should be sorted Alice, Bob, Charlie
        $response->assertJsonPath('data.0.first_name', 'Alice');
        $response->assertJsonPath('data.1.first_name', 'Bob');
        $response->assertJsonPath('data.2.first_name', 'Charlie');
    }

    /** @test */
    public function it_sorts_contacts_by_last_name_descending(): void
    {
        $user = $this->createUser(['read']);
        $user->name_order = '%last_name% %first_name%';
        $user->contact_sort_order = User::CONTACT_SORT_ORDER_DESC;
        $user->save();

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $alice = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Alice',
            'last_name' => 'Anderson',
            'listed' => true,
        ]);

        $bob = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Bob',
            'last_name' => 'Miller',
            'listed' => true,
        ]);

        $charlie = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Charlie',
            'last_name' => 'Wilson',
            'listed' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $alice->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts");

        $response->assertStatus(200);
        $response->assertJsonCount(3, 'data');
        // Should be sorted Wilson, Miller, Anderson (descending)
        $response->assertJsonPath('data.0.last_name', 'Wilson');
        $response->assertJsonPath('data.1.last_name', 'Miller');
        $response->assertJsonPath('data.2.last_name', 'Anderson');
    }

    /** @test */
    public function it_sorts_contacts_by_last_updated_at_by_default(): void
    {
        Carbon::setTestNow(Carbon::create(2018, 1, 1));
        $user = $this->createUser(['read']);
        $user->contact_sort_order = User::CONTACT_SORT_ORDER_LAST_UPDATED;
        $user->save();

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $oldest = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Oldest',
            'listed' => true,
            'last_updated_at' => Carbon::create(2018, 1, 1),
        ]);

        Carbon::setTestNow(Carbon::create(2018, 1, 2));
        $middle = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Middle',
            'listed' => true,
            'last_updated_at' => Carbon::create(2018, 1, 2),
        ]);

        Carbon::setTestNow(Carbon::create(2018, 1, 3));
        $newest = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Newest',
            'listed' => true,
            'last_updated_at' => Carbon::create(2018, 1, 3),
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $oldest->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts");

        $response->assertStatus(200);
        $response->assertJsonCount(3, 'data');
        // Should be sorted by last_updated_at desc (newest first)
        $response->assertJsonPath('data.0.first_name', 'Newest');
        $response->assertJsonPath('data.1.first_name', 'Middle');
        $response->assertJsonPath('data.2.first_name', 'Oldest');
    }

    /** @test */
    public function it_combines_sorting_with_favorite_filter(): void
    {
        $user = $this->createUser(['read']);
        $user->name_order = '%first_name% %last_name%';
        $user->contact_sort_order = User::CONTACT_SORT_ORDER_ASC;
        $user->save();

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        // Create favorite contacts
        $charlie = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Charlie',
            'last_name' => 'Favorite',
            'is_favorite' => true,
            'listed' => true,
        ]);

        $alice = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Alice',
            'last_name' => 'Favorite',
            'is_favorite' => true,
            'listed' => true,
        ]);

        // Create non-favorite contact (should not appear)
        Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Bob',
            'last_name' => 'Regular',
            'is_favorite' => false,
            'listed' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $alice->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts?favorite=1");

        $response->assertStatus(200);
        $response->assertJsonCount(2, 'data');
        // Should be sorted Alice, Charlie (favorites only, ascending)
        $response->assertJsonPath('data.0.first_name', 'Alice');
        $response->assertJsonPath('data.1.first_name', 'Charlie');
    }

    /** @test */
    public function it_combines_sorting_with_pagination(): void
    {
        $user = $this->createUser(['read']);
        $user->name_order = '%first_name% %last_name%';
        $user->contact_sort_order = User::CONTACT_SORT_ORDER_ASC;
        $user->save();

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        // Create 15 contacts with alphabetical names
        $contacts = collect();
        foreach (range('A', 'O') as $letter) {
            $contact = Contact::factory()->create([
                'vault_id' => $vault->id,
                'first_name' => $letter.'Person',
                'listed' => true,
            ]);
            $contacts->push($contact);
        }

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $contacts->first()->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts?limit=5");

        $response->assertStatus(200);
        $response->assertJsonCount(5, 'data');
        // First page should have APerson, BPerson, CPerson, DPerson, EPerson
        $response->assertJsonPath('data.0.first_name', 'APerson');
        $response->assertJsonPath('data.4.first_name', 'EPerson');
        $this->assertEquals(5, $response->json('meta.per_page'));
        $this->assertEquals(15, $response->json('meta.total'));
    }

    /** @test */
    public function it_gets_contact_statistics(): void
    {
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        // Create 10 listed contacts without notes
        Contact::factory()->count(10)->create([
            'vault_id' => $vault->id,
            'listed' => true,
            'is_favorite' => false,
            'personal_note' => null,
        ]);

        // Create 5 favorite contacts (listed) without notes
        Contact::factory()->count(5)->create([
            'vault_id' => $vault->id,
            'listed' => true,
            'is_favorite' => true,
            'personal_note' => null,
        ]);

        // Create 3 contacts with notes (listed)
        Contact::factory()->count(3)->create([
            'vault_id' => $vault->id,
            'listed' => true,
            'is_favorite' => false,
            'personal_note' => 'Some personal note',
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => Contact::where('vault_id', $vault->id)->first()->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts/stats");

        $response->assertStatus(200);
        $response->assertJson([
            'data' => [
                'total_contacts' => 18,
                'favorite_contacts' => 5,
                'contacts_with_notes' => 3,
            ],
        ]);
    }

    /** @test */
    public function it_returns_zero_counts_when_vault_has_no_contacts(): void
    {
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $contact->id,
        ]);

        // Delete the contact
        $contact->delete();

        $response = $this->get("/api/vaults/{$vault->id}/contacts/stats");

        $response->assertStatus(200);
        $response->assertJson([
            'data' => [
                'total_contacts' => 0,
                'favorite_contacts' => 0,
                'contacts_with_notes' => 0,
            ],
        ]);
    }

    /** @test */
    public function it_only_counts_favorite_contacts_that_are_listed(): void
    {
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        // Create 7 listed favorites
        Contact::factory()->count(7)->create([
            'vault_id' => $vault->id,
            'listed' => true,
            'is_favorite' => true,
        ]);

        // Create 4 archived favorites (should not be counted)
        Contact::factory()->count(4)->create([
            'vault_id' => $vault->id,
            'listed' => false,
            'is_favorite' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => Contact::where('vault_id', $vault->id)->first()->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts/stats");

        $response->assertStatus(200);
        $response->assertJson([
            'data' => [
                'total_contacts' => 7, // Only listed contacts
                'favorite_contacts' => 7, // Only listed favorites
                'contacts_with_notes' => 0, // None have notes
            ],
        ]);
    }

    /** @test */
    public function it_only_counts_contacts_from_specified_vault_in_stats(): void
    {
        $user = $this->createUser(['read']);

        // Create vault 1 with contacts
        $vault1 = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        Contact::factory()->count(12)->create([
            'vault_id' => $vault1->id,
            'listed' => true,
        ]);

        // Create vault 2 with contacts
        $vault2 = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        Contact::factory()->count(8)->create([
            'vault_id' => $vault2->id,
            'listed' => true,
        ]);

        $vault1->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => Contact::where('vault_id', $vault1->id)->first()->id,
        ]);

        // Get statistics for vault1
        $response = $this->get("/api/vaults/{$vault1->id}/contacts/stats");

        $response->assertStatus(200);
        $response->assertJson([
            'data' => [
                'total_contacts' => 12,
            ],
        ]);

        // Should only show vault1's contacts, not vault2's
        $this->assertNotEquals(20, $response->json('data.total_contacts'));
    }

    /** @test */
    public function stats_returns_404_when_vault_does_not_exist(): void
    {
        $this->createUser(['read']);

        $uuid = (string) Str::orderedUuid();

        $this->expectException(ModelNotFoundException::class);
        $response = $this->get("/api/vaults/$uuid/contacts/stats");

        $this->expectNotFound($response);
    }

    /** @test */
    public function stats_returns_403_when_vault_does_not_belong_to_account(): void
    {
        $this->createUser(['read']);

        // Create vault for different account
        $otherVault = Vault::factory()->create();

        $response = $this->get("/api/vaults/{$otherVault->id}/contacts/stats");

        $response->assertForbidden();
    }

    /** @test */
    public function stats_requires_read_permission(): void
    {
        $user = $this->createUser([]);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $contact->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts/stats");

        $response->assertStatus(403);
    }

    /** @test */
    public function stats_requires_user_to_be_vault_member(): void
    {
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        Contact::factory()->create([
            'vault_id' => $vault->id,
        ]);

        // User is not attached to the vault

        $response = $this->get("/api/vaults/{$vault->id}/contacts/stats");

        $response->assertForbidden();
    }

    /** @test */
    public function stats_calculates_with_mixed_contact_types(): void
    {
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        // Create 25 listed non-favorite contacts without notes
        Contact::factory()->count(25)->create([
            'vault_id' => $vault->id,
            'listed' => true,
            'is_favorite' => false,
            'personal_note' => null,
        ]);

        // Create 10 listed favorite contacts without notes
        Contact::factory()->count(10)->create([
            'vault_id' => $vault->id,
            'listed' => true,
            'is_favorite' => true,
            'personal_note' => null,
        ]);

        // Create 5 listed contacts with notes (not favorites)
        Contact::factory()->count(5)->create([
            'vault_id' => $vault->id,
            'listed' => true,
            'is_favorite' => false,
            'personal_note' => 'Has a note',
        ]);

        // Create 3 listed favorite contacts with notes
        Contact::factory()->count(3)->create([
            'vault_id' => $vault->id,
            'listed' => true,
            'is_favorite' => true,
            'personal_note' => 'Favorite with note',
        ]);

        // Create 2 archived contacts (should not be counted)
        Contact::factory()->count(2)->create([
            'vault_id' => $vault->id,
            'listed' => false,
            'is_favorite' => false,
            'personal_note' => 'Archived note',
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => Contact::where('vault_id', $vault->id)->first()->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts/stats");

        $response->assertStatus(200);
        $response->assertJson([
            'data' => [
                'total_contacts' => 43, // Only listed: 25 + 10 + 5 + 3
                'favorite_contacts' => 13, // 10 + 3 listed favorites
                'contacts_with_notes' => 8, // 5 + 3 listed with notes
            ],
        ]);
    }

    /** @test */
    public function stats_returns_consistent_json_structure(): void
    {
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $contact->id,
        ]);

        $response = $this->get("/api/vaults/{$vault->id}/contacts/stats");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'total_contacts',
                'favorite_contacts',
                'contacts_with_notes',
            ],
        ]);

        // Verify all values are integers
        $data = $response->json('data');
        $this->assertIsInt($data['total_contacts']);
        $this->assertIsInt($data['favorite_contacts']);
        $this->assertIsInt($data['contacts_with_notes']);
    }
}
