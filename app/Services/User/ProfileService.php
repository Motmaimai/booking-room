<?php

namespace App\Services\User;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Hồ sơ cá nhân: thông tin cơ bản, ảnh đại diện, ảnh bìa, ngôn ngữ, thiết bị nhận thông báo đẩy.
 */
class ProfileService
{
    private const DISK = 'public';

    /**
     * Cập nhật thông tin; đổi email sẽ yêu cầu xác thực lại.
     *
     * @param  array{name?: string, email?: string, phone?: ?string, bio?: ?string}  $data
     */
    public function update(User $user, array $data, ?UploadedFile $avatar = null, ?UploadedFile $coverPhoto = null): User
    {
        $user->fill(array_intersect_key($data, array_flip(['name', 'email', 'phone', 'bio'])));

        if ($avatar) {
            $user->avatar = $this->replaceFile($user->avatar, $avatar, 'avatars');
        }

        if ($coverPhoto) {
            $user->cover_photo = $this->replaceFile($user->cover_photo, $coverPhoto, 'covers');
        }

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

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

        $this->deleteFile($user->avatar);
        $user->update(['avatar' => null]);
    }

    public function setLocale(?User $user, string $locale): void
    {
        $user?->update(['locale' => $locale]);
    }

    public function setPushSubscription(User $user, string $oneSignalId): void
    {
        $user->update(['onesignal_id' => $oneSignalId]);
    }

    private function replaceFile(?string $oldPath, UploadedFile $file, string $directory): string
    {
        if ($oldPath) {
            $this->deleteFile($oldPath);
        }

        return $file->store($directory, self::DISK);
    }

    private function deleteFile(string $path): void
    {
        if (Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }
}
