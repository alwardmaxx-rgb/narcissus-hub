<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Edits the static website pages in public/ (texts, images, title and description) from the admin panel.
 * Pages stay plain HTML served by Apache; only the text between tags and image addresses are rewritten,
 * so the design, scripts and SEO markup are never touched. Every save keeps a backup for undo.
 */
class SiteEditor
{
    /** Text-only elements inside <main> that can be edited. */
    private const TEXT = '#<(h1|h2|h3|h4|p|li|figcaption|div|span|b|small|a|label)(\s[^>]*)?>([^<]*\S[^<]*)</\1>#u';

    private const IMG = '#<img\b[^>]*>#u';

    private const BG = '#background-image:url\(([^)]+)\)#u';

    private const LABELS = ['h1' => 'العنوان الرئيسي', 'h2' => 'عنوان قسم', 'h3' => 'عنوان فرعي', 'h4' => 'عنوان صغير', 'p' => 'فقرة', 'li' => 'بند في قائمة', 'figcaption' => 'وصف صورة', 'a' => 'نص زر/رابط'];

    public function root(): string
    {
        return config('hotel.site_root') ?: public_path();
    }

    /** @return Collection<int, array{path:string,title:string}> */
    public function pages(): Collection
    {
        $root = $this->root();

        return collect(array_merge(glob($root.'/index.html') ?: [], glob($root.'/*/index.html') ?: [], glob($root.'/*/*/index.html') ?: []))
            ->map(function ($file) use ($root) {
                preg_match('#<title>(.*?)</title>#s', file_get_contents($file), $m);
                $path = '/'.ltrim(Str::beforeLast(Str::after($file, $root), 'index.html'), '/');

                return ['path' => $path, 'title' => html_entity_decode($m[1] ?? $path, ENT_QUOTES)];
            })->sortBy('path')->values();
    }

    public function load(string $path): array
    {
        $html = File::get($this->file($path));
        [$before, $main, $after] = $this->split($html);

        preg_match_all(self::TEXT, $main, $texts, PREG_SET_ORDER);
        preg_match_all(self::IMG, $main, $imgs);
        preg_match_all(self::BG, $main, $bgs);

        return [
            'path' => self::normalize($path),
            'title' => $this->decode($this->match('#<title>(.*?)</title>#s', $html)),
            'description' => $this->decode($this->match('#<meta name="description" content="([^"]*)"#', $html)),
            'texts' => array_map(fn ($m) => [
                'tag' => $m[1], 'label' => self::LABELS[$m[1]] ?? 'نص', 'text' => $this->decode($m[3]),
            ], $texts),
            'images' => array_merge(
                array_map(fn ($tag) => ['kind' => 'img', 'src' => $this->attr($tag, 'src'), 'alt' => $this->decode($this->attr($tag, 'alt'))], $imgs[0]),
                array_map(fn ($url) => ['kind' => 'bg', 'src' => trim($url, '\'"'), 'alt' => null], $bgs[1]),
            ),
            'history' => count($this->backups($path)),
        ];
    }

