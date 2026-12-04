<?php

namespace App\Providers;

use Aws\CommandInterface;
use Aws\Middleware;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Storage::extend('supabase-s3', static function (Application $app, array $config) {
            if (empty($config['key']) || empty($config['secret']) || empty($config['endpoint']) || empty($config['region'])) {
                throw new RuntimeException('Supabase Storage configuration is incomplete.');
            }

            $disk = $app->make('filesystem')->createS3Driver($config);

            // Supabase applies visibility at the bucket level and does not support S3 ACL headers.
            $disk->getClient()->getHandlerList()->appendInit(Middleware::mapCommand(
                static function (CommandInterface $command): CommandInterface {
                    unset($command['ACL']);

                    return $command;
                }
            ));

            return $disk;
        });
    }
}
