<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_open_profile_edit_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('profile.index'))
            ->assertOk()
            ->assertSee('Fotoğraf Seç');
    }

    public function test_uploaded_avatar_is_saved_on_the_account_and_used_on_profile_pages(): void
    {
        $user = User::factory()->create();
        $avatarDisk = Storage::disk('avatars');
        $image = UploadedFile::fake()->createWithContent(
            'avatar.png',
            file_get_contents(public_path('images/logo.png'))
        );

        $response = $this->actingAs($user)->post(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'bio' => 'Avatar upload test',
            'avatar' => $image,
        ]);

        $response->assertRedirect(route('profile.index'));

        $user->refresh();
        try {
            $this->assertNotNull($user->avatar);
            $this->assertTrue($avatarDisk->exists($user->avatar));

            $avatarUrl = asset('avatars/' . $user->avatar);

            $this->actingAs($user)
                ->get(route('profile.show', $user->id))
                ->assertOk()
                ->assertSee($avatarUrl, false);

            $this->get(route('profile.index'))
                ->assertOk()
                ->assertSee($avatarUrl, false);
        } finally {
            if ($user->avatar) {
                $avatarDisk->delete($user->avatar);
            }
        }
    }

    public function test_uploading_a_new_avatar_replaces_the_previous_account_avatar(): void
    {
        $user = User::factory()->create();
        $avatarDisk = Storage::disk('avatars');
        $imageContents = file_get_contents(public_path('images/logo.png'));

        $this->actingAs($user)->post(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => UploadedFile::fake()->createWithContent('first.png', $imageContents),
        ])->assertRedirect(route('profile.index'));

        $user->refresh();
        $previousAvatar = $user->avatar;

        try {
            $this->assertTrue($avatarDisk->exists($previousAvatar));

            $this->post(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => UploadedFile::fake()->createWithContent('second.png', $imageContents),
            ])->assertRedirect(route('profile.index'));

            $user->refresh();

            $this->assertNotSame($previousAvatar, $user->avatar);
            $this->assertFalse($avatarDisk->exists($previousAvatar));
            $this->assertTrue($avatarDisk->exists($user->avatar));
        } finally {
            $avatarDisk->delete($previousAvatar);
            if ($user->avatar) {
                $avatarDisk->delete($user->avatar);
            }
        }
    }
}
