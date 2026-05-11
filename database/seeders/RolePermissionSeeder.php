<?php

namespace Database\Seeders;

use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // permissions
        $permissions = [
            'view_yacht',
            'create_yacht',
            'edit_yacht',
            'delete_yacht',

            'view_yacht_type',
            'create_yacht_type',
            'edit_yacht_type',
            'delete_yacht_type',

            'view_room',
            'create_room',
            'edit_room',
            'delete_room',

            'view_room_weekday_price',
            'create_room_weekday_price',
            'edit_room_weekday_price',
            'delete_room_weekday_price',

            'view_blog_post',
            'create_blog_post',
            'edit_blog_post',
            'delete_blog_post',

            'view_blog_category',
            'create_blog_category',
            'edit_blog_category',
            'delete_blog_category',

            'view_blog_author',
            'create_blog_author',
            'edit_blog_author',
            'delete_blog_author',

            'view_contact',
            'create_contact',
            'edit_contact',
            'delete_contact',

            'view_review',
            'create_review',
            'edit_review',
            'delete_review',

            'view_user',
            'create_user',
            'edit_user',
            'delete_user',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        // roles
        $admin = Role::firstOrCreate(['name' => 'admin']);
        $editor = Role::firstOrCreate(['name' => 'editor']);

        $admin->syncPermissions(Permission::all());

        $editor->syncPermissions([
            'view_yacht',
            'create_yacht',
            'edit_yacht',
            'delete_yacht',
        ]);
    }
}
