<?php

namespace App\Domains\Contact\ManageContact\Api\Controllers;

use App\Domains\Contact\ManageContact\Services\UpdateContactView;
use App\Http\Controllers\ApiController;
use App\Http\Resources\ContactResource;
use App\Models\Contact;
use App\Models\User;
use App\Models\Vault;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Knuckles\Scribe\Attributes\{QueryParam,ResponseFromApiResource};

/**
 * @group Contact management
 *
 * @subgroup Contacts
 */
class ContactController extends ApiController
{
    public function __construct()
    {
        $this->middleware('abilities:read');
        parent::__construct();
    }

    /**
     * List all contacts.
     *
     * Get all the contacts in a vault.
     */
    #[QueryParam('limit', 'int', description: 'A limit on the number of objects to be returned. Limit can range between 1 and 100, and the default is 10.', required: false, example: 10)]
    #[QueryParam('search', 'string', description: 'Search contacts by name.', required: false, example: 'john')]
    #[QueryParam('favorite', 'int', description: 'Filter by favorite contacts (1 for favorites only).', required: false, example: 1)]
    #[ResponseFromApiResource(ContactResource::class, Contact::class, collection: true)]
    public function index(Request $request, Vault $vault)
    {
        // Use Scout search if search parameter is provided
        if ($request->has('search') && $request->input('search')) {
            $query = Contact::search($request->input('search'))
                ->where('vault_id', $vault->id)
                ->where('listed', 1);

            if ($request->has('favorite') && $request->input('favorite') == 1) {
                $query->where('is_favorite', true);
            }

            $contacts = $query->paginate($this->getLimitPerPage());
        } else {
            // without search
            $query = $vault->contacts()->where('listed', true);

            if ($request->has('favorite') && $request->input('favorite') == 1) {
                $query->where('is_favorite', true);
            }

            // Apply sorting based on user preferences
            $column_to_order = preg_replace('/^%([a-z_]+)%.*$/', '$1', Auth::user()->name_order);

            switch (Auth::user()->contact_sort_order) {
                case User::CONTACT_SORT_ORDER_ASC:
                    $query = $query->orderBy($column_to_order, 'asc');
                    break;
                case User::CONTACT_SORT_ORDER_DESC:
                    $query = $query->orderBy($column_to_order, 'desc');
                    break;
                default:
                    $query = $query->orderBy('last_updated_at', 'desc');
                    break;
            }

            $contacts = $query->paginate($this->getLimitPerPage());
        }

        return ContactResource::collection($contacts);
    }

    /**
     * Retrieve a contact.
     *
     * Get a specific contact object.
     */
    #[ResponseFromApiResource(ContactResource::class, Contact::class)]
    public function show(Vault $vault, Contact $contact)
    {
        (new UpdateContactView)->execute([
            'account_id' => Auth::user()->account_id,
            'vault_id' => $vault->id,
            'author_id' => Auth::id(),
            'contact_id' => $contact->id,
        ]);

        return new ContactResource($contact);
    }

    /**
     * List favorite contacts.
     *
     * Get all favorite contacts in a vault.
     */
    #[QueryParam('limit', 'int', description: 'A limit on the number of objects to be returned. Limit can range between 1 and 100, and the default is 10.', required: false, example: 10)]
    #[ResponseFromApiResource(ContactResource::class, Contact::class, collection: true)]
    public function favorites(Vault $vault)
    {
        $contacts = $vault->contacts()
            ->where('listed', true)
            ->where('is_favorite', true)
            ->paginate($this->getLimitPerPage());

        return ContactResource::collection($contacts);
    }
}
