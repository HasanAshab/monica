<?php

namespace Tests\Unit\Domains\Contact\ManageContact\Services;

use App\Domains\Contact\ManageContact\Services\UpdateContactNote;
use App\Exceptions\NotEnoughPermissionException;
use App\Models\Contact;
use App\Models\ContactFeedItem;
use App\Models\Vault;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UpdateContactNoteTest extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_updates_the_personal_note_of_a_contact(): void
    {
        Carbon::setTestNow(Carbon::create(2018, 1, 1));

        $regis = $this->createUser();
        $vault = $this->createVault($regis->account);
        $vault = $this->setPermissionInVault($regis, Vault::PERMISSION_EDIT, $vault);
        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'personal_note' => 'Old note',
        ]);

        $request = [
            'account_id' => $regis->account->id,
            'vault_id' => $vault->id,
            'author_id' => $regis->id,
            'contact_id' => $contact->id,
            'personal_note' => 'This is my new personal note about John',
        ];

        $contact = (new UpdateContactNote)->execute($request);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'personal_note' => 'This is my new personal note about John',
            'last_updated_at' => '2018-01-01 00:00:00',
        ]);

        $this->assertDatabaseHas('contact_feed_items', [
            'contact_id' => $contact->id,
            'author_id' => $regis->id,
            'action' => ContactFeedItem::ACTION_CONTACT_INFORMATION_UPDATED,
        ]);

        $this->assertInstanceOf(Contact::class, $contact);
        $this->assertEquals('This is my new personal note about John', $contact->personal_note);
    }

    /** @test */
    public function it_sets_personal_note_to_null(): void
    {
        Carbon::setTestNow(Carbon::create(2018, 1, 1));

        $regis = $this->createUser();
        $vault = $this->createVault($regis->account);
        $vault = $this->setPermissionInVault($regis, Vault::PERMISSION_EDIT, $vault);
        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'personal_note' => 'Existing note',
        ]);

        $request = [
            'account_id' => $regis->account->id,
            'vault_id' => $vault->id,
            'author_id' => $regis->id,
            'contact_id' => $contact->id,
            'personal_note' => null,
        ];

        $contact = (new UpdateContactNote)->execute($request);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'personal_note' => null,
            'last_updated_at' => '2018-01-01 00:00:00',
        ]);

        $this->assertNull($contact->personal_note);
    }

    /** @test */
    public function it_sets_personal_note_to_empty_string(): void
    {
        $regis = $this->createUser();
        $vault = $this->createVault($regis->account);
        $vault = $this->setPermissionInVault($regis, Vault::PERMISSION_EDIT, $vault);
        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'personal_note' => 'Existing note',
        ]);

        $request = [
            'account_id' => $regis->account->id,
            'vault_id' => $vault->id,
            'author_id' => $regis->id,
            'contact_id' => $contact->id,
            'personal_note' => '',
        ];

        $contact = (new UpdateContactNote)->execute($request);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'personal_note' => '',
        ]);

        $this->assertEquals('', $contact->personal_note);
    }

    /** @test */
    public function it_updates_personal_note_with_multiline_text(): void
    {
        $regis = $this->createUser();
        $vault = $this->createVault($regis->account);
        $vault = $this->setPermissionInVault($regis, Vault::PERMISSION_EDIT, $vault);
        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
        ]);

        $multilineNote = "First line\nSecond line\nThird line with special chars: @#$%";

        $request = [
            'account_id' => $regis->account->id,
            'vault_id' => $vault->id,
            'author_id' => $regis->id,
            'contact_id' => $contact->id,
            'personal_note' => $multilineNote,
        ];

        $contact = (new UpdateContactNote)->execute($request);

        $this->assertEquals($multilineNote, $contact->personal_note);
    }

    /** @test */
    public function it_updates_last_updated_at_timestamp(): void
    {
        Carbon::setTestNow(Carbon::create(2018, 1, 1));

        $regis = $this->createUser();
        $vault = $this->createVault($regis->account);
        $vault = $this->setPermissionInVault($regis, Vault::PERMISSION_EDIT, $vault);
        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'personal_note' => 'Old note',
            'last_updated_at' => Carbon::create(2017, 1, 1),
        ]);

        $request = [
            'account_id' => $regis->account->id,
            'vault_id' => $vault->id,
            'author_id' => $regis->id,
            'contact_id' => $contact->id,
            'personal_note' => 'Updated note',
        ];

        $contact = (new UpdateContactNote)->execute($request);

        $this->assertEquals('2018-01-01 00:00:00', $contact->last_updated_at->format('Y-m-d H:i:s'));
    }

    /** @test */
    public function it_creates_a_contact_feed_item(): void
    {
        $regis = $this->createUser();
        $vault = $this->createVault($regis->account);
        $vault = $this->setPermissionInVault($regis, Vault::PERMISSION_EDIT, $vault);
        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
        ]);

        $request = [
            'account_id' => $regis->account->id,
            'vault_id' => $vault->id,
            'author_id' => $regis->id,
            'contact_id' => $contact->id,
            'personal_note' => 'New note',
        ];

        (new UpdateContactNote)->execute($request);

        $this->assertDatabaseHas('contact_feed_items', [
            'contact_id' => $contact->id,
            'author_id' => $regis->id,
            'action' => ContactFeedItem::ACTION_CONTACT_INFORMATION_UPDATED,
        ]);

        $feedItem = ContactFeedItem::where('contact_id', $contact->id)->first();
        $this->assertNotNull($feedItem);
        $this->assertEquals($regis->id, $feedItem->author_id);
        $this->assertEquals(ContactFeedItem::ACTION_CONTACT_INFORMATION_UPDATED, $feedItem->action);
    }

    /** @test */
    public function it_fails_if_wrong_parameters_are_given(): void
    {
        $request = [
            'title' => 'Ross',
        ];

        $this->expectException(ValidationException::class);
        (new UpdateContactNote)->execute($request);
    }

    /** @test */
    public function it_fails_if_personal_note_exceeds_maximum_length(): void
    {
        $regis = $this->createUser();
        $vault = $this->createVault($regis->account);
        $vault = $this->setPermissionInVault($regis, Vault::PERMISSION_EDIT, $vault);
        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
        ]);

        $request = [
            'account_id' => $regis->account->id,
            'vault_id' => $vault->id,
            'author_id' => $regis->id,
            'contact_id' => $contact->id,
            'personal_note' => str_repeat('a', 65536), // Exceeds 65535 max
        ];

        $this->expectException(ValidationException::class);
        (new UpdateContactNote)->execute($request);
    }

    /** @test */
    public function it_fails_if_user_doesnt_belong_to_account(): void
    {
        $this->expectException(ModelNotFoundException::class);

        $regis = $this->createUser();
        $account = $this->createAccount();
        $vault = $this->createVault($regis->account);
        $vault = $this->setPermissionInVault($regis, Vault::PERMISSION_EDIT, $vault);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        $request = [
            'account_id' => $account->id,
            'vault_id' => $vault->id,
            'author_id' => $regis->id,
            'contact_id' => $contact->id,
            'personal_note' => 'Note',
        ];

        (new UpdateContactNote)->execute($request);
    }

    /** @test */
    public function it_fails_if_vault_doesnt_belong_to_account(): void
    {
        $this->expectException(ModelNotFoundException::class);

        $regis = $this->createUser();
        $vault = Vault::factory()->create();
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        $request = [
            'account_id' => $regis->account->id,
            'vault_id' => $vault->id,
            'author_id' => $regis->id,
            'contact_id' => $contact->id,
            'personal_note' => 'Note',
        ];

        (new UpdateContactNote)->execute($request);
    }

    /** @test */
    public function it_fails_if_contact_doesnt_belong_to_vault(): void
    {
        $this->expectException(ModelNotFoundException::class);

        $regis = $this->createUser();
        $vault = $this->createVault($regis->account);
        $vault = $this->setPermissionInVault($regis, Vault::PERMISSION_EDIT, $vault);
        $otherVault = Vault::factory()->create();
        $contact = Contact::factory()->create(['vault_id' => $otherVault->id]);

        $request = [
            'account_id' => $regis->account->id,
            'vault_id' => $vault->id,
            'author_id' => $regis->id,
            'contact_id' => $contact->id,
            'personal_note' => 'Note',
        ];

        (new UpdateContactNote)->execute($request);
    }

    /** @test */
    public function it_fails_if_user_doesnt_have_right_permission_in_vault(): void
    {
        $this->expectException(NotEnoughPermissionException::class);

        $regis = $this->createUser();
        $vault = $this->createVault($regis->account);
        $vault = $this->setPermissionInVault($regis, Vault::PERMISSION_VIEW, $vault);
        $contact = Contact::factory()->create(['vault_id' => $vault->id]);

        $request = [
            'account_id' => $regis->account->id,
            'vault_id' => $vault->id,
            'author_id' => $regis->id,
            'contact_id' => $contact->id,
            'personal_note' => 'Note',
        ];

        (new UpdateContactNote)->execute($request);
    }

    /** @test */
    public function it_fails_if_contact_does_not_exist(): void
    {
        $this->expectException(ValidationException::class);

        $regis = $this->createUser();
        $vault = $this->createVault($regis->account);
        $vault = $this->setPermissionInVault($regis, Vault::PERMISSION_EDIT, $vault);

        $request = [
            'account_id' => $regis->account->id,
            'vault_id' => $vault->id,
            'author_id' => $regis->id,
            'contact_id' => '00000000-0000-0000-0000-000000000000', // Valid UUID but doesn't exist
            'personal_note' => 'Note',
        ];

        (new UpdateContactNote)->execute($request);
    }
}