    /**
     * @param  array<int,string>  $texts  index => new text
     * @param  array<int,array{alt?:string,file?:UploadedFile}>  $images  index => changes
     */
    public function save(string $path, ?string $title, ?string $description, array $texts, array $images): int
    {
        $file = $this->file($path);
        $html = File::get($file);
        [$before, $main, $after] = $this->split($html);
        $changed = 0;

        $i = -1;
        $main = preg_replace_callback(self::TEXT, function ($m) use (&$i, $texts, &$changed) {
            $i++;
            if (! array_key_exists($i, $texts) || trim((string) $texts[$i]) === '' || trim($texts[$i]) === trim($this->decode($m[3]))) {
                return $m[0];
            }
            $changed++;

            return "<{$m[1]}{$m[2]}>".htmlspecialchars(trim($texts[$i]), ENT_NOQUOTES, 'UTF-8')."</{$m[1]}>";
        }, $main);

        $imgCount = preg_match_all(self::IMG, $main);
        $j = -1;
        $main = preg_replace_callback(self::IMG, function ($m) use (&$j, $images, &$changed) {
            $j++;
            $tag = $m[0];
            $change = $images[$j] ?? [];
            if (! empty($change['file'])) {
                $tag = $this->setAttr($tag, 'src', $this->storeImage($change['file']));
                $tag = preg_replace('#\s(srcset|sizes)="[^"]*"#', '', $tag); // the new picture has one size
                $changed++;
            }
            if (isset($change['alt']) && trim($change['alt']) !== $this->decode($this->attr($tag, 'alt'))) {
                $tag = $this->setAttr($tag, 'alt', trim($change['alt']));
                $changed++;
            }

            return $tag;
        }, $main);

        $k = -1;
        $main = preg_replace_callback(self::BG, function ($m) use (&$k, $images, $imgCount, &$changed) {
            $k++;
            if (empty($images[$imgCount + $k]['file'])) {
                return $m[0];
            }
            $changed++;

            return 'background-image:url('.$this->storeImage($images[$imgCount + $k]['file']).')';
        }, $main);

        $html = $before.$main.$after;
        if ($title !== null && trim($title) !== '' && trim($title) !== $this->decode($this->match('#<title>(.*?)</title>#s', $html))) {
            $t = htmlspecialchars(trim($title), ENT_QUOTES, 'UTF-8');
            $html = preg_replace('#<title>.*?</title>#s', "<title>{$t}</title>", $html, 1);
            $html = preg_replace('#<meta property="og:title" content="[^"]*"#', '<meta property="og:title" content="'.$t.'"', $html, 1);
            $changed++;
        }
        if ($description !== null && trim($description) !== '' && trim($description) !== $this->decode($this->match('#<meta name="description" content="([^"]*)"#', $html))) {
            $d = htmlspecialchars(trim($description), ENT_QUOTES, 'UTF-8');
            $html = preg_replace('#<meta name="description" content="[^"]*"#', '<meta name="description" content="'.$d.'"', $html, 1);
            $html = preg_replace('#<meta property="og:description" content="[^"]*"#', '<meta property="og:description" content="'.$d.'"', $html, 1);
            $changed++;
        }

        if ($changed) {
            $this->backup($path, File::get($file));
            File::put($file, $html);
        }

        return $changed;
    }

    /** Put back the version before the last save. */
    public function undo(string $path): bool
    {
        $backups = $this->backups($path);
        if (! $backups) {
            return false;
        }
        $last = array_pop($backups);
        File::put($this->file($path), File::get($last));
        File::delete($last);

        return true;
    }

    /** "/rooms", "rooms/" and "/rooms/" are the same page. */
    public static function normalize(string $path): string
    {
        $path = trim($path, '/');

        return $path === '' ? '/' : "/{$path}/";
    }

    private function file(string $path): string
    {
        $path = self::normalize($path);
        // Only pages that exist in the list can be edited: no other file on the server.
        if (! $this->pages()->pluck('path')->contains($path)) {
            throw new InvalidArgumentException('Unknown page');
        }

        return $this->root().rtrim($path, '/').'/index.html';
    }

    /** @return array{0:string,1:string,2:string} */
    private function split(string $html): array
    {
        if (! preg_match('#(<main\b[^>]*>)(.*)(</main>)#s', $html, $m, PREG_OFFSET_CAPTURE)) {
            return [$html, '', ''];
        }
        $start = $m[2][1];
        $end = $m[3][1];

        return [substr($html, 0, $start), substr($html, $start, $end - $start), substr($html, $end)];
    }

    private function storeImage(UploadedFile $file): string
    {
        $name = Str::lower(Str::random(16)).'.'.($file->guessExtension() ?: 'jpg');
        $file->move($this->root().'/assets/img/uploads', $name);

        return '/assets/img/uploads/'.$name;
    }

    private function backupDir(string $path): string
    {
        return storage_path('app/site-history/'.(trim(str_replace('/', '_', self::normalize($path)), '_') ?: 'home'));
    }

    private function backup(string $path, string $html): void
    {
        File::ensureDirectoryExists($dir = $this->backupDir($path));
        File::put($dir.'/'.now()->format('Ymd-His-u').'.html', $html);
        foreach (array_slice($this->backups($path), 0, -20) as $old) {
            File::delete($old); // keep the last 20 versions
        }
    }

    private function backups(string $path): array
    {
        $files = glob($this->backupDir($path).'/*.html') ?: [];
        sort($files);

        return $files;
    }

    private function match(string $re, string $html): string
    {
        return preg_match($re, $html, $m) ? $m[1] : '';
    }

    private function attr(string $tag, string $name): string
    {
        return preg_match('#\s'.$name.'="([^"]*)"#', $tag, $m) ? $m[1] : '';
    }

    private function setAttr(string $tag, string $name, string $value): string
    {
        $value = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');

        return preg_match('#\s'.$name.'="[^"]*"#', $tag)
            ? preg_replace('#\s'.$name.'="[^"]*"#', " {$name}=\"{$value}\"", $tag, 1)
            : preg_replace('#^<img#', "<img {$name}=\"{$value}\"", $tag);
    }

    private function decode(string $s): string
    {
        return trim(html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
