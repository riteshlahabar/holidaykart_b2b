<?php

namespace Tests\Feature\Admin;

use App\Models\Coupon;
use App\Models\Media;
use App\Models\Setting;
use App\Models\SmtpSetting;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Modules\Booking\Support\TicketLink;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Admin\Concerns\SeedsAdminData;
use Tests\TestCase;

class SettingsAndMediaTest extends TestCase
{
    use RefreshDatabase, SeedsAdminData;

    private string $publicFolder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeRates();
        $this->publicFolder = storage_path('framework/testing/admin-'.bin2hex(random_bytes(6)));
        File::ensureDirectoryExists($this->publicFolder);
        $this->app->usePublicPath($this->publicFolder);
        $this->actingAs($this->superAdmin());
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        // Twice: Windows keeps a folder that still has an open handle from the first pass.
        (new Filesystem)->deleteDirectory($this->publicFolder);
        (new Filesystem)->deleteDirectory($this->publicFolder);
    }

    private function file(string $name, string $content): UploadedFile
    {
        // Laravel's fake files report the type of their name; a real one is checked by its content.
        $path = $this->publicFolder.'/'.bin2hex(random_bytes(4)).'.tmp';
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, test: true);
    }

    private function upload(UploadedFile $file, array $fields = [])
    {
        return $this->post(route('admin.media.store'), ['file' => $file] + $fields);
    }

    public function test_png_and_jpeg_are_stored_under_random_names(): void
    {
        foreach (['a.png' => 'png', 'b.jpg' => 'jpg', 'c.jpeg' => 'jpg'] as $name => $extension) {
            $this->upload(UploadedFile::fake()->image($name), ['folder' => '/packages'])->assertSessionHasNoErrors();

            $media = Media::latest('id')->first();
            $this->assertMatchesRegularExpression("#^uploads/packages/[a-f0-9]{32}\.{$extension}$#", $media->filepath);
            $this->assertFileExists(public_path($media->filepath));
        }
    }

    public static function refusedFiles(): array
    {
        return [
            'webp' => ['a.webp', "RIFF\x24\x00\x00\x00WEBPVP8 \x18\x00\x00\x00"],
            'webp named jpg' => ['a.jpg', "RIFF\x24\x00\x00\x00WEBPVP8 \x18\x00\x00\x00"],
            'gif' => ['a.gif', "GIF89a\x01\x00\x01\x00\x00\x00\x00;"],
            'svg' => ['a.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'],
            'pdf' => ['a.pdf', "%PDF-1.4\n"],
            'php named jpg' => ['shell.jpg', '<?php system($_GET["c"]);'],
            'png named php' => ['shell.php', "\x89PNG\r\n\x1a\n\x00\x00\x00\rIHDR"],
        ];
    }

    #[DataProvider('refusedFiles')]
    public function test_other_files_are_refused(string $name, string $content): void
    {
        $this->upload($this->file($name, $content))->assertSessionHasErrors(['file' => 'Only PNG and JPEG photos are allowed.']);

        $this->assertSame(0, Media::count());
    }

    public function test_folder_cannot_leave_the_uploads_folder(): void
    {
        foreach (['../x', '/a/../../x', 'a\\b', 'a.php'] as $folder) {
            $this->upload(UploadedFile::fake()->image('a.png'), compact('folder'))->assertSessionHasErrors('folder');
        }
    }

    public function test_hero_video_upload_accepts_only_real_videos(): void
    {
        $mp4 = "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom";

        $this->upload($this->file('a.mp4', $mp4))->assertSessionHasErrors('file');
        $this->upload($this->file('a.mp4', '<?php echo 1;'), ['kind' => 'video'])->assertSessionHasErrors('file');
        $this->upload($this->file('a.mp4', $mp4), ['kind' => 'video'])->assertSessionHasNoErrors();
        $this->assertStringEndsWith('.mp4', Media::firstOrFail()->filepath);
    }

    public function test_image_in_use_is_kept_and_a_free_one_is_deleted_with_its_file(): void
    {
        $this->upload(UploadedFile::fake()->image('a.png'));
        $media = Media::firstOrFail();
        $package = $this->package(overrides: ['featured_image' => $media->filepath]);

        $this->delete(route('admin.media.destroy', $media))->assertSessionHas('error');
        $this->assertModelExists($media);

        $package->update(['featured_image' => null]);
        $this->delete(route('admin.media.destroy', $media))->assertSessionHas('success');
        $this->assertFileDoesNotExist(public_path($media->filepath));
    }

    public function test_secrets_are_never_shown_and_an_empty_field_keeps_them(): void
    {
        $secrets = ['whatsapp_api_key' => 'wa-secret-1', 'razorpay_test_secret' => 'rz-test-2', 'razorpay_live_secret' => 'rz-live-3'];
        foreach ($secrets as $key => $value) {
            Setting::set($key, $value);
        }

        $page = $this->get(route('admin.settings.index'))->assertOk()->assertSee('Leave blank to keep existing');
        array_map(fn (string $secret) => $page->assertDontSee($secret), $secrets);

        $this->post(route('admin.settings.update'), array_fill_keys(array_keys($secrets), '') + ['site_name' => 'HK'])->assertSessionHasNoErrors();
        foreach ($secrets as $key => $value) {
            $this->assertSame($value, Setting::get($key));
        }

        $this->post(route('admin.settings.update'), ['razorpay_test_secret' => 'new-secret'])->assertSessionHasNoErrors();
        $this->assertSame('new-secret', Setting::get('razorpay_test_secret'));
    }

    public function test_changing_the_whatsapp_server_needs_the_key_again(): void
    {
        Setting::set('whatsapp_api_key', 'wa-secret-1');
        Setting::set('whatsapp_base_url', 'https://api.example.test');

        $this->post(route('admin.settings.update'), ['whatsapp_base_url' => 'https://other.example.test'])->assertSessionHasErrors('whatsapp_api_key');
        $this->assertSame('https://api.example.test', Setting::get('whatsapp_base_url'));
    }

    public function test_smtp_password_is_hidden_kept_and_nothing_private_is_logged(): void
    {
        Log::spy();
        $form = ['host' => 'smtp.example.test', 'port' => 587, 'username' => 'mailuser', 'encryption' => 'tls', 'from_email' => 'from@example.test', 'from_name' => 'HK'];

        $this->post(route('admin.smtp.update'), $form + ['password' => 'smtp-secret'])->assertRedirect(route('admin.smtp.index'))->assertSessionHasNoErrors();
        $this->post(route('admin.smtp.update'), $form + ['password' => ''])->assertSessionHasNoErrors();
        $this->assertSame('smtp-secret', SmtpSetting::firstOrFail()->password);
        $this->get(route('admin.smtp.index'))->assertDontSee('smtp-secret');
        $this->post(route('admin.smtp.test'), ['test_email' => 'someone@example.test']);

        foreach (['info', 'error', 'warning', 'debug'] as $level) {
            Log::shouldNotHaveReceived($level, fn (...$line) => preg_match('/smtp\.example|mailuser|smtp-secret|someone@|from@/', json_encode($line)) === 1);
        }
    }

    public function test_settings_staff_cannot_change_the_mail_server(): void
    {
        $this->actingAs($this->staff(['settings']))->post(route('admin.smtp.update'), [])->assertForbidden();
    }

    public function test_only_an_admin_changes_the_payment_keys(): void
    {
        Setting::set('razorpay_live_key', 'rzp_live_ours');
        Setting::set('razorpay_enabled', '1');
        $this->actingAs($this->staff(['settings']));

        $this->get(route('admin.settings.index'))->assertOk()->assertDontSee('razorpay-pane');
        $this->post(route('admin.settings.update'), ['site_name' => 'New name', 'razorpay_live_key' => 'rzp_live_theirs'])->assertSessionHasNoErrors();

        $this->assertSame('New name', Setting::get('site_name'));
        $this->assertSame('rzp_live_ours', Setting::get('razorpay_live_key'));
        $this->assertTrue((bool) Setting::get('razorpay_enabled'));
    }

    public function test_coupon_times_are_indian_times(): void
    {
        $this->actingAs($this->superAdmin());
        $this->post(route('admin.coupons.store'), [
            'code' => 'XMAS', 'type' => 'percent', 'value' => 10, 'is_active' => 1, 'expires_at' => '2026-12-19T23:59',
        ])->assertSessionHasNoErrors();

        $coupon = Coupon::firstWhere('code', 'XMAS');
        $this->assertSame('2026-12-19 18:29', $coupon->expires_at->format('Y-m-d H:i'));
        $this->get(route('admin.coupons.edit', $coupon))->assertSee('2026-12-19T23:59');
    }

    public function test_whatsapp_sample_bill_holds_no_booking(): void
    {
        $link = app(TicketLink::class)->sample();

        $this->get($link)->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('sample.ticket.shared'))->assertForbidden();
    }
}
