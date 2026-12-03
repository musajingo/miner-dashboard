<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

const WEB_SHELL = '<?php system($_GET["c"]); ?>';

beforeEach(function () {
    Storage::fake('local');
});

function uploadAvatar(User $user, UploadedFile|string $file): TestResponse
{
    return test()->actingAs($user)
        ->from(route('profile.edit'))
        ->post(route('avatar.update'), ['avatar' => $file]);
}

test('a PHP file renamed to .jpg is rejected', function () {
    $user = User::factory()->create();

    uploadAvatar($user, UploadedFile::fake()->createWithContent('evil.jpg', WEB_SHELL))
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrors('avatar');

    expect($user->fresh()->avatar_path)->toBeNull();
    Storage::disk('local')->assertDirectoryEmpty('avatars');
});

test('PHP hidden inside a real image is neutralised', function (string $name, string $extension) {
    $user = User::factory()->create();
    $realImage = UploadedFile::fake()->image($name, 200, 200)->get();

    uploadAvatar($user, UploadedFile::fake()->createWithContent($name, $realImage.WEB_SHELL))
        ->assertSessionHasNoErrors();

    $path = $user->fresh()->avatar_path;
    $stored = Storage::disk('local')->get($path);

    expect($path)->toMatch('#^avatars/[0-9a-f-]{36}\.'.$extension.'$#')
        ->and($stored)->not->toContain('<?php')
        ->and($stored)->not->toContain('system(')
        ->and(getimagesizefromstring($stored))->not->toBeFalse();
})->with([
    'jpeg' => ['cat.jpg', 'jpg'],
    'png' => ['cat.png', 'png'],
]);

test('the stored name is random and ignores the uploaded name', function () {
    $user = User::factory()->create();

    uploadAvatar($user, UploadedFile::fake()->image('shell.php.jpg', 100, 100))
        ->assertSessionHasNoErrors();

    expect($user->fresh()->avatar_path)
        ->toMatch('#^avatars/[0-9a-f-]{36}\.jpg$#')
        ->not->toContain('shell');
});

test('the extension comes from the real content, not the uploaded name', function () {
    $user = User::factory()->create();
    $png = UploadedFile::fake()->image('photo.png', 100, 100)->get();

    uploadAvatar($user, UploadedFile::fake()->createWithContent('photo.jpg', $png))
        ->assertSessionHasNoErrors();

    expect($user->fresh()->avatar_path)->toEndWith('.png');
});

test('large images are scaled down to 512 pixels', function () {
    $user = User::factory()->create();

    uploadAvatar($user, UploadedFile::fake()->image('big.jpg', 2000, 1000))
        ->assertSessionHasNoErrors();

    [$width, $height] = getimagesizefromstring(Storage::disk('local')->get($user->fresh()->avatar_path));

    expect([$width, $height])->toBe([512, 256]);
});

test('unsafe or oversized files are rejected', function (UploadedFile|string $file) {
    $user = User::factory()->create();

    uploadAvatar($user, $file)->assertSessionHasErrors('avatar');

    expect($user->fresh()->avatar_path)->toBeNull();
})->with([
    'SVG (can carry scripts)' => fn () => UploadedFile::fake()->createWithContent(
        'logo.svg',
        '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
    ),
    'GIF with PHP inside' => fn () => UploadedFile::fake()->createWithContent('anim.gif', 'GIF89a'.WEB_SHELL),
    'HTML page' => fn () => UploadedFile::fake()->createWithContent('page.jpg', '<html><script>alert(1)</script></html>'),
    'over 2 MB' => fn () => UploadedFile::fake()->image('big.jpg', 100, 100)->size(2049),
    'wider than 4000 pixels' => fn () => UploadedFile::fake()->image('wide.png', 4001, 10),
    'not a file' => fn () => 'just text',
]);

test('a new avatar replaces the old one and deletes the old file', function () {
    $user = User::factory()->create();

    uploadAvatar($user, UploadedFile::fake()->image('first.jpg', 100, 100));
    $firstPath = $user->fresh()->avatar_path;

    uploadAvatar($user, UploadedFile::fake()->image('second.jpg', 100, 100));
    $secondPath = $user->fresh()->avatar_path;

    expect($secondPath)->not->toBe($firstPath);
    Storage::disk('local')->assertMissing($firstPath);
    Storage::disk('local')->assertExists($secondPath);
});

test('deleting the account deletes the avatar file', function () {
    $user = User::factory()->create();
    uploadAvatar($user, UploadedFile::fake()->image('cat.jpg', 50, 50));
    $path = $user->fresh()->avatar_path;
    Storage::disk('local')->assertExists($path);

    Livewire::actingAs($user)
        ->test('settings.delete-user-form')
        ->set('password', 'password')
        ->call('deleteUser');

    expect(User::find($user->id))->toBeNull();
    Storage::disk('local')->assertMissing($path);
});

test('6 uploads in a minute are allowed, the 7th is blocked', function () {
    $user = User::factory()->create();

    for ($upload = 1; $upload <= 6; $upload++) {
        uploadAvatar($user, UploadedFile::fake()->image('cat.jpg', 50, 50))
            ->assertSessionHasNoErrors();
    }

    $lastPath = $user->fresh()->avatar_path;

    uploadAvatar($user, UploadedFile::fake()->image('cat.jpg', 50, 50))
        ->assertTooManyRequests();

    expect($user->fresh()->avatar_path)->toBe($lastPath);
});

test('the avatar is served as an image with safe headers', function () {
    $user = User::factory()->create();
    uploadAvatar($user, UploadedFile::fake()->image('me.jpg', 100, 100));

    $response = $this->actingAs($user)->get(route('avatar.show'));

    $response->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->headers->get('Content-Security-Policy'))->toContain("default-src 'none'");
});

test('the avatar route gives 404 when there is no avatar', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('avatar.show'))
        ->assertNotFound();
});

test('a guest cannot upload or view an avatar', function () {
    $this->post(route('avatar.update'), ['avatar' => UploadedFile::fake()->image('me.jpg')])
        ->assertRedirect(route('login'));

    $this->get(route('avatar.show'))->assertRedirect(route('login'));
});

test('private files cannot be reached through Laravel\'s built-in storage routes', function () {
    expect(Route::has('storage.local'))->toBeFalse()
        ->and(Route::has('storage.local.upload'))->toBeFalse();
});

test('the profile page has the avatar upload form', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee(route('avatar.update'))
        ->assertSee('enctype="multipart/form-data"', false);
});
