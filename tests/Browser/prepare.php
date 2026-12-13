<?php

use App\Models\Category;
use App\Models\Group;
use App\Models\Page;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

$app = require __DIR__.'/boot.php';
$status = $app->make(Kernel::class)->call('migrate:fresh', ['--force' => true]);
if ($status !== 0) {
    exit($status);
}

$people = [];
foreach (['admin', 'editor', 'user'] as $role) {
    $people[$role] = User::create([
        'name' => ucfirst($role).' Fixture', 'email' => $role.'@example.test',
        'password' => 'browser-fixture-password', 'role' => $role, 'theme' => 'light', 'locale' => 'en',
    ]);
}
$category = Category::create(['name' => 'Quality control']);
Group::create(['name' => 'Operations']);
$configs = [
    'dashboard' => [
        'title' => 'Quality control',
        'widgets' => [
            ['type' => 'break', 'layout' => '2fr 1fr'],
            ['type' => 'chart', 'label' => 'Weekly lots', 'key' => 'qc.series', 'subtype' => 'bar'],
            ['type' => 'kpi', 'label' => 'Total lots', 'key' => 'qc.total'],
            ['type' => 'break', 'layout' => '1fr 1fr'],
            ['type' => 'table', 'label' => 'Inspections', 'key' => 'qc.empty'],
            ['type' => 'leaderboard', 'label' => 'Ranking', 'key' => 'qc.empty'],
        ],
    ],
    'form' => [
        'title' => 'Inspection request', 'description' => 'Deterministic browser fixture', 'submit_label' => 'Send inspection',
        'fields' => [
            ['type' => 'text', 'name' => 'lot', 'label' => 'Lot identifier', 'required' => true],
            ['type' => 'textarea', 'name' => 'notes', 'label' => 'Notes'],
            ['type' => 'select', 'name' => 'priority', 'label' => 'Priority', 'options' => ['Normal', 'Urgent']],
            ['type' => 'file', 'name' => 'attachment', 'label' => 'Attachment'],
        ],
    ],
];
foreach ($configs as $type => $config) {
    $page = Page::create([
        'slug' => 'fixture-'.$type, 'destination_url' => 'https://service.example.test/'.$type,
        'upstream_method' => $type === 'dashboard' ? 'GET' : 'POST', 'type' => $type,
        'config' => $config, 'is_published' => true, 'refresh_rate' => 0,
    ]);
    $page->categories()->attach($category);
    foreach (['editor', 'user'] as $role) {
        $page->permissions()->create([
            'subject_type' => User::class, 'subject_id' => $people[$role]->id,
            'can_view' => true, 'can_edit' => $role === 'editor',
        ]);
    }
}
Page::create([
    'slug' => 'fixture-ratings', 'destination_url' => 'https://service.example.test/form',
    'upstream_method' => 'POST', 'type' => 'form', 'is_published' => true,
    'config' => [
        'title' => 'Inspection ratings',
        'fields' => [
            ['type' => 'rating', 'name' => 'quality', 'label' => 'Quality', 'required' => true],
            ['type' => 'rating', 'name' => 'service', 'label' => 'Service', 'required' => false],
            ['type' => 'text', 'name' => 'lot', 'label' => 'Lot', 'required' => true],
        ],
    ],
]);
$persistenceForm = Page::create([
    'slug' => 'fixture-form-persistence', 'destination_url' => 'https://service.example.test/form',
    'upstream_method' => 'POST', 'type' => 'form', 'config' => $configs['form'],
    'is_published' => false, 'refresh_rate' => 0,
]);
$persistenceForm->permissions()->create([
    'subject_type' => User::class, 'subject_id' => $people['editor']->id,
    'can_view' => true, 'can_edit' => true,
]);
Page::create([
    'slug' => 'fixture-draft', 'type' => 'dashboard', 'is_published' => false,
    'destination_url' => 'https://service.example.test/dashboard', 'config' => $configs['dashboard'],
]);
echo "Isolated browser fixtures prepared.\n";
