<?php

// Run with the hosting account's PHP CLI. Never expose a diagnostic web route.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$checks = ['PHP >= 8.2' => PHP_VERSION_ID >= 80200];
foreach (['ctype', 'curl', 'dom', 'fileinfo', 'filter', 'hash', 'mbstring', 'openssl', 'pcre', 'pdo', 'pdo_mysql', 'session', 'tokenizer', 'xml'] as $extension) {
    $checks['extension '.$extension] = extension_loaded($extension);
}
$checks['production environment'] = app()->environment('production');
$checks['debug disabled'] = ! config('app.debug');
$checks['application key configured'] = (bool) config('app.key');
$checks['HTTPS application URL'] = str_starts_with((string) config('app.url'), 'https://');
$checks['secure session cookie'] = config('session.secure') === true;
foreach (['storage', 'bootstrap/cache'] as $path) {
    $checks[$path.' writable'] = is_writable(base_path($path));
}
$url = (string) config('services.mcai_inference.url');
$key = (string) config('services.mcai_inference.api_key');
$id = (string) config('services.mcai_inference.access_client_id');
$secret = (string) config('services.mcai_inference.access_client_secret');
$checks['HTTPS inference URL'] = str_starts_with($url, 'https://');
$checks['inference credentials configured'] = strlen($key) >= 32 && $id !== '' && $secret !== '';
if (in_array('--check-api', $argv, true) && $checks['HTTPS inference URL'] && $checks['inference credentials configured']) {
    try {
        $response = Illuminate\Support\Facades\Http::acceptJson()->withToken($key)
            ->withHeaders(['CF-Access-Client-Id' => $id, 'CF-Access-Client-Secret' => $secret])
            ->withoutRedirecting()->connectTimeout(5)->timeout(15)->get(rtrim($url, '/').'/health');
        $checks['HTTPS authenticated model health'] = $response->successful() && $response->json('status') === 'ready';
    } catch (Throwable $error) {
        $checks['HTTPS authenticated model health'] = false;
    }
}
foreach ($checks as $name => $ok) {
    echo ($ok ? 'PASS ' : 'FAIL ').$name.PHP_EOL;
}
exit(in_array(false, $checks, true) ? 1 : 0);
