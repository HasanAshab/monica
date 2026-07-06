<?php

namespace Tests\Unit\Domains\Contact\ManageContact\Api\Controllers;

use App\Models\Contact;
use App\Models\Vault;
use Carbon\Carbon;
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

        $vault->users()->attach($user->id, ['permission' => Vault::PERMISSION_VIEW]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'John',
            'last_name' => 'Doe',
            'listed' => true,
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

        $vault->users()->attach($user->id, ['permission' => Vault::PERMISSION_VIEW]);

        // Create 15 contacts
        Contact::factory()->count(15)->create([
            'vault_id' => $vault->id,
            'listed' => true,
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

        $vault->users()->attach($user->id, ['permission' => Vault::PERMISSION_VIEW]);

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

        $response = $this->get("/api/vaults/{$vault->id}/contacts");

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $listedContact->id);
    }

    /** @test */
    public function it_only_lists_contacts_from_the_specified_vault(): void
    {
        $user = $this->createUser(['read']);

        $vault1 = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);
        $vault1->users()->attach($user->id, ['permission' => Vault::PERMISSION_VIEW]);

        $vault2 = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);
        $vault2->users()->attach($user->id, ['permission' => Vault::PERMISSION_VIEW]);

        $contactInVault1 = Contact::factory()->create([
            'vault_id' => $vault1->id,
            'listed' => true,
        ]);

        Contact::factory()->create([
            'vault_id' => $vault2->id,
            'listed' => true,
        ]);

        $response = $this->get("/api/vaults/{$vault1->id}/contacts");

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $contactInVault1->id);
    }

    /** @test */
    public function it_returns_404_when_vault_does_not_exist(): void
    {
        $this->createUser(['read']);

        $uuid = (string) Str::orderedUuid();

        $response = $this->get("/api/vaults/$uuid/contacts");

        $this->expectNotFound($response);
    }

    /** @test */
    public function it_returns_404_when_vault_does_not_belong_to_account(): void
    {
        $user = $this->createUser(['read']);

        // Create vault for different account
        $otherVault = Vault::factory()->create();

        $response = $this->get("/api/vaults/{$otherVault->id}/contacts");

        $this->expectNotFound($response);
    }

    /** @test */
    public function it_gets_a_single_contact(): void
    {
        Carbon::setTestNow(Carbon::create(2018, 1, 1));
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $vault->users()->attach($user->id, ['permission' => Vault::PERMISSION_VIEW]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Jane',
            'last_name' => 'Smith',
            'middle_name' => 'Marie',
            'nickname' => 'Janey',
            'maiden_name' => 'Johnson',
            'listed' => true,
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

        $vault->users()->attach($user->id, ['permission' => Vault::PERMISSION_VIEW]);

        $uuid = (string) Str::orderedUuid();

        $response = $this->get("/api/vaults/{$vault->id}/contacts/$uuid");

        $this->expectNotFound($response);
    }

    /** @test */
    public function it_returns_404_when_contact_does_not_belong_to_vault(): void
    {
        $user = $this->createUser(['read']);

        $vault1 = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);
        $vault1->users()->attach($user->id, ['permission' => Vault::PERMISSION_VIEW]);

        $vault2 = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);
        $vault2->users()->attach($user->id, ['permission' => Vault::PERMISSION_VIEW]);

        $contactInVault2 = Contact::factory()->create([
            'vault_id' => $vault2->id,
            'listed' => true,
        ]);

        $response = $this->get("/api/vaults/{$vault1->id}/contacts/{$contactInVault2->id}");

        $this->expectNotFound($response);
    }

    /** @test */
    public function it_can_retrieve_unlisted_contact_by_direct_id(): void
    {
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $vault->users()->attach($user->id, ['permission' => Vault::PERMISSION_VIEW]);

        $unlistedContact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'listed' => false,
        ]);

        // Should not appear in list
        $listResponse = $this->get("/api/vaults/{$vault->id}/contacts");
        $listResponse->assertJsonCount(0, 'data');

        // But should be retrievable directly
        $showResponse = $this->get("/api/vaults/{$vault->id}/contacts/{$unlistedContact->id}");
        $showResponse->assertStatus(200);
        $showResponse->assertJsonPath('data.id', $unlistedContact->id);
    }

    /** @test */
    public function it_requires_read_permission_to_list_contacts(): void
    {
        $user = $this->createUser([]);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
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

        $response = $this->get("/api/vaults/{$vault->id}/contacts/{$contact->id}");

        $response->assertStatus(403);
    }
}
