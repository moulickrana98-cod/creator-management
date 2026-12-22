<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use PDO;

#[Signature('content:import {email : The account that receives the items} {--file=data/content.db}')]
#[Description('Copy items from the first (Node) version of this app into an account')]
class ImportContent extends Command
{
    public function handle(): int
    {
        $user = User::where('email', Str::lower($this->argument('email')))->first();
        if (! $user) {
            $this->error('No account uses that email. Register in the app first.');

            return self::FAILURE;
        }
        $file = $this->option('file');
        $file = is_file($file) ? $file : base_path($file);
        if (! is_file($file)) {
            $this->error("File not found: {$file}");

            return self::FAILURE;
        }

        $old = new PDO('sqlite:'.$file, options: [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $count = 0;
        foreach ($old->query('SELECT * FROM items ORDER BY id') as $row) {
            $created = Carbon::parse($row['created_at'])->utc()->startOfSecond();
            // Running the import twice must not create copies.
            if ($user->items()->where('title', $row['title'])->where('created_at', $created)->exists()) {
                continue;
            }
            $item = $user->items()->make([
                'title' => $row['title'],
                'type' => $row['type'],
                'status' => $row['status'],
                'date' => $row['date'] ? Carbon::parse($row['date'])->utc() : null,
                'body' => $row['body'],
                'url' => $row['url'],
                'tags' => $row['tags'],
            ]);
            $item->created_at = $created;
            $item->save();
            $count++;
        }
        $this->info("Imported {$count} item(s) into {$user->email}.");

        return self::SUCCESS;
    }
}
