# magedock/module-core

The base every MageDock module needs. `GET /V1/magedock/manifest` tells the app which MageDock features the store has, where they go in the app's menu, and which endpoints they use, filtered by the ACL of the admin user or integration that asks.

Part of [MageDock](https://magedock.app), the admin app for Magento 2 stores on iOS and
Android. The app works with Magento's own API; these modules add what that API is missing.

## Install

```bash
composer require magedock/module-core
bin/magento setup:upgrade
```

Or every MageDock module at once: `composer require magedock/magedock`.

Tested with Magento Open Source 2.4.9 on PHP 8.4 (PHP 8.2 to 8.5 supported). Access follows the store's ACL: give the admin role
or integration the resources under "MageDock App".

## Build your own MageDock module

Any Magento module can show up in the MageDock app: your own, or a third-party module your store
runs. You write a small companion module that depends on `magedock/module-core`. It adds REST
endpoints for the data and tells the app, through the manifest, which screens to draw and where they go
in the menu. The app draws them with its own native lists, grids and forms; no app update is needed.

The other MageDock modules are complete, working examples:
[module-reviews](https://github.com/magedock-app/module-reviews) (grids, forms, mass actions) is the
closest to a typical module; [module-config](https://github.com/magedock-app/module-config) shows a
scoped form; [module-cache](https://github.com/magedock-app/module-cache) shows grid buttons and row actions.

Rather have it built for you? We build MageDock modules as a paid service: see
[magedock.app](https://magedock.app/#custom).

### How it fits together

```
app ── GET /V1/magedock/manifest ──▶ MageDock_Core ── asks every registered extension ──▶ your Extension
app ── GET/PUT/POST your endpoints ──▶ your service classes (webapi.xml, your own ACL resource)
```

1. **Extension class:** implements `MageDock\Core\Api\ExtensionInterface` and returns the definition:
   menu entries, screens and endpoints.
2. **Registration:** your `etc/di.xml` adds the class to `MageDock\Core\Model\ExtensionPool`.
3. **Endpoints:** normal Magento REST routes under `/V1/magedock/<code>/...`, each with an ACL resource
   under `MageDock_Core::api`. Service methods return `MageDock\Core\Api\Data\ResultInterface`.
4. **ACL filtering:** Core drops the endpoints the signed-in admin user or integration may not use,
   then the screens that need them, then the menu entries for those screens. Give the role or
   integration your resource (under "MageDock App") to see your screens.

### Example: an FAQ module

Say your store runs `Acme_Faq`, with a `Acme\Faq\Model\ResourceModel\Question\Collection`. This makes
a "FAQ" entry under Content in the app, with a searchable grid of questions and an edit form.

`composer.json`:

```json
{
    "name": "acme/module-magedock-faq",
    "type": "magento2-module",
    "require": {
        "magedock/module-core": "^0.1",
        "acme/module-faq": "*"
    },
    "autoload": { "files": ["registration.php"], "psr-4": { "Acme\\MageDockFaq\\": "" } }
}
```

`etc/module.xml` (load after Core and the module you wrap):

```xml
<module name="Acme_MageDockFaq">
    <sequence>
        <module name="MageDock_Core"/>
        <module name="Acme_Faq"/>
    </sequence>
</module>
```

`etc/acl.xml`:

```xml
<resource id="Magento_Backend::admin">
    <resource id="MageDock_Core::api">
        <resource id="Acme_MageDockFaq::faq" title="FAQ"/>
    </resource>
</resource>
```

`etc/webapi.xml` (put fixed paths such as `/save` before `/:questionId`):

```xml
<route url="/V1/magedock/faq/questions" method="GET">
    <service class="Acme\MageDockFaq\Api\FaqManagementInterface" method="getList"/>
    <resources><resource ref="Acme_MageDockFaq::faq"/></resources>
</route>
<route url="/V1/magedock/faq/questions/save" method="PUT">
    <service class="Acme\MageDockFaq\Api\FaqManagementInterface" method="save"/>
    <resources><resource ref="Acme_MageDockFaq::faq"/></resources>
</route>
<route url="/V1/magedock/faq/questions/:questionId" method="GET">
    <service class="Acme\MageDockFaq\Api\FaqManagementInterface" method="get"/>
    <resources><resource ref="Acme_MageDockFaq::faq"/></resources>
</route>
```

`etc/di.xml`:

```xml
<preference for="Acme\MageDockFaq\Api\FaqManagementInterface" type="Acme\MageDockFaq\Model\FaqManagement"/>
<type name="MageDock\Core\Model\ExtensionPool">
    <arguments>
        <argument name="extensions" xsi:type="array">
            <item name="faq" xsi:type="object">Acme\MageDockFaq\Model\Extension</item>
        </argument>
    </arguments>
</type>
```

`Model/Extension.php`:

```php
class Extension implements \MageDock\Core\Api\ExtensionInterface
{
    public function __construct(private readonly \Magento\Framework\Module\Manager $modules) {}

    public function getCode(): string { return 'faq'; }            // prefix for screen and endpoint ids
    public function getModuleName(): string { return 'Acme_MageDockFaq'; }
    public function getProtocol(): int { return 1; }
    public function isAvailable(): bool { return $this->modules->isEnabled('Acme_Faq'); }

    public function getDefinition(): array
    {
        $acl = 'Acme_MageDockFaq::faq';
        return [
            'title' => 'FAQ',
            'menu' => [[
                'id' => 'faq', 'title' => 'FAQ', 'section' => 'content',
                'group' => 'groupFaq', 'group_title' => 'FAQ',
                'icon' => ['ios' => 'questionmark.circle', 'android' => 'help'],
                'screen' => 'faq.grid',
            ]],
            'screens' => [
                'faq.grid' => [
                    'type' => 'grid', 'title' => 'Questions', 'load' => 'faq.list',
                    'item_screen' => 'faq.form', 'item_param' => 'questionId',
                    'buttons' => [['id' => 'add', 'label' => 'Add New Question', 'primary' => true,
                        'screen' => 'faq.form', 'params' => ['questionId' => 0], 'endpoint' => 'faq.save']],
                ],
                'faq.form' => ['type' => 'form', 'load' => 'faq.get', 'actions' => ['save' => 'faq.save']],
            ],
            'endpoints' => [
                'faq.list' => ['method' => 'GET', 'path' => '/V1/magedock/faq/questions',
                    'query' => \MageDock\Core\Model\Grid\GridQuery::PARAMS, 'acl' => $acl],
                'faq.get' => ['method' => 'GET', 'path' => '/V1/magedock/faq/questions/:questionId', 'acl' => $acl],
                'faq.save' => ['method' => 'PUT', 'path' => '/V1/magedock/faq/questions/save',
                    'body' => ['questionId', 'values'], 'acl' => $acl],
            ],
        ];
    }
}
```

`Model/FaqManagement.php` (the interface declares the same methods with full docblocks, as Magento's
REST layer requires):

```php
use MageDock\Core\Api\Data\ResultInterface;
use MageDock\Core\Model\Grid\GridBuilder;
use MageDock\Core\Model\Grid\GridQuery;
use MageDock\Core\Model\Result;

class FaqManagement implements FaqManagementInterface
{
    private const COLUMNS = [
        'question_id' => ['label' => 'ID', 'type' => 'number'],
        'question' => ['label' => 'Question', 'type' => 'text', 'search' => true],
        'is_active' => ['label' => 'Status', 'type' => 'options', 'options' => [[1, 'Enabled'], [0, 'Disabled']]],
        'updated_at' => ['label' => 'Updated', 'type' => 'datetime'],
    ];

    public function __construct(
        private readonly \Acme\Faq\Model\ResourceModel\Question\CollectionFactory $collections,
        private readonly \Acme\Faq\Model\QuestionRepository $questions,
        private readonly GridBuilder $grid
    ) {}

    public function getList(int $page = 1, int $pageSize = 20, string $sort = '', string $dir = '',
                            string $search = '', string $filters = ''): ResultInterface
    {
        $query = GridQuery::fromParams($page, $pageSize, $sort, $dir, $search, $filters);
        return new Result($this->grid->fromCollection($this->collections->create(), self::COLUMNS, $query,
            null, 'question_id'));
    }

    public function get(int $questionId): ResultInterface
    {
        $q = $questionId ? $this->questions->getById($questionId) : null;   // NoSuchEntityException = 404
        return new Result([
            'id' => $questionId ?: null,
            'label' => $q ? 'Edit Question' : 'New Question',
            'groups' => [[
                'id' => 'general', 'label' => 'Question', 'groups' => [],
                'fields' => [
                    ['id' => 'question', 'label' => 'Question', 'type' => 'text', 'required' => true, 'value' => $q?->getQuestion()],
                    ['id' => 'answer', 'label' => 'Answer', 'type' => 'textarea', 'value' => $q?->getAnswer()],
                    ['id' => 'is_active', 'label' => 'Enabled', 'type' => 'select',
                        'options' => [['value' => '1', 'label' => 'Yes'], ['value' => '0', 'label' => 'No']],
                        'value' => $q && !$q->getIsActive() ? '0' : '1'],
                ],
            ]],
        ]);
    }

    /** @param mixed $values only the fields the user changed */
    public function save(int $questionId, $values): ResultInterface
    {
        $q = $questionId ? $this->questions->getById($questionId) : $this->questions->create();
        $q->addData(array_intersect_key((array) $values, array_flip(['question', 'answer', 'is_active'])));
        $this->questions->save($q);
        return new Result(['message' => 'You saved the question.', 'id' => (int) $q->getId()]);
    }
}
```

Install it, give your role or integration the "FAQ" resource, and open the app: the entry appears
under Content. Check the definition with
`curl -H "Authorization: Bearer <token>" https://your-store/rest/V1/magedock/manifest`.

### Reference

**Menu entries** (`menu[]`)

| Key | Meaning |
|---|---|
| `id`, `title` | Entry id (unique in your extension) and label |
| `icon` | `{"ios": "<SF Symbol>", "android": "<Material icon>"}` |
| `section` | App menu section: `home`, `sales`, `catalog`, `customers`, `marketing`, `content`, `reports`, `stores`, `system` |
| `group`, `group_title` | Group within the section; `group_title` is shown when the app doesn't know the group |
| `screen`, `params` | Screen to open, with fixed parameters for its `load` endpoint |
| `admin_menu_id` | Optional: the matching Magento admin menu id |

**Screens** (`screens{}`), drawn natively by the app:

| `type` | `load` endpoint returns |
|---|---|
| `list` | `{"items": [{"id", "label"}]}`; a tap opens `item_screen` with `{item_param: id}` |
| `grid` | `{"columns", "rows", "total", "page", "page_size", "row_id", "totals"}`; build it with `GridBuilder` |
| `form` | `{"id", "label", "groups": [{"id", "label", "fields": [...], "groups": []}]}` |
| `stats` | `{"cards", "charts", "tables"}` (see module-dashboard) |

Screen keys: `title`, `load`, `params` (fixed values for `load`), `item_screen` + `item_param` (list and
grid rows), `selectable` + `mass_actions` (grid), `row_actions` (grid), `buttons` (any screen),
`actions: {save, delete}` and `delete_confirm` (form), `scoped` (form with a scope picker).
The app shows an "update MageDock" note for a screen type it doesn't know yet.

**Grid columns** (`GridBuilder` column definitions): `label`, `type` (`text`, `number`, `currency`, `date`,
`datetime`, `options`, `boolean`, `html`), `options` (`[[value, label], ...]`), `search` (true: free-text
search looks here), `filter` (`text`, `select`, `range`, `date_range`, or false), `field` (collection field
to sort and filter on), `hidden`. `fromCollection()` runs filters, search, sort and paging in SQL;
`fromRows()` does it in PHP for data you build yourself. Grid endpoints take the query parameters in
`GridQuery::PARAMS`: `page`, `pageSize`, `sort`, `dir`, `search`, `filters` (JSON keyed by column id).

**Form fields**: `id`, `label`, `type`, `value`, `options` (`[{"value", "label"}]`), `required`,
`readonly`, `comment`, `validation` (Magento's classes; `validate-number` gives a numeric keyboard).
Types: `text` and `textarea`; `boolean` (a switch; send a bool or `1`/`0`, the app saves `1`/`0`; needs MageDock 1.0.1 or later, older versions show a text box, so use a `select` with options `1`/`0` if you must support them); `select`; `multiselect` and
`checkboxes` (a list of switches); `password` (the value is never sent back, set `has_value`); `label`
(read-only text). Other types are edited as plain text; fields with `supported: false` show read-only. A save sends
`{<id param>, "values": {...}}` with only the changed fields, as strings. The form payload may also set
`can_save` and `can_delete`.

**Buttons, row actions and mass actions**: `id`, `label`, `endpoint` (or `screen` + `params` to open a
screen), `body` (fixed values), `confirm`, `destructive`, `primary`; `ids_param` (mass actions: send the
selected ids), `id_param` and `row_params` (row actions), `visible_if` (`{key: value}` on the row or payload).
Action endpoints answer `{"message", "count"}`; the app shows the message and reloads the screen.

**Endpoints** (`endpoints{}`): `method`, `path` (with `:param` placeholders), `query` (allowed query
parameters), `body` (body keys), `acl` (the resource in your `webapi.xml` route, which Core checks).

### Conventions

- Routes under `/V1/magedock/<code>/...`; screen and endpoint ids start with `<code>.`.
- Return `new MageDock\Core\Model\Result($payload)` from every service method; Core sends the payload
  out as plain JSON (Magento's REST layer would otherwise drop the keys of associative arrays).
- When a write takes a free-form `values` body, put the id in the body too, not only in the path.
- Throw `NoSuchEntityException` (404), `InputException` or `LocalizedException` (400) and
  `AuthorizationException`; the app shows their message.
- Write through Magento's own models and repositories, never raw SQL, so events, plugins and caches
  behave as in the admin.
- Use the Magento admin's own labels, so users find the same words in the app.

## License

[OSL-3.0](LICENSE.txt)
