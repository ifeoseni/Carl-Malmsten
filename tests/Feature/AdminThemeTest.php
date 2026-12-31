<?php

use Illuminate\Support\Facades\File;

test('admin colours are named in one file and match the website', function () {
    $tokens = File::get(resource_path('views/admin/partials/tokens.blade.php'));

    foreach (File::allFiles(resource_path('views/admin')) as $file) {
        if ($file->getFilename() !== 'tokens.blade.php') {
            expect(preg_match('/[:\s,(]#(?:[0-9a-f]{3}){1,2}\b|rgba?\(/i', $file->getContents()))->toBe(0, $file->getRelativePathname().' sets its own colour');
        }
    }

    $site = File::get(public_path('css/site.css'));
    foreach (['charcoal', 'ivory', 'ink', 'deep-bronze', 'forest'] as $name) {
        preg_match('/--'.$name.':\s*(#[0-9a-f]{6})/i', $site, $web);
        preg_match('/--'.$name.':\s*(#[0-9a-f]{6})/i', $tokens, $admin);
        expect(strtolower($admin[1]))->toBe(strtolower($web[1]));
    }
});
