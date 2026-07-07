<?php

namespace App\Domains\Contact\ManageContact\Services;

use App\Interfaces\ServiceInterface;
use App\Models\Contact;
use App\Models\ContactFeedItem;
use App\Services\BaseService;
use Carbon\Carbon;

class ToggleFavoriteContactV2 extends BaseService implements ServiceInterface
{
    private array $data;

    /**
     * Get the validation rules that apply to the service.
     */
    public function rules(): array
    {
        return [
            'account_id' => 'required|uuid|exists:accounts,id',
            'vault_id' => 'required|uuid|exists:vaults,id',
            'author_id' => 'required|uuid|exists:users,id',
            'contact_id' => 'required|uuid|exists:contacts,id',
            'is_favorite' => 'nullable|boolean',
        ];
    }

    /**
     * Get the permissions that apply to the user calling the service.
     */
    public function permissions(): array
    {
        return [
            'author_must_belong_to_account',
            'vault_must_belong_to_account',
            'contact_must_belong_to_vault',
            'author_must_be_vault_editor',
        ];
    }

    /**
     * Set the favorite status for a contact.
     */
    public function execute(array $data): Contact
    {
        $this->data = $data;
        $this->validate();
        $this->prepare();

        // Don't perform anything if status is not changed
        if (! $this->setContactFavoriteStatus()) {
            return $this->contact;
        }

        $this->updateLastEditedDate();
        $this->saveContact();
        $this->createFeedItem();

        return $this->contact;
    }

    private function validate(): void
    {
        $this->validateRules($this->data);
    }

    private function prepare(): void
    {
        // Toggle if not provided
        $this->data['is_favorite'] ??= ! $this->contact->is_favorite;
    }

    private function setContactFavoriteStatus(): bool
    {
        $status = $this->data['is_favorite'];
        if ($this->contact->is_favorite === $status) {
            return false;
        }

        $this->contact->is_favorite = $status;

        return true;
    }

    private function updateLastEditedDate(): void
    {
        $this->contact->last_updated_at = Carbon::now();
    }

    private function saveContact(): void
    {
        $this->contact->save();
    }

    private function createFeedItem(): void
    {
        $action = $this->data['is_favorite']
            ? ContactFeedItem::ACTION_FAVORITED_CONTACT
            : ContactFeedItem::ACTION_UNFAVORITED_CONTACT;

        ContactFeedItem::create([
            'author_id' => $this->author->id,
            'contact_id' => $this->contact->id,
            'action' => $action,
        ]);
    }
}
