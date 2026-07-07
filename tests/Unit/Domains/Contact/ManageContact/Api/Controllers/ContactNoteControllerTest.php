<?php

namespace Tests\Unit\Domains\Contact\ManageContact\Api\Controllers;

use App\Models\Contact;
use App\Models\ContactFeedItem;
use App\Models\Vault;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\ApiTestCase;

class ContactNoteControllerTest extends ApiTestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_updates_contact_note(): void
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
            'personal_note' => null,
            'listed' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_EDIT,
            'contact_id' => $contact->id,
        ]);

        $response = $this->put("/api/vaults/{$vault->id}/contacts/{$contact->id}/note", [
            'personal_note' => 'This is a test note',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.id', $contact->id);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'personal_note' => 'This is a test note',
            'last_updated_at' => '2018-01-01 00:00:00',
        ]);

        $this->assertDatabaseHas('contact_feed_items', [
            'contact_id' => $contact->id,
            'author_id' => $user->id,
            'action' => ContactFeedItem::ACTION_CONTACT_INFORMATION_UPDATED,
        ]);
    }

    /** @test */
    public function it_updates_existing_note(): void
    {
        $user = $this->createUser(['write']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'personal_note' => 'Old note',
            'listed' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_EDIT,
            'contact_id' => $contact->id,
        ]);

        $response = $this->put("/api/vaults/{$vault->id}/contacts/{$contact->id}/note", [
            'personal_note' => 'Updated note',
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'personal_note' => 'Updated note',
        ]);
    }

    /** @test */
    public function it_clears_note_with_null_value(): void
    {
        $user = $this->createUser(['write']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'personal_note' => 'Some note',
            'listed' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_EDIT,
            'contact_id' => $contact->id,
        ]);

        $response = $this->put("/api/vaults/{$vault->id}/contacts/{$contact->id}/note", [
            'personal_note' => null,
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'personal_note' => null,
        ]);
    }

    /** @test */
    public function it_clears_note_with_empty_string(): void
    {
        $user = $this->createUser(['write']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'personal_note' => 'Some note',
            'listed' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_EDIT,
            'contact_id' => $contact->id,
        ]);

        $response = $this->put("/api/vaults/{$vault->id}/contacts/{$contact->id}/note", [
            'personal_note' => '',
        ]);

        $response->assertStatus(200);

        // Empty strings are converted to null by Laravel
        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'personal_note' => null,
        ]);
    }

    /** @test */
    public function it_accepts_multiline_notes(): void
    {
        $user = $this->createUser(['write']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'listed' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_EDIT,
            'contact_id' => $contact->id,
        ]);

        $multilineNote = "Line 1\nLine 2\nLine 3";

        $response = $this->put("/api/vaults/{$vault->id}/contacts/{$contact->id}/note", [
            'personal_note' => $multilineNote,
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'personal_note' => $multilineNote,
        ]);
    }

    /** @test */
    public function it_requires_write_permission_to_update_note(): void
    {
        $user = $this->createUser(['read']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'personal_note' => 'Original note',
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $contact->id,
        ]);

        $response = $this->put("/api/vaults/{$vault->id}/contacts/{$contact->id}/note", [
            'personal_note' => 'New note',
        ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function it_returns_403_when_vault_does_not_belong_to_account(): void
    {
        $user = $this->createUser(['write']);

        // Create vault for different account
        $otherVault = Vault::factory()->create();

        $contact = Contact::factory()->create([
            'vault_id' => $otherVault->id,
        ]);

        $response = $this->put("/api/vaults/{$otherVault->id}/contacts/{$contact->id}/note", [
            'personal_note' => 'New note',
        ]);

        $response->assertForbidden();
    }

    /** @test */
    public function it_returns_403_when_contact_does_not_belong_to_vault(): void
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

        $response = $this->put("/api/vaults/{$vault->id}/contacts/{$contact->id}/note", [
            'personal_note' => 'New note',
        ]);

        $response->assertForbidden();
    }

    /** @test */
    public function it_returns_403_when_contact_does_not_exist(): void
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

        $response = $this->put("/api/vaults/{$vault->id}/contacts/$uuid/note", [
            'personal_note' => 'New note',
        ]);

        $response->assertForbidden();
    }

    /** @test */
    public function it_validates_note_max_length(): void
    {
        $user = $this->createUser(['write']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'listed' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_EDIT,
            'contact_id' => $contact->id,
        ]);

        // Create a note that exceeds 65535 characters
        $longNote = str_repeat('a', 65536);

        $response = $this->put("/api/vaults/{$vault->id}/contacts/{$contact->id}/note", [
            'personal_note' => $longNote,
        ]);

        $response->assertStatus(422);
    }

    /** @test */
    public function it_accepts_note_at_max_length(): void
    {
        $user = $this->createUser(['write']);

        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'listed' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_EDIT,
            'contact_id' => $contact->id,
        ]);

        // Create a note exactly at max length
        $maxLengthNote = str_repeat('a', 65535);

        $response = $this->put("/api/vaults/{$vault->id}/contacts/{$contact->id}/note", [
            'personal_note' => $maxLengthNote,
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'personal_note' => $maxLengthNote,
        ]);
    }
}
