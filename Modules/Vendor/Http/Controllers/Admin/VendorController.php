<?php

namespace Modules\Vendor\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Shared\Contracts\PrivateDocumentStore;
use Modules\Shared\Contracts\PublicImageStore;
use Modules\Vendor\Actions\AddVendorByAdmin;
use Modules\Vendor\Actions\DeleteVendor;
use Modules\Vendor\Actions\UpdateVendor;
use Modules\Vendor\Http\Requests\Admin\StoreVendorRequest;
use Modules\Vendor\Http\Requests\Admin\UpdateVendorRequest;
use Modules\Vendor\Models\B2bVendor;
use Modules\Vendor\Models\B2bVendorDocument;
use Modules\Vendor\Repositories\VendorRepository;
use Modules\Vendor\Support\ReviewVersion;
use Modules\Vendor\Support\VendorListFilter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VendorController extends Controller
{
    public function __construct(private readonly PrivateDocumentStore $store) {}

    public function index(Request $request, VendorRepository $vendors): View
    {
        $filter = VendorListFilter::fromQuery($request->query());

        return view('agent::admin.index', ['vendors' => $vendors->paginate($filter), 'filter' => $filter]);
    }

    public function create(): View
    {
        return view('agent::admin.create');
    }

    public function store(StoreVendorRequest $request, AddVendorByAdmin $add): RedirectResponse
    {
        ['vendor' => $vendor, 'mailed' => $mailed] = $add->handle($request->submission());
        $response = redirect()->route('admin.b2b-vendors.show', $vendor);

        return $mailed
            ? $response->with('success', 'Vendor added and approved. A link to set the password has been emailed.')
            : $response->with('success', 'Vendor added and approved.')
                ->with('error', 'The email with the password link could not be sent. Ask the vendor to use "Forgot password" on the login page once email is working.');
    }

    public function show(B2bVendor $b2bVendor, PublicImageStore $images): View
    {
        return view('agent::admin.show', [
            'vendor' => $b2bVendor->load('documents'),
            'logoUrl' => $images->url($b2bVendor->logo_path),
            'reviewedVersion' => ReviewVersion::of($b2bVendor),
        ]);
    }

    public function edit(B2bVendor $b2bVendor): View
    {
        return view('agent::admin.edit', ['vendor' => $b2bVendor->load('documents')]);
    }

    public function update(UpdateVendorRequest $request, B2bVendor $b2bVendor, UpdateVendor $update): RedirectResponse
    {
        $update->handle($b2bVendor, $request->submission());

        return redirect()->route('admin.b2b-vendors.show', $b2bVendor)->with('success', 'Vendor details saved.');
    }

    public function destroy(B2bVendor $b2bVendor, DeleteVendor $delete): RedirectResponse
    {
        $delete->handle($b2bVendor);

        return redirect()->route('admin.b2b-vendors.index')->with('success', 'Vendor deleted.');
    }

    public function document(B2bVendor $b2bVendor, B2bVendorDocument $document): StreamedResponse
    {
        return $this->store->response($document->path, $document->original_name);
    }
}
