<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\SignatureRules;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Throwable;

/**
 * Lists the member signatures that break a published rule. It changes and sends nothing.
 */
class CheckSignaturesCommand extends Command
{
    protected $signature = 'signatures:check
        {--user= : Check one member, by id}
        {--rule=* : Report only these rules}
        {--active-since= : Only members who have posted since this date}
        {--csv= : Write the results to this file, outside the application folder}';

    protected $description = 'Report member signatures that break the signature rules. Changes nothing.';

    public function handle(SignatureRules $rules): int
    {
        $wanted = (array) $this->option('rule') ?: SignatureRules::RULES;

        if (array_diff($wanted, SignatureRules::RULES) !== []) {
            $this->error('Unknown rule. The rules are: '.implode(', ', SignatureRules::RULES).'.');

            return self::FAILURE;
        }

        try {
            $since = filled($this->option('active-since')) ? Carbon::parse((string) $this->option('active-since')) : null;
        } catch (Throwable) {
            $this->error('--active-since is not a date.');

            return self::FAILURE;
        }

        $file = null;

        if (filled($path = $this->option('csv'))) {
            $file = $this->openCsv((string) $path);

            if ($file === null) {
                return self::FAILURE;
            }
        }

        $counts = array_fill_keys(array_values(array_intersect(SignatureRules::RULES, $wanted)), 0);
        $checked = 0;

        User::query()
            ->select(['id', 'username', 'signature'])
            ->whereNotNull('signature')
            ->where('signature', '!=', '')
            ->when(filled($this->option('user')), fn ($query) => $query->whereKey((int) $this->option('user')))
            ->when($since, fn ($query) => $query->whereExists(fn ($posts) => $posts
                ->select(DB::raw(1))
                ->from('posts')
                ->whereColumn('posts.author_id', 'users.id')
                ->where('posts.created_at', '>=', $since)))
            ->chunkById(500, function (Collection $users) use ($rules, &$counts, &$checked, $file): void {
                foreach ($users as $user) {
                    $checked++;

                    foreach ($rules->violations((string) $user->signature) as $rule) {
                        if (! array_key_exists($rule, $counts)) {
                            continue;
                        }

                        $counts[$rule]++;
                        $this->report($user, $rule, $file);
                    }
                }
            });

        if ($file !== null) {
            fclose($file);
        }

        $this->info('Checked '.number_format($checked).' signature(s).');

        foreach ($counts as $rule => $count) {
            $this->line($rule.': '.$count);
        }

        return self::SUCCESS;
    }

    /**
     * @param  resource|null  $file
     */
    private function report(User $user, string $rule, $file): void
    {
        // One line, and no control characters: this is member text going to a terminal.
        $excerpt = Str::limit(trim(preg_replace('/[\p{C}\s]+/u', ' ', (string) $user->signature) ?? ''), 200);
        $name = preg_replace('/\p{C}+/u', '', (string) $user->username) ?? '';

        if ($file === null) {
            $this->line(OutputFormatter::escape("#{$user->id} {$name} [{$rule}] {$excerpt}"));

            return;
        }

        // A leading = + - or @ would be run as a formula by a spreadsheet.
        $safe = fn (string $value): string => preg_match('/^[=+\-@]/', $value) === 1 ? "'".$value : $value;

        fputcsv($file, [$user->id, $safe($name), $rule, $safe($excerpt)], escape: '');
    }

    /**
     * @return resource|null
     */
    private function openCsv(string $path)
    {
        $folder = realpath(dirname($path));

        // The repository is public, so member text must not be written into it.
        if ($folder === false || str_starts_with($folder.'/', base_path().'/')) {
            $this->error('Give --csv a file in an existing folder outside the application.');

            return null;
        }

        $file = @fopen($path, 'w');

        if ($file === false) {
            $this->error('The CSV file could not be written.');

            return null;
        }

        fputcsv($file, ['user_id', 'username', 'rule', 'signature'], escape: '');

        return $file;
    }
}
