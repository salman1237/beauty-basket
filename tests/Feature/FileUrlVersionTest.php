<?php

use Modules\Media\Entities\File;

uses(Tests\TestCase::class);

it('gives a replaced file a new URL so browsers do not keep showing the old picture', function () {
    $file = (new File)->forceFill(['disk' => 'public', 'path' => 'catalogue/a.jpg']);
    $file->created_at = $file->updated_at = now()->subDay();

    expect($file->path)->toEndWith('catalogue/a.jpg');

    $file->updated_at = now();

    expect($file->path)->toEndWith('catalogue/a.jpg?v=' . $file->updated_at->timestamp);
});
