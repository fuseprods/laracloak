<?php

/** Runs before Laravel is loaded. Only paths from the hash-pinned build inventory are copied. */
final class Transfer
{
    private const PREFIX = '<?php exit; // ';

    public readonly string $source;
    private readonly string $pending;

    public function __construct(
        public readonly string $public,
        public readonly string $document,
        private readonly string $digest,
    ) {
        $this->source = $public.'/installation';
        $this->pending = $public.'/lc-setup.php';
    }

    public static function create(string $file, string $contents): void
    {
        $handle = fopen($file, 'xb');
        if (!$handle) {
            throw new RuntimeException('write');
        }
        try {
            if (fwrite($handle, $contents) !== strlen($contents) || !fflush($handle)) {
                throw new RuntimeException('write');
            }
        } finally {
            fclose($handle);
        }
    }

    public function available(): bool
    {
        if (!FreshInstallation::available($this->public) || FreshInstallation::externalConfiguration()
            || is_link($this->source) || is_link($this->pending)) {
            return false;
        }
        // Also recognize a conventional Laravel checkout served from public/.
        $parent = dirname($this->public);
        if (is_file($parent.'/bootstrap/app.php') && !FreshInstallation::available($parent)) {
            return false;
        }
        $plan = $this->plan();
        if (!$plan && !is_file($this->source.'/lc-package.json')) {
            return false;
        }
        foreach (array_unique([$this->source, $plan['root'] ?? $this->source]) as $root) {
            if (is_link($root) || (file_exists($root) && (!is_dir($root) || !FreshInstallation::available($root)
                || file_exists($root.'/storage/app/private/install.key')))) {
                return false;
            }
        }

        return true;
    }

    private function destination(string $container, bool $protected, string $name): string
    {
        if (!preg_match('/\Alaracloak-[0-9a-f]{32}\z/', $name)
            || ($container !== '' && !preg_match('/\A[a-zA-Z0-9_-]{1,80}\z/', $container))) {
            throw new RuntimeException('location');
        }
        $parent = $this->public;
        if (!$protected) {
            $parent = dirname($this->document);
            if ($parent === $this->document || $parent === dirname($parent)) {
                throw new RuntimeException('location');
            }
            if ($container !== '') {
                $parent .= DIRECTORY_SEPARATOR.$container;
            }
            if (is_link($parent) || realpath($parent) !== $parent || $parent === $this->document) {
                throw new RuntimeException('location');
            }
        }

        return $parent.DIRECTORY_SEPARATOR.$name;
    }

    public function plan(): ?array
    {
        if (!file_exists($this->pending)) {
            return null;
        }
        $data = file_get_contents($this->pending);
        $step = json_decode(substr($data, strlen(self::PREFIX)), true, flags: JSON_THROW_ON_ERROR);
        if (!str_starts_with($data, self::PREFIX) || $step['package'] !== $this->digest) {
            throw new RuntimeException('package');
        }
        $step['root'] = $this->destination($step['container'], $step['protected'], $step['name']);

        return $step;
    }

    public function prepare(string $container, bool $protected): void
    {
        if ($this->plan() || !$this->available()) {
            throw new RuntimeException('closed');
        }
        $name = 'laracloak-'.bin2hex(random_bytes(16));
        $root = $this->destination($container, $protected, $name);
        if (!is_writable(dirname($root)) || file_exists($root) || is_link($root)) {
            throw new RuntimeException('location');
        }
        $this->verify($this->source);
        $plan = compact('name', 'container', 'protected') + ['package' => $this->digest];
        self::create($this->pending, self::PREFIX.json_encode($plan, JSON_THROW_ON_ERROR));
    }

    private function inventory(string $base): array
    {
        $file = $base.'/lc-package.json';
        if (is_link($file) || !is_file($file) || !hash_equals($this->digest, hash_file('sha256', $file))) {
            throw new RuntimeException('package');
        }

        return json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    }

    private function check(string $path, string $hash): void
    {
        if (is_link($path) || !is_file($path) || !hash_equals($hash, hash_file('sha256', $path))) {
            throw new RuntimeException('package');
        }
    }

