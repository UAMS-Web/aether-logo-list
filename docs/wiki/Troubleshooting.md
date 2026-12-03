Written against v0.2.0.

One entry per symptom, as you meet it: the message or behavior, its cause, and the fix.

- [An entries-reference parameter arrived augmented](#an-entries-reference-parameter-arrived-augmented)
- [A list shows every item](#a-list-shows-every-item)
- [A blueprint list fails with "Undefined array key 0"](#a-blueprint-list-fails-with-undefined-array-key-0)
- [Fixed](#fixed)

## An entries-reference parameter arrived augmented

A page that renders the block fails, and the log holds:

```text
An entries-reference parameter arrived augmented (a query builder) rather than as ids. Pass the raw value instead (`{{ $ids = <field> | raw }}`), as the Logo List block does.
```

**Cause:** a template passed an `entries` field to a query scope as it stands. Statamic augments such a field into a query builder, which carries no list of ids.

**Fix:** pass the raw value: `{{ $ids = field | raw }}`, then `:categories="$ids"`.

## A list shows every item

The block lists items outside the category or label that was meant to limit it.

**Cause:** an empty selection applies no filter. A block whose category or label field is empty, or whose ids did not reach the scope, filters nothing.

**Fix:** select the categories under **Categories to Display**, and check the template passes ids to the scope.

## A blueprint list fails with "Undefined array key 0"

A collection's blueprint list in the Control Panel fails with that message.

**Cause:** the add-on serves the collections' blueprints from its own directory, and unpatched Statamic cannot list blueprints from an added namespace until statamic/cms#15881 ships.

**Fix:** install the patch in [`uams-web/patches-statamic-cms`](https://github.com/UAMS-Web/patches-statamic-cms) (UAMS-Web/patches-statamic-cms#6).

## Fixed

Problems fixed in a release stay here, with the release that fixed them, instead of being deleted. None yet.
