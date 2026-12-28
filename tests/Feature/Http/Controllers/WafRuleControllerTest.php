<?php

use App\Models\FirewallEvent;
use App\Models\User;
use App\Models\WafRule;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
    $this->input = ['name' => 'Cari backup', 'target' => 'address', 'type' => 'contains', 'pattern' => '/backup.zip', 'action' => 'refuse', 'status' => 'active'];
});

it('applies a rule as soon as it is saved, changed, switched off, deleted or restored', function () {
    $this->get('/backup.zip')->assertNotFound();

    $this->post('/app/waf-rules', $this->input)->assertRedirect('/app/waf-rules');
    $rule = WafRule::query()->where('name', 'Cari backup')->sole();
    $this->get('/BACKUP.zip')->assertForbidden();
    expect(FirewallEvent::sole()->reason)->toBe('Cari backup');

    $this->put("/app/waf-rules/{$rule->id}", [...$this->input, 'type' => 'regex', 'pattern' => '\.(sql|bak)$'])->assertSessionHasNoErrors();
    $this->get('/backup.zip')->assertNotFound();
    $this->get('/data.sql')->assertForbidden();

    $this->post('/app/waf-rules/bulk', ['action' => 'update', 'ids' => [$rule->id], 'field' => 'status', 'value' => 'inactive'])->assertSessionHasNoErrors();
    $this->get('/data.sql')->assertNotFound();

    $rule->refresh()->update(['status' => 'active']);
    $this->post('/app/waf-rules/bulk', ['action' => 'update', 'ids' => [$rule->id], 'field' => 'action', 'value' => 'ban'])->assertSessionHasNoErrors();
    expect($rule->refresh()->action)->toBe('ban');
    $this->delete("/app/waf-rules/{$rule->id}");
    $this->get('/data.sql')->assertNotFound();

    $this->post("/app/waf-rules/{$rule->id}/restore");
    $this->get('/data.sql')->assertForbidden();
});

it('can refuse a bot by its user agent', function () {
    WafRule::factory()->create(['target' => 'user_agent', 'pattern' => 'BadBot']);

    $this->get('/', ['User-Agent' => 'Mozilla/5.0 (compatible; badbot/2.1)'])->assertForbidden();
    $this->get('/?q=badbot')->assertOk();
});

it('refuses patterns that are broken or would lock people out', function (array $input) {
    $this->withHeader('User-Agent', 'Mozilla/5.0 Firefox/140.0')
        ->post('/app/waf-rules', [...$this->input, ...$input])->assertSessionHasErrors('pattern');

    expect(WafRule::query()->where('name', 'Cari backup')->exists())->toBeFalse();
})->with([
    'broken regex' => [['type' => 'regex', 'pattern' => '(abc']],
    'matches everything' => [['type' => 'regex', 'pattern' => '.*?']],
    'the panel' => [['pattern' => '/app']],
    'the login page' => [['type' => 'regex', 'pattern' => '^/LOGIN']],
    'its own list options' => [['pattern' => 'per_page=']],
    'your own browser' => [['target' => 'user_agent', 'pattern' => 'firefox']],
    'too heavy' => [['type' => 'regex', 'pattern' => '(a+)+$']],
    'too short' => [['pattern' => '/a']],
]);

it('stays quick when a pattern is badly written', function () {
    WafRule::factory()->create(['type' => 'regex', 'pattern' => '(x+x+)+y']);
    $start = microtime(true);

    $this->get('/kontak?q='.str_repeat('x', 5000))->assertOk();

    expect(microtime(true) - $start)->toBeLessThan(1.0);
});

it('lets the panel search for an attack without counting it as one', function () {
    $this->get('/app/firewall-events?search=%2F.env&page=1')->assertOk();
    expect(FirewallEvent::count())->toBe(0);

    $this->get('/app/firewall-events?search=a&file=..%2f..%2fetc')->assertForbidden();
    $this->get('/kontak?search=%2F.env')->assertForbidden();
});
