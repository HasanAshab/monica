<?php

namespace Tests\Unit\Domains\Contact\ManageContact\Services;

use App\Domains\Contact\ManageContact\Services\GetContactStatistics;
use App\Models\Contact;
use App\Models\User;
use App\Models\Vault;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GetContactStatisticsTest extends TestCase
{
    use DatabaseTransactions;

    /** @test */
    public function it_gets_contact_statistics(): void
    {
        $user = User::factory()->create();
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

        $statistics = (new GetContactStatistics)->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
        ]);

        $this->assertEquals(18, $statistics['total_contacts']);
        $this->assertEquals(5, $statistics['favorite_contacts']);
        $this->assertEquals(3, $statistics['contacts_with_notes']);
    }

    /** @test */
    public function it_returns_zero_counts_when_vault_has_no_contacts(): void
    {
        $user = User::factory()->create();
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

        // Delete the contact to leave vault empty
        $contact->delete();

        $statistics = (new GetContactStatistics)->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
        ]);

        $this->assertEquals(0, $statistics['total_contacts']);
        $this->assertEquals(0, $statistics['favorite_contacts']);
        $this->assertEquals(0, $statistics['contacts_with_notes']);
    }

    /** @test */
    public function it_only_counts_favorite_contacts_that_are_listed(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        // Create 5 listed favorites
        Contact::factory()->count(5)->create([
            'vault_id' => $vault->id,
            'listed' => true,
            'is_favorite' => true,
        ]);

        // Create 3 archived favorites (should not be counted)
        Contact::factory()->count(3)->create([
            'vault_id' => $vault->id,
            'listed' => false,
            'is_favorite' => true,
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => Contact::where('vault_id', $vault->id)->first()->id,
        ]);

        $statistics = (new GetContactStatistics)->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
        ]);

        $this->assertEquals(5, $statistics['total_contacts']); // Only listed contacts
        $this->assertEquals(5, $statistics['favorite_contacts']); // Only listed favorites
        $this->assertEquals(0, $statistics['contacts_with_notes']); // None have notes
    }

    /** @test */
    public function it_validates_required_account_id(): void
    {
        $this->expectException(ValidationException::class);

        $user = User::factory()->create();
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

        (new GetContactStatistics)->execute([
            'vault_id' => $vault->id,
            'author_id' => $user->id,
        ]);
    }

    /** @test */
    public function it_validates_required_vault_id(): void
    {
        $this->expectException(ValidationException::class);

        $user = User::factory()->create();

        (new GetContactStatistics)->execute([
            'account_id' => $user->account_id,
            'author_id' => $user->id,
        ]);
    }

    /** @test */
    public function it_validates_required_author_id(): void
    {
        $this->expectException(ValidationException::class);

        $user = User::factory()->create();
        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        (new GetContactStatistics)->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
        ]);
    }

    /** @test */
    public function it_validates_vault_belongs_to_account(): void
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        $user = User::factory()->create();
        $otherVault = Vault::factory()->create(); // Different account

        (new GetContactStatistics)->execute([
            'account_id' => $user->account_id,
            'vault_id' => $otherVault->id,
            'author_id' => $user->id,
        ]);
    }

    /** @test */
    public function it_validates_author_must_be_vault_member(): void
    {
        $this->expectException(\App\Exceptions\NotEnoughPermissionException::class);

        $user = User::factory()->create();
        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        // User is not attached to the vault

        (new GetContactStatistics)->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
        ]);
    }

    /** @test */
    public function it_only_counts_contacts_from_specified_vault(): void
    {
        $user = User::factory()->create();

        // Create vault 1 with contacts
        $vault1 = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        Contact::factory()->count(10)->create([
            'vault_id' => $vault1->id,
            'listed' => true,
        ]);

        // Create vault 2 with contacts
        $vault2 = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        Contact::factory()->count(5)->create([
            'vault_id' => $vault2->id,
            'listed' => true,
        ]);

        $vault1->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => Contact::where('vault_id', $vault1->id)->first()->id,
        ]);

        // Get statistics for vault1
        $statistics = (new GetContactStatistics)->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault1->id,
            'author_id' => $user->id,
        ]);

        // Should only count vault1's 10 contacts, not vault2's 5
        $this->assertEquals(10, $statistics['total_contacts']);
    }

    /** @test */
    public function it_calculates_all_statistics_with_mixed_contact_types(): void
    {
        $user = User::factory()->create();
        $vault = Vault::factory()->create([
            'account_id' => $user->account_id,
        ]);

        // Create 20 listed non-favorite contacts without notes
        Contact::factory()->count(20)->create([
            'vault_id' => $vault->id,
            'listed' => true,
            'is_favorite' => false,
            'personal_note' => null,
        ]);

        // Create 8 listed favorite contacts without notes
        Contact::factory()->count(8)->create([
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

        // Create 2 listed favorite contacts with notes
        Contact::factory()->count(2)->create([
            'vault_id' => $vault->id,
            'listed' => true,
            'is_favorite' => true,
            'personal_note' => 'Favorite with note',
        ]);

        // Create 3 archived contacts (should not be counted in total)
        Contact::factory()->count(3)->create([
            'vault_id' => $vault->id,
            'listed' => false,
            'is_favorite' => false,
            'personal_note' => 'Archived note',
        ]);

        $vault->users()->attach($user->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => Contact::where('vault_id', $vault->id)->first()->id,
        ]);

        $statistics = (new GetContactStatistics)->execute([
            'account_id' => $user->account_id,
            'vault_id' => $vault->id,
            'author_id' => $user->id,
        ]);

        $this->assertEquals(35, $statistics['total_contacts']); // Only listed: 20 + 8 + 5 + 2
        $this->assertEquals(10, $statistics['favorite_contacts']); // 8 + 2 listed favorites
        $this->assertEquals(7, $statistics['contacts_with_notes']); // 5 + 2 listed with notes
    }
}
