What the add-on provides: three collections, the Logo List block, two query scopes and a listener that makes order values sortable.

## Collections

The add-on serves the blueprints of three collections under the handles the sites already use. Collection definitions, routes and entries stay in the host's content. An override in the host's `resources/blueprints/vendor/collections/<collection>/`, which a Control Panel edit writes, wins over the add-on's; a copy in `resources/blueprints/collections/<collection>/` is not read.

| Collection | Blueprint | Holds |
| --- | --- | --- |
| `logo_list_items` | `logo_list_item` | One organization: name, logo, link, short and long description, categories, labels and order values. |
| `logos_item_categories` | `logos_item_category` | A category an item is filed under. |
| `logos_item_labels` | `logos_item_label` | A label an item can carry. |

## The Logo List block

The block is `uamsweb_block_logo_list`, in the page builder's Interactive group. Its settings:

| Setting | Values | Default | Effect |
| --- | --- | --- | --- |
| Categories to Display | category entries | none | Restricts the list to items filed under them. Required. |
| Display Logic for Categories | `any`, `all`, `not` | `any` | How several categories combine. |
| Organizations Labels | label entries | none | Narrows the list to items carrying them. |
| Display Logic for Organization Labels | `any`, `all`, `not` | `any` | How several labels combine. |
| Should this list be featured more prominently than other lists on the page? | on, off | off | Prints at most three items and enlarges the logos. |
| List Layout | grid, vertical list | grid | The shape of the list. |
| Grid Width | standard, wide, full | full | Grid only. The width of the block. |
| Always Display Organization Titles? | on, off | off | Grid only. Shows each organization's name; with it off, the name shows only for an item with no logo and is otherwise read by screen readers alone. |
| Display Organization Labels? | on, off | off | Prints the title of each of an item's labels. An item with no labels prints none. |
| Display Short Descriptions? | on, off | off | Grid only. Shows each item's short description; a vertical list shows the long description instead. |
| Enable Links to Organizations? | on, off | off | Links an item that has a link to its organization, in both layouts. With it off, no item is linked in either layout, and a grid prints no hidden link text. |
| Open Links in New Window? | on, off | on | Opens those links in a new window, unless an item's **Link Target** says otherwise. |
| Sort Options | a group of sort options | name, ascending | See [Sorting](#sorting). |
| Maximum Number of Items | a number | no limit | Caps the list after sorting and filtering. Featured mode caps it at three, and a smaller number still applies. |

The block also takes a heading, an optional description and a background color, as every page builder block does. The block prints the heading as an `h2` above the list, with the description under it when there is one. Hiding the heading keeps the `h2` in the page for screen readers and removes it from view. A block with no heading prints nothing. It can also end with a link to more, set under **Linking Block to More**.

A logo's alternative text is empty, because the item's heading already names the organization.

## Sorting

Each sort option has a **Sort By** and, except for random, a **Sort Order** (`asc` or `desc`).

| Sort By | Orders by |
| --- | --- |
| `logo_title` | The organization's name. The default. |
| `title` | The entry title. |
| `order_values` | An order value, named by **Order Key**. |
| `random` | No order; each page load can differ. |

An item's **Order Key and Value** field holds key and value pairs. On save, the add-on copies each pair to a field named `order_value__<key>`, which the block sorts on, and removes a copy whose pair was deleted or renamed. Entries of other collections are not touched.

The block leaves out every item with **Editors Only** on, for every reader, signed in or not, because a page can be statically cached. A query of your own over `logo_list_items` has to filter `editors_only` itself.

## Query scopes

The block's `collection` tag chains two scopes. Both read the Antlers parameters named here and apply no filter when the selection is empty.

| Scope | Parameters | Filters on |
| --- | --- | --- |
| `logo_items_in_categories` | `categories`, `logic` | The item's `logos_item_categories` field. |
| `logo_items_with_labels` | `labels`, `label_logic` | The item's `logos_item_labels` field. |

```antlers
{{ collection:logo_list_items
    query_scope="logo_items_in_categories|logo_items_with_labels"
    :categories="categories" :logic="logic"
    :labels="labels" :label_logic="label_logic" }}
```

Pass the selections as raw ids (`{{ $ids = field | raw }}`). An augmented field is refused with an error; see [Troubleshooting](Troubleshooting.md#an-entries-reference-parameter-arrived-augmented).

## Configuration

The config file, published with `php artisan vendor:publish --tag=aether-logo-list-config`, has no settings.