    public function verify(string $base): string
    {
        $inventory = $this->inventory($base);
        foreach ([$base, $this->public] as $dir) {
            $private = $dir === $base;
            $tree = new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS);
            $filter = new RecursiveCallbackFilterIterator($tree, function ($file) use ($private) {
                if ($file->isLink()) {
                    throw new RuntimeException('package');
                }
                return $private || !$file->isDir() || in_array($file->getFilename(), ['build', 'images', 'img', 'js', 'css', 'notices', 'assets', 'fonts'], true);
            });
            foreach (new RecursiveIteratorIterator($filter) as $file) {
                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($dir) + 1));
                if ($private && $relative === 'lc-package.json') {
                    continue;
                }
                if (!$private && in_array($relative, ['lc-setup.php', 'lc-install.php'], true)) {
                    continue;
                }
                if (!isset($inventory['files'][($private ? 'installation/' : '').$relative])) {
                    throw new RuntimeException('package');
                }
            }
        }
        foreach ($inventory['files'] as $name => $hash) {
            $path = str_starts_with($name, 'installation/') ? $base.'/'.substr($name, 13) : $this->public.'/'.$name;
            $this->check($path, $hash);
        }

        return $inventory['version'];
    }

    /** If rename crosses devices, continue copying on subsequent authenticated requests. */
    public function move(int $limit = 400): bool
    {
        $plan = $this->plan();
        if (!$plan || !$this->available()) {
            throw new RuntimeException('closed');
        }
        $target = $plan['root'];
        if (!is_dir($this->source)) {
            $this->verify($target);
            return true;
        }
        if (!file_exists($target)) {
            if (@rename($this->source, $target)) {
                return true;
            }
            if (!mkdir($target, 0700)) {
                throw new RuntimeException('location');
            }
        }
        if (!file_exists($target.'/lc-package.json')) {
            $entries = $this->inventory($this->source)['files'];
            // Deny HTTP access before copying any application files under the web root.
            $entries = ['installation/.htaccess' => $entries['installation/.htaccess']] + $entries;
            foreach ($entries as $name => $hash) {
                if (!str_starts_with($name, 'installation/')) {
                    continue;
                }
                $name = substr($name, 13);
                $file = $target.'/'.$name;
                $this->directories($target, dirname($name));
                if (is_link($file)) {
                    throw new RuntimeException('package');
                }
                if (!is_file($file)) {
                    $this->check($this->source.'/'.$name, $hash);
                    self::create($file, file_get_contents($this->source.'/'.$name));
                    if (--$limit === 0) {
                        return false;
                    }
                }
            }
            self::create($target.'/lc-package.json', file_get_contents($this->source.'/lc-package.json'));
        }
        $this->verify($target);
        $inventory = $this->inventory($target);
        $tree = new RecursiveDirectoryIterator($this->source, FilesystemIterator::SKIP_DOTS);
        foreach (new RecursiveIteratorIterator($tree, RecursiveIteratorIterator::CHILD_FIRST) as $file) {
            $path = $file->getPathname();
            $name = str_replace('\\', '/', substr($path, strlen($this->source) + 1));
            if ($file->isLink()) {
                throw new RuntimeException('package');
            }
            if ($file->isDir()) {
                if (!rmdir($path)) {
                    throw new RuntimeException('write');
                }
            } elseif ($name !== '.htaccess') {
                $this->check($path, $name === 'lc-package.json' ? $this->digest : ($inventory['files']['installation/'.$name] ?? ''));
                if (!unlink($path)) {
                    throw new RuntimeException('write');
                }
            }
            if (--$limit === 0) {
                return false;
            }
        }
        if (is_file($this->source.'/.htaccess') && !unlink($this->source.'/.htaccess')) {
            throw new RuntimeException('write');
        }
        return rmdir($this->source);
    }

    public function directories(string $base, string $path): void
    {
        if ($path === '.') {
            return;
        }
        foreach (explode('/', $path) as $part) {
            $base .= '/'.$part;
            if (is_link($base) || (!is_dir($base) && !mkdir($base, 0755))) {
                throw new RuntimeException('write');
            }
        }
    }

    public function reserve(array $plan, string $version): void
    {
        if (!$this->available() || $this->plan() !== $plan || is_dir($this->source)) {
            throw new RuntimeException('closed');
        }
        self::create($this->public.'/lc-site.php', self::PREFIX.json_encode($plan['root'], JSON_THROW_ON_ERROR));
        self::create($plan['root'].'/storage/app/private/installation.json', json_encode([
            'version' => $version, 'protected' => $plan['protected'],
            'public' => $this->public, 'private' => $plan['root'],
        ], JSON_THROW_ON_ERROR));
    }
}
