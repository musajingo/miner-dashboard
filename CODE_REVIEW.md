# Part 2: Code review

The code under review, as given in the brief:

```php
public function updatePool(Request $request, $minerId)
{
    $miner = Miner::find($minerId);
    $miner->pool_url = $request->pool_url;
    $miner->worker = $request->worker;
    $miner->save();
    return back();
}

public function avatar(Request $request)
{
    $file = $request->file('avatar');
    $file->move(public_path('uploads'), $file->getClientOriginalName());
    return back();
}
```

## `updatePool(...)`

1. **No owner check.** Users may change miners they do not own.
2. **No validation.** `pool_url` and `worker` are saved as sent: empty, any scheme, any length.
3. **Crashes on a bad ID.** `find()` returns `null`, so the next line throws a 500 instead of a 404. Route model binding (`Miner $miner`) fixes this.
4. **`back()` trusts the Referer header.** Minor. Redirect to a named route instead.

## `avatar(...)`

1. **Uploaded PHP can run.** The uploader's filename is kept, so `shell.php` lands in `public/uploads/`, where the web server can run it.
2. **Saved in `public/`.** Anyone can download any upload, no login needed.
3. **XSS.** An uploaded `.html` or `.svg` file runs its JavaScript on our domain.
4. **No type check.** Nothing checks it's an image. Checking the name isn't enough: a real image with PHP added at the end must be redrawn.
5. **Files overwrite each other.** Two users uploading `me.jpg` share one file.
6. **No validation.** A missing file crashes with a 500. No size limit.
7. **Not saved on the user.** The path is lost, and old pictures are never deleted.
8. **Photo data kept.** EXIF data, like GPS location, stays in the file.

## Fixed versions

### `updatePool(...)`

[routes/web.php](routes/web.php): route model binding finds the miner, and an unknown or non-UUID ID gives a 404 (problem 3).

```php
Route::patch('miners/{miner}/pool', [MinerPoolController::class, 'update'])
    ->middleware('auth')
    ->whereUuid('miner')
    ->name('miners.pool.update');
```

[UpdateMinerPoolRequest](app/Http/Requests/UpdateMinerPoolRequest.php): the owner check (problem 1) runs before validation (problem 2). The [StratumUrl](app/Rules/StratumUrl.php) rule checks the scheme, host and port.

```php
public function authorize(): bool
{
    $miner = $this->route('miner');

    return $miner instanceof Miner && $this->user()?->can('update', $miner) === true;
}

public function rules(): array
{
    return [
        'pool_url' => ['required', 'string', new StratumUrl],
        'worker_name' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/D'],
    ];
}
```

[MinerPoolController](app/Http/Controllers/MinerPoolController.php): only validated data is saved, then it redirects to a named route (problem 4).

```php
public function update(UpdateMinerPoolRequest $request, Miner $miner): RedirectResponse
{
    $miner->update($request->validated());

    return redirect()->route('miners.index');
}
```

### `avatar(...)`

[UpdateAvatarRequest](app/Http/Requests/UpdateAvatarRequest.php): the file is required and size-limited (problem 6). `mimetypes` reads the file's content, not its name (problem 4).

```php
'avatar' => [
    'required', 'file', 'max:2048',
    'mimetypes:image/jpeg,image/png,image/webp',
    'dimensions:max_width=4000,max_height=4000',
],
```

[StoreAvatar](app/Actions/Profile/StoreAvatar.php):

- The image is decoded and redrawn as a brand new file, so hidden PHP and EXIF data are dropped (problems 4 and 8).
- The name is random and the extension is ours (problems 1 and 5).
- It goes on the private disk, outside `public/` (problems 1 and 2).
- The path is saved on the user and the old file is deleted (problem 7).

```php
$contents = (string) file_get_contents($file->getRealPath());

$type = getimagesizefromstring($contents)[2] ?? null;
$image = isset(self::TYPES[$type]) ? @imagecreatefromstring($contents) : false;

if ($image === false) {
    throw ValidationException::withMessages(['avatar' => __('The picture must be a JPEG, PNG or WebP image.')]);
}

$path = 'avatars/'.Str::uuid7().'.'.self::TYPES[$type]['extension'];

Storage::disk('local')->put($path, $this->redraw($image, $type)); // storage/app/private

$oldPath = $user->avatar_path;
$user->forceFill(['avatar_path' => $path])->save();

if ($oldPath !== null) {
    Storage::disk('local')->delete($oldPath);
}
```

[AvatarController](app/Http/Controllers/AvatarController.php): the picture is only served by our own code, as an image, with headers that stop the browser from running anything in it (problem 3).

```php
return Storage::disk(StoreAvatar::DISK)->response($path, headers: [
    'Content-Type' => StoreAvatar::mimeFor($path),
    'X-Content-Type-Options' => 'nosniff',
    'Content-Security-Policy' => "default-src 'none'; sandbox",
]);
```
