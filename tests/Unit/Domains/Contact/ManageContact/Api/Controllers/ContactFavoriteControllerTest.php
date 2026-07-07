<?php

namespace Tests\Unit\Domains\Contact\ManageContact\Api\Controllers;

use App\Models\Contact;
use App\Models\Vault;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\ApiTestCase;

class ContactFavoriteControllerTest extends ApiTestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_marks_a_contact_as_favorite(): void
    {
        Carbon::setTestNow(Carbon::create(2018, 1, 1));
        $user = $this->createUser(['write']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'John',
            'last_name' => 'Doe',
            'is_favorite' => false,
            'listed' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_EDIT,
            'contact_id' => $contact->id,
        ]);

        $response = $this->post("/api/vaults/{$vault->id}/contacts/{$contact->id}/favorite");

        $response->assertStatus(200);
        $response->assertJsonPath('data.id', $contact->id);
        $response->assertJsonPath('data.is_favorite', true);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'is_favorite' => true,
        ]);
    }

    /** @test */
    public function it_marks_already_favorite_contact_as_favorite_idempotently(): void
    {
        $user = $this->createUser(['write']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => true,
            'listed' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_EDIT,
            'contact_id' => $contact->id,
        ]);

        $response = $this->post("/api/vaults/{$vault->id}/contacts/{$contact->id}/favorite");

        $response->assertStatus(200);
        $response->assertJsonPath('data.is_favorite', true);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'is_favorite' => true,
        ]);
    }

    /** @test */
    public function it_requires_write_permission_to_mark_as_favorite(): void
    {
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => false,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $contact->id,
        ]);

        $response = $this->post("/api/vaults/{$vault->id}/contacts/{$contact->id}/favorite");

        $response->assertStatus(403);
    }

    /** @test */
    public function it_returns_403_when_vault_does_not_belong_to_account_for_store(): void
    {
        $user = $this->createUser(['write']);

        // Create vault for different account
        $otherVault = Vault::factory()->create();

        $contact = Contact::factory()->create([
            'vault_id' => $otherVault->id,
        ]);

        $response = $this->post("/api/vaults/{$otherVault->id}/contacts/{$contact->id}/favorite");

        $response->assertForbidden();
    }

    /** @test */
    public function it_returns_403_when_contact_does_not_belong_to_vault_for_store(): void
    {
        $user = $this->createUser(['write']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        // Create contact in different vault
        $otherVault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $otherVault->id,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_EDIT,
            'contact_id' => $contact->id,
        ]);

        $response = $this->post("/api/vaults/{$vault->id}/contacts/{$contact->id}/favorite");

        $response->assertForbidden();
    }

    /** @test */
    public function it_toggles_favorite_status_from_false_to_true(): void
    {
        Carbon::setTestNow(Carbon::create(2018, 1, 1));
        $user = $this->createUser(['write']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Jane',
            'last_name' => 'Smith',
            'is_favorite' => false,
            'listed' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_EDIT,
            'contact_id' => $contact->id,
        ]);

        $response = $this->patch("/api/vaults/{$vault->id}/contacts/{$contact->id}/favorite");

        $response->assertStatus(200);
        $response->assertJsonPath('data.id', $contact->id);
        $response->assertJsonPath('data.is_favorite', true);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'is_favorite' => true,
        ]);
    }

    /** @test */
    public function it_toggles_favorite_status_from_true_to_false(): void
    {
        $user = $this->createUser(['write']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => true,
            'listed' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_EDIT,
            'contact_id' => $contact->id,
        ]);

        $response = $this->patch("/api/vaults/{$vault->id}/contacts/{$contact->id}/favorite");

        $response->assertStatus(200);
        $response->assertJsonPath('data.is_favorite', false);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'is_favorite' => false,
        ]);
    }

    /** @test */
    public function it_requires_write_permission_to_toggle_favorite(): void
    {
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => false,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $contact->id,
        ]);

        $response = $this->patch("/api/vaults/{$vault->id}/contacts/{$contact->id}/favorite");

        $response->assertStatus(403);
    }

    /** @test */
    public function it_returns_403_when_vault_does_not_belong_to_account_for_update(): void
    {
        $user = $this->createUser(['write']);

        // Create vault for different account
        $otherVault = Vault::factory()->create();

        $contact = Contact::factory()->create([
            'vault_id' => $otherVault->id,
        ]);

        $response = $this->patch("/api/vaults/{$otherVault->id}/contacts/{$contact->id}/favorite");

        $response->assertForbidden();
    }

    /** @test */
    public function it_returns_403_when_contact_does_not_belong_to_vault_for_update(): void
    {
        $user = $this->createUser(['write']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        // Create contact in different vault
        $otherVault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $otherVault->id,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_EDIT,
            'contact_id' => $contact->id,
        ]);

        $response = $this->patch("/api/vaults/{$vault->id}/contacts/{$contact->id}/favorite");

        $response->assertForbidden();
    }

    /** @test */
    public function it_removes_favorite_from_contact(): void
    {
        Carbon::setTestNow(Carbon::create(2018, 1, 1));
        $user = $this->createUser(['write']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'first_name' => 'Bob',
            'last_name' => 'Johnson',
            'is_favorite' => true,
            'listed' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_EDIT,
            'contact_id' => $contact->id,
        ]);

        $response = $this->delete("/api/vaults/{$vault->id}/contacts/{$contact->id}/favorite");

        $response->assertStatus(200);
        $response->assertJsonPath('data.id', $contact->id);
        $response->assertJsonPath('data.is_favorite', false);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'is_favorite' => false,
        ]);
    }

    /** @test */
    public function it_removes_favorite_from_non_favorite_contact_idempotently(): void
    {
        $user = $this->createUser(['write']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => false,
            'listed' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_EDIT,
            'contact_id' => $contact->id,
        ]);

        $response = $this->delete("/api/vaults/{$vault->id}/contacts/{$contact->id}/favorite");

        $response->assertStatus(200);
        $response->assertJsonPath('data.is_favorite', false);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'is_favorite' => false,
        ]);
    }

    /** @test */
    public function it_requires_write_permission_to_remove_favorite(): void
    {
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $contact->id,
        ]);

        $response = $this->delete("/api/vaults/{$vault->id}/contacts/{$contact->id}/favorite");

        $response->assertStatus(403);
    }

    /** @test */
    public function it_returns_403_when_vault_does_not_belong_to_account_for_destroy(): void
    {
        $user = $this->createUser(['write']);

        // Create vault for different account
        $otherVault = Vault::factory()->create();

        $contact = Contact::factory()->create([
            'vault_id' => $otherVault->id,
        ]);

        $response = $this->delete("/api/vaults/{$otherVault->id}/contacts/{$contact->id}/favorite");

        $response->assertForbidden();
    }

    /** @test */
    public function it_returns_403_when_contact_does_not_belong_to_vault_for_destroy(): void
    {
        $user = $this->createUser(['write']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        // Create contact in different vault
        $otherVault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $otherVault->id,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_EDIT,
            'contact_id' => $contact->id,
        ]);

        $response = $this->delete("/api/vaults/{$vault->id}/contacts/{$contact->id}/favorite");

        $response->assertForbidden();
    }

    /** @test */
    public function it_returns_403_when_contact_does_not_exist_for_store(): void
    {
        $user = $this->createUser(['write']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_EDIT,
            'contact_id' => $contact->id,
        ]);

        $uuid = (string) Str::orderedUuid();

        $response = $this->post("/api/vaults/{$vault->id}/contacts/$uuid/favorite");

        $response->assertForbidden();
    }

    /** @test */
    public function it_returns_403_when_contact_does_not_exist_for_update(): void
    {
        $user = $this->createUser(['write']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_EDIT,
            'contact_id' => $contact->id,
        ]);

        $uuid = (string) Str::orderedUuid();

        $response = $this->patch("/api/vaults/{$vault->id}/contacts/$uuid/favorite");

        $response->assertForbidden();
    }

    /** @test */
    public function it_returns_403_when_contact_does_not_exist_for_destroy(): void
    {
        $user = $this->createUser(['write']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_EDIT,
            'contact_id' => $contact->id,
        ]);

        $uuid = (string) Str::orderedUuid();

        $response = $this->delete("/api/vaults/{$vault->id}/contacts/$uuid/favorite");

        $response->assertForbidden();
    }
}
