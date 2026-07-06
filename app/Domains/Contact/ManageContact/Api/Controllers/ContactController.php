<?php

namespace App\Domains\Contact\ManageContact\Api\Controllers;

use App\Http\Controllers\ApiController;
use App\Http\Resources\ContactResource;
use App\Models\Contact;
use Illuminate\Http\Request;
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
        $this->middleware('abilities:read')->only(['index', 'show']);
        parent::__construct();
    }

    /**
     * List all contacts.
     *
     * Get all the contacts in a vault.
     */
    #[QueryParam('limit', 'int', description: 'A limit on the number of objects to be returned. Limit can range between 1 and 100, and the default is 10.', required: false, example: 10)]
    #[QueryParam('search', 'string', description: 'Search contacts by name.', required: false, example: 'john')]
    #[ResponseFromApiResource(ContactResource::class, Contact::class, collection: true)]
    public function index(Request $request, string $vaultId)
    {
        $vault = $request->user()->account->vaults()
            ->findOrFail($vaultId);

        // Use Scout search if search parameter is provided
        if ($request->has('search') && $request->input('search')) {
            $query = Contact::search($request->input('search'))
                ->where('vault_id', $vaultId)
                ->where('listed', 1);
        } else {
            // without search
            $query = $vault->contacts()->where('listed', true);
        }

        $contacts = $query->paginate($this->getLimitPerPage());

        return ContactResource::collection($contacts);
    }

    /**
     * Retrieve a contact.
     *
     * Get a specific contact object.
     */
    #[ResponseFromApiResource(ContactResource::class, Contact::class)]
    public function show(Request $request, string $vaultId, string $contactId)
    {
        $vault = $request->user()->account->vaults()->findOrFail($vaultId);
        $contact = $vault->contacts()->findOrFail($contactId);

        return new ContactResource($contact);
    }
}
