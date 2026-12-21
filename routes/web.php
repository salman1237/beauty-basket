<?php

use Illuminate\Support\Facades\Route;

Route::get('install', 'InstallController@installation')->name('install.show');
Route::post('install', 'InstallController@install')->name('install.do');

Route::get('license', 'LicenseController@create')->name('license.create');
Route::post('license', 'LicenseController@store')->name('license.store');

// cPanel Deployment Setup Route
Route::get('cpanel-setup', function() {
    $output = '<h3>cPanel Setup & Fixes</h3><br>';
    
    // Clear cache
    try {
        \Illuminate\Support\Facades\Artisan::call('cache:clear');
        \Illuminate\Support\Facades\Artisan::call('config:clear');
        \Illuminate\Support\Facades\Artisan::call('route:clear');
        \Illuminate\Support\Facades\Artisan::call('view:clear');
        $output .= '<span style="color:green;">✓ Cache cleared successfully.</span><br>';
    } catch (\Exception $e) {
        $output .= '<span style="color:red;">✗ Cache clear error: ' . $e->getMessage() . '</span><br>';
    }
    
    // Create Storage Link
    try {
        \Illuminate\Support\Facades\Artisan::call('storage:link');
        $output .= '<span style="color:green;">✓ Storage link created successfully.</span><br>';
    } catch (\Exception $e) {
        $output .= '<span style="color:red;">✗ Storage link error: ' . $e->getMessage() . '</span><br>';
    }
    
    // Fix DB Paths for Media
    try {
        $files = \Illuminate\Support\Facades\DB::table('files')->get();
        $fixed = 0;
        foreach($files as $file) {
            $path = $file->path;
            
            // Clean absolute paths or unwanted prefixes
            if (strpos($path, 'public/storage/') !== false) {
                $path = str_replace('public/storage/', '', $path);
            }
            if (strpos($path, 'storage/app/public/') !== false) {
                $path = str_replace('storage/app/public/', '', $path);
            }
            if (strpos($path, 'C:\\') !== false || strpos($path, 'C:/') !== false) {
                $basename = basename(str_replace('\\', '/', $path));
                $path = 'media/' . $basename;
            }
            
            // Normalize slashes
            $path = str_replace('\\', '/', $path);
            
            if ($path !== $file->path) {
                \Illuminate\Support\Facades\DB::table('files')->where('id', $file->id)->update(['path' => $path]);
                $fixed++;
            }
        }
        $output .= '<span style="color:green;">✓ Fixed ' . $fixed . ' media paths in database.</span><br>';
    } catch (\Exception $e) {
        $output .= '<span style="color:red;">✗ DB Fix error: ' . $e->getMessage() . '</span><br>';
    }

    return $output;
});
