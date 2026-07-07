<?php

namespace App\Domains\Contact\ManageContact\Services;

use App\Services\BaseService;

class GetContactStatistics extends BaseService
{
    /**
     * Get the validation rules that apply to the service.
     */
    public function rules(): array
    {
        return [
            'account_id' => 'required|uuid|exists:accounts,id',
            'vault_id' => 'required|uuid|exists:vaults,id',
            'author_id' => 'required|uuid|exists:users,id',
        ];
    }

    /**
     * Get the permissions that apply to the service.
     */
    public function permissions(): array
    {
        return [
            'author_must_belong_to_account',
            'vault_must_belong_to_account',
            'author_must_be_in_vault',
        ];
    }

    /**
     * Get contact statistics for a vault.
     */
    public function execute(array $data): array
    {
        $this->validateRules($data);

        return [
            'total_contacts' => $this->getTotalContacts(),
            'favorite_contacts' => $this->getFavoriteContacts(),
            'contacts_with_notes' => $this->getContactsWithNotes(),
        ];
    }

    /**
     * Get total contacts count (listed only).
     */
    private function getTotalContacts(): int
    {
        return $this->vault->contacts()
            ->where('listed', true)
            ->count();
    }

    /**
     * Get favorite contacts count (listed only).
     */
    private function getFavoriteContacts(): int
    {
        return $this->vault->contacts()
            ->where('is_favorite', true)
            ->where('listed', true)
            ->count();
    }

    /**
     * Get contacts with notes count (listed only).
     */
    private function getContactsWithNotes(): int
    {
        return $this->vault->contacts()
            ->where('listed', true)
            ->whereNotNull('personal_note')
            ->where('personal_note', '!=', '')
            ->count();
    }
}
