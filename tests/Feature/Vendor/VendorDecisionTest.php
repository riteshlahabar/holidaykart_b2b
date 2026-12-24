<?php

namespace Tests\Feature\Vendor;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\Vendor\Enums\VendorStatus;
use Modules\Vendor\Mail\VendorApprovedMail;
use Modules\Vendor\Mail\VendorRejectedMail;
use Modules\Vendor\Support\ReviewVersion;
use PHPUnit\Framework\Attributes\DataProvider;

class VendorDecisionTest extends VendorTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->admin());
    }

    public function test_approve_and_reject(): void
    {
        $first = $this->makeAgent(['status' => VendorStatus::Pending]);
        $second = $this->makeAgent(['status' => VendorStatus::Pending]);

        $this->patch(route('admin.b2b-vendors.approve', $first), ['reviewed_version' => ReviewVersion::of($first)])->assertSessionHas('success');
        $this->assertTrue($first->fresh()->canUsePanel());
        $this->assertNotNull($first->fresh()->approved_at);

        $this->patch(route('admin.b2b-vendors.reject', $second))->assertSessionHasErrors('rejection_reason');
        $this->patch(route('admin.b2b-vendors.reject', $second), ['rejection_reason' => 'PAN copy is not clear'])->assertSessionHas('success');
        $this->assertSame(VendorStatus::Rejected, $second->fresh()->status);
        $this->assertSame('PAN copy is not clear', $second->fresh()->rejection_reason);

        Mail::assertSent(VendorApprovedMail::class, 1);
        Mail::assertSent(VendorRejectedMail::class, 1);
    }

    public function test_documents_swapped_during_the_review_are_not_approved(): void
    {
        $vendor = $this->makeAgent(['status' => VendorStatus::Pending]);
        $this->addDocument($vendor);
        $seen = ReviewVersion::of($vendor);
        $this->get(route('admin.b2b-vendors.show', $vendor))->assertSee($seen);

        $vendor->documents()->update(['path' => 'documents/vendor-documents/other.pdf']);

        $this->patch(route('admin.b2b-vendors.approve', $vendor), ['reviewed_version' => $seen])->assertSessionHas('error');
        $this->patch(route('admin.b2b-vendors.approve', $vendor))->assertSessionHas('error');
        $this->assertFalse($vendor->fresh()->isApproved());
    }

    public function test_an_approved_vendor_cannot_be_rejected(): void
    {
        $vendor = $this->makeAgent();

        $this->patch(route('admin.b2b-vendors.reject', $vendor), ['rejection_reason' => 'x'])->assertSessionHas('error');

        $this->assertTrue($vendor->fresh()->isApproved());
    }

    public function test_toggle(): void
    {
        $vendor = $this->makeAgent();

        $this->patch(route('admin.b2b-vendors.toggle', $vendor));
        $this->assertFalse($vendor->fresh()->is_active);
        $this->patch(route('admin.b2b-vendors.toggle', $vendor));
        $this->assertTrue($vendor->fresh()->is_active);
    }

    public function test_an_unused_vendor_is_deleted_with_its_files(): void
    {
        $vendor = $this->makeAgent();
        $document = $this->addDocument($vendor);

        $this->delete(route('admin.b2b-vendors.destroy', $vendor))->assertRedirect(route('admin.b2b-vendors.index'));

        $this->assertModelMissing($vendor);
        $this->assertModelMissing($document);
        Storage::disk('local')->assertMissing($document->path);
    }

    #[DataProvider('recordTables')]
    public function test_a_vendor_with_records_cannot_be_deleted(string $table): void
    {
        $vendor = $this->makeAgent();
        $this->insertRecord($table, $vendor->id);

        $this->delete(route('admin.b2b-vendors.destroy', $vendor))->assertSessionHas('error');

        $this->assertStringContainsString('Switch it off instead', session('error'));
        $this->assertModelExists($vendor);
    }

    public static function recordTables(): array
    {
        return [['bookings'], ['transfer_bookings'], ['inquiries'], ['coupon_usages'], ['payment_sessions'], ['custom_package_saves']];
    }

    public function test_a_mail_failure_is_told_to_admin_and_logged_without_personal_data(): void
    {
        $this->app->forgetInstance('mail.manager');
        Mail::clearResolvedInstance('mail.manager');
        Log::spy();
        $vendor = $this->makeAgent(['status' => VendorStatus::Pending]);

        $this->patch(route('admin.b2b-vendors.approve', $vendor), ['reviewed_version' => ReviewVersion::of($vendor)])->assertSessionHas('success')->assertSessionHas('error');

        $this->assertTrue($vendor->fresh()->isApproved());
        Log::shouldHaveReceived('warning')->once()->withArgs(
            fn (string $text, array $context) => ! str_contains($text.json_encode($context), $vendor->email),
        );
    }

    /** Fills whatever columns the table insists on; only the vendor id matters here. */
    private function insertRecord(string $table, int $vendorId): void
    {
        $row = ['b2b_vendor_id' => $vendorId];

        foreach (Schema::getColumns($table) as $column) {
            if (! $column['nullable'] && $column['default'] === null && ! $column['auto_increment']) {
                $row[$column['name']] = str_contains($column['type_name'], 'date') ? now() : 1;
            }
        }

        // PRAGMA foreign_keys is ignored inside a transaction, so the check is deferred instead.
        DB::statement('PRAGMA defer_foreign_keys = ON');
        DB::table($table)->insert($row);
    }
}
