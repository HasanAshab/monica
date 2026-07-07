<?php

namespace Tests\Unit\Domains\Contact\ManageContact\Services;

use App\Domains\Contact\ManageContact\Services\ToggleFavoriteContactV2;
use App\Exceptions\NotEnoughPermissionException;
use App\Models\Contact;
use App\Models\ContactFeedItem;
use App\Models\Vault;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ToggleFavoriteContactV2Test extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_marks_a_contact_as_favorite(): void
    {
        Carbon::setTestNow(Carbon::create(2018, 1, 1));

        $regis = $this->createUser();
        $vault = $this->createVault($regis->account);
        $vault = $this->setPermissionInVault($regis, Vault::PERMISSION_EDIT, $vault);
        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => false,
        ]);

        $request = [
            'account_id' => $regis->account->id,
            'vault_id' => $vault->id,
            'author_id' => $regis->id,
            'contact_id' => $contact->id,
            'is_favorite' => true,
        ];

        $contact = (new ToggleFavoriteContactV2)->execute($request);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'is_favorite' => true,
            'last_updated_at' => '2018-01-01 00:00:00',
        ]);

        $this->assertDatabaseHas('contact_feed_items', [
            'contact_id' => $contact->id,
            'author_id' => $regis->id,
            'action' => ContactFeedItem::ACTION_FAVORITED_CONTACT,
        ]);

        $this->assertInstanceOf(Contact::class, $contact);
        $this->assertTrue($contact->is_favorite);
    }

    /** @test */
    public function it_removes_favorite_from_a_contact(): void
    {
        Carbon::setTestNow(Carbon::create(2018, 1, 1));

        $regis = $this->createUser();
        $vault = $this->createVault($regis->account);
        $vault = $this->setPermissionInVault($regis, Vault::PERMISSION_EDIT, $vault);
        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => true,
        ]);

        $request = [
            'account_id' => $regis->account->id,
            'vault_id' => $vault->id,
            'author_id' => $regis->id,
            'contact_id' => $contact->id,
            'is_favorite' => false,
        ];

        $contact = (new ToggleFavoriteContactV2)->execute($request);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'is_favorite' => false,
            'last_updated_at' => '2018-01-01 00:00:00',
        ]);

        $this->assertDatabaseHas('contact_feed_items', [
            'contact_id' => $contact->id,
            'author_id' => $regis->id,
            'action' => ContactFeedItem::ACTION_UNFAVORITED_CONTACT,
        ]);

        $this->assertInstanceOf(Contact::class, $contact);
        $this->assertFalse($contact->is_favorite);
    }

    /** @test */
    public function it_toggles_favorite_status_from_false_to_true(): void
    {
        Carbon::setTestNow(Carbon::create(2018, 1, 1));

        $regis = $this->createUser();
        $vault = $this->createVault($regis->account);
        $vault = $this->setPermissionInVault($regis, Vault::PERMISSION_EDIT, $vault);
        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => false,
        ]);

        $request = [
            'account_id' => $regis->account->id,
            'vault_id' => $vault->id,
            'author_id' => $regis->id,
            'contact_id' => $contact->id,
            // is_favorite not provided, so it should toggle
        ];

        $contact = (new ToggleFavoriteContactV2)->execute($request);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'is_favorite' => true,
        ]);

        $this->assertDatabaseHas('contact_feed_items', [
            'contact_id' => $contact->id,
            'author_id' => $regis->id,
            'action' => ContactFeedItem::ACTION_FAVORITED_CONTACT,
        ]);
    }

    /** @test */
    public function it_toggles_favorite_status_from_true_to_false(): void
    {
        Carbon::setTestNow(Carbon::create(2018, 1, 1));

        $regis = $this->createUser();
        $vault = $this->createVault($regis->account);
        $vault = $this->setPermissionInVault($regis, Vault::PERMISSION_EDIT, $vault);
        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => true,
        ]);

        $request = [
            'account_id' => $regis->account->id,
            'vault_id' => $vault->id,
            'author_id' => $regis->id,
            'contact_id' => $contact->id,
            // is_favorite not provided, so it should toggle
        ];

        $contact = (new ToggleFavoriteContactV2)->execute($request);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'is_favorite' => false,
        ]);

        $this->assertDatabaseHas('contact_feed_items', [
            'contact_id' => $contact->id,
            'author_id' => $regis->id,
            'action' => ContactFeedItem::ACTION_UNFAVORITED_CONTACT,
        ]);
    }

    /** @test */
    public function it_does_not_update_when_favorite_status_is_already_set(): void
    {
        $regis = $this->createUser();
        $vault = $this->createVault($regis->account);
        $vault = $this->setPermissionInVault($regis, Vault::PERMISSION_EDIT, $vault);
        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => true,
        ]);

        $originalUpdatedAt = $contact->last_updated_at;

        $request = [
            'account_id' => $regis->account->id,
            'vault_id' => $vault->id,
            'author_id' => $regis->id,
            'contact_id' => $contact->id,
            'is_favorite' => true, // Already true
        ];

        $contact = (new ToggleFavoriteContactV2)->execute($request);

        $this->assertTrue($contact->is_favorite);
        $this->assertEquals($originalUpdatedAt, $contact->last_updated_at);

        // Should not create a feed item
        $this->assertEquals(0, ContactFeedItem::where('contact_id', $contact->id)->count());
    }

    /** @test */
    public function it_does_not_update_when_unfavorited_status_is_already_set(): void
    {
        $regis = $this->createUser();
        $vault = $this->createVault($regis->account);
        $vault = $this->setPermissionInVault($regis, Vault::PERMISSION_EDIT, $vault);
        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => false,
        ]);

        $originalUpdatedAt = $contact->last_updated_at;

        $request = [
            'account_id' => $regis->account->id,
            'vault_id' => $vault->id,
            'author_id' => $regis->id,
            'contact_id' => $contact->id,
            'is_favorite' => false, // Already false
        ];

        $contact = (new ToggleFavoriteContactV2)->execute($request);

        $this->assertFalse($contact->is_favorite);
        $this->assertEquals($originalUpdatedAt, $contact->last_updated_at);

        // Should not create a feed item
        $this->assertEquals(0, ContactFeedItem::where('contact_id', $contact->id)->count());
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
            'is_favorite' => false,
            'last_updated_at' => Carbon::create(2017, 1, 1),
        ]);

        $request = [
            'account_id' => $regis->account->id,
            'vault_id' => $vault->id,
            'author_id' => $regis->id,
            'contact_id' => $contact->id,
            'is_favorite' => true,
        ];

        $contact = (new ToggleFavoriteContactV2)->execute($request);

        $this->assertEquals('2018-01-01 00:00:00', $contact->last_updated_at->format('Y-m-d H:i:s'));
    }

    /** @test */
    public function it_fails_if_wrong_parameters_are_given(): void
    {
        $request = [
            'title' => 'Ross',
        ];

        $this->expectException(ValidationException::class);
        (new ToggleFavoriteContactV2)->execute($request);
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
            'is_favorite' => true,
        ];

        (new ToggleFavoriteContactV2)->execute($request);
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
            'is_favorite' => true,
        ];

        (new ToggleFavoriteContactV2)->execute($request);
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
            'is_favorite' => true,
        ];

        (new ToggleFavoriteContactV2)->execute($request);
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
            'is_favorite' => true,
        ];

        (new ToggleFavoriteContactV2)->execute($request);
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
            'contact_id' => '00000000-0000-0000-0000-000000000000', // Valid UUID format but doesn't exist
            'is_favorite' => true,
        ];

        (new ToggleFavoriteContactV2)->execute($request);
    }
}
