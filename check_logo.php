<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$files = \Illuminate\Support\Facades\DB::table('files')->get();
$updatedCount = 0;

foreach($files as $file) {
    $originalPath = $file->path;
    
    if (strpos($originalPath, 'media/') !== false && !str_starts_with($originalPath, 'media/')) {
        $parts = explode('media/', $originalPath);
        $newPath = 'media/' . end($parts);
        
        \Illuminate\Support\Facades\DB::table('files')
            ->where('id', $file->id)
            ->update(['path' => $newPath]);
            
        $updatedCount++;
    }
}

echo "Successfully fixed paths for {$updatedCount} files.\n";

