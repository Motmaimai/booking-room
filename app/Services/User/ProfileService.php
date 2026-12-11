<?php

namespace App\Services\User;

use App\Models\User;
use App\Services\Media\ImageUploadService;
use Illuminate\Http\UploadedFile;

/**
 * Hồ sơ cá nhân: thông tin cơ bản, ảnh đại diện, ảnh bìa, ngôn ngữ, thiết bị nhận thông báo đẩy.
 */
class ProfileService
{
    public function __construct(private ImageUploadService $uploads) {}

    /**
     * Cập nhật thông tin; đổi email sẽ yêu cầu xác thực lại.
     *
     * @param  array{name?: string, email?: string, phone?: ?string, bio?: ?string}  $data
     */
    public function update(User $user, array $data, ?UploadedFile $avatar = null, ?UploadedFile $coverPhoto = null): User
    {
        $uploads = [];
        if ($avatar) {
            $uploads['avatar'] = [$avatar, 'avatar', 'avatar'];
        }

        if ($coverPhoto) {
            $uploads['cover_photo'] = [$coverPhoto, 'cover', 'cover_photo'];
        }

        $oldPaths = array_intersect_key($user->getAttributes(), $uploads);
        $this->uploads->persist($uploads, function (array $paths) use ($user, $data) {
            $user->fill(array_intersect_key($data, array_flip(['name', 'email', 'phone', 'bio'])));
            $user->forceFill($paths);
            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }
            $user->save();
        });
        foreach (array_filter($oldPaths) as $field => $path) {
            $this->uploads->removeUnreferenced($path, $field === 'avatar' ? 'avatars' : 'covers');
        }

        return $user;
    }

    public function updateAvatar(User $user, UploadedFile $avatar): User
    {
        return $this->update($user, [], avatar: $avatar);
    }

    public function updateCoverPhoto(User $user, UploadedFile $coverPhoto): User
    {
        return $this->update($user, [], coverPhoto: $coverPhoto);
    }

    public function removeAvatar(User $user): void
    {
        if (! $user->avatar) {
            return;
        }

        $path = $user->avatar;
        $user->update(['avatar' => null]);
        $this->uploads->removeUnreferenced($path, 'avatars');
    }

    public function setLocale(?User $user, string $locale): void
    {
        $user?->update(['locale' => $locale]);
    }

    public function setPushSubscription(User $user, string $oneSignalId): void
    {
        $user->update(['onesignal_id' => $oneSignalId]);
    }
}
