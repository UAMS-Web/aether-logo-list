# Decision log

The canonical record of **why** this repository is the way it is: the reasoning and the **rejected alternatives** behind decisions that have closed. It is the guard against silently reopening a settled decision.

**Consult it before acting.** Before proposing a change, reopening a question, or picking an approach, check here first: the path under consideration may already be a decided-and-recorded one, or an explicitly rejected one. If it is, follow the record (or make the case to revisit it); do not quietly re-decide.

**When a seam closes, record the verdict in both places.** Capture the *what*, *why* and rejected alternatives **here** (the cross-ticket index) **and** in the GitHub issue's `## Decision` section (the per-ticket record), keeping the two in sync. This file does not replace the issue tracker, which stays the system of record for a single ticket's status.

See the [`design-decision-forks`](../.claude/rules/design-decision-forks.md) rule for how a fork is surfaced and driven to resolution before its verdict lands here.

## How to add an entry

Oldest first, one entry per closed decision, so **a new entry is appended to the end of the file**. Keep it terse; the issue carries the depth. Each entry is preceded by exactly one blank line, which `.claude/skills/decision-log/scripts/check-decision-log-order.mjs` enforces along with the date order. The file is marked `merge=union` in `.gitattributes`, so two branches that each append an entry merge without a conflict.

```markdown
## YYYY-MM-DD: <short decision title> (<#issue or area>)

**Decision.** <what was decided, in a sentence or two>

**Why.** <the reasoning that settled it>

**Rejected.** <the alternatives considered, and why each lost>

**Companion.** <link to the GitHub issue holding the full reasoning>
```

---

## 2026-11-28: A separate add-on for logo lists, started from the add-on template (UAMS-Web/aether-logo-list#1)

**Decision.** `aether-logo-list` (package `uams-web/aether-logo-list`, namespace `UAMSWeb\Aether\LogoList`) holds the `logo_list_items` collection and the `logos_item_categories` and `logos_item_labels` taxonomies, shared by the sites that show logo lists. It started from `UAMS-Web/statamic-addon-template` at `2b72202`. It carries no synced files (`.agents/`, `.claude/`, `.cursor/`) until its first sync, and is MIT licensed (`LICENSE`, `"license": "MIT"`), as the other add-ons are, ahead of the general decision from UAMS legal in `UAMS-Web/uams-statamic#261`.

**Why.** The decision on UAMS-Web/uams-statamic#1608 gives logo lists their own add-on. The shared rules and skills reach a repository by onboarding it to the sync in `UAMS-Web/uams-claude-skills`, not by copying a snapshot that goes stale. A public package needs a declared license, and matching the sibling add-ons keeps one license across them; the file can change if UAMS legal decides otherwise.

**Rejected.** Snapshotting the synced files into the template: every new add-on would begin with a stale copy that conflicts with its first sync pull request. Waiting for UAMS legal before declaring a license: the package cannot be listed without one.

**Companion.** `UAMS-Web/uams-statamic#1606` and `UAMS-Web/uams-statamic#1608`.

## 2026-11-29: The add-on takes the three collections' blueprints, the Logo List block and its scopes; asset and footer code stays in the site (UAMS-Web/aether-logo-list#5)

**Decision.** `aether-logo-list` serves the blueprints of `logo_list_items`, `logos_item_categories` and `logos_item_labels`, the `uamsweb_block_logo_list` fieldset and its two views, the `logo_items_in_categories` and `logo_items_with_labels` scopes with the `EntryReferenceFilter` and `EntryReferenceIds` helpers they use, and the `FlattenLogoOrderValues` listener. It registers the block with `aether-page-builder` unless the page builder already registers that handle, so it works with the v0.1.0 page builder (which still ships the block) and takes the block over once the page builder drops its copy. `FooterLogoResolver`, `BrandLogoRasterizer`, `LogosBlueprintOptionLabels`, the `FooterLogo`, `GetSchemaLogoUrls` and `LogoRasterFallback` tags and `PruneLogoAssetMetadata` stay in the site. Every handle, route and collection definition is unchanged.

**Why.** The moved files read or write only the three collections' entries. The files that stay serve the site's footer, schema output and logo assets (the `logos` and `logos_unrestricted` asset containers), which are not the collections' code and are read by code that stays in the site. The helper pair is copied rather than shared because `PeopleInGroups` in the site also uses it; one shared copy needs a place both add-ons can require, which is a separate change.

**Rejected.** Moving the footer and schema logo code with the collections: it is read site-wide, and the add-on would then have to be installed for every site's footer to render. Registering the block unconditionally: the registry refuses a second fieldset for a handle, so the add-on would fail to boot against the page builder release that ships the block. Waiting for a page builder release before moving: it would hold this change on a release the owner cuts.

**Companion.** `UAMS-Web/uams-statamic#1606`, `UAMS-Web/uams-statamic#1608` and `UAMS-Web/aether-page-builder#6`.

## 2026-12-14: The `statamic/cms` floor is the oldest release the tests run on (UAMS-Web/aether-logo-list#95)

**Decision.** `composer.json` requires `statamic/cms` `^6.43.2`.

**Why.** `uams-web/patches-statamic-cms` requires one exact `statamic/cms` release, so the lowest-version compatibility job installed 6.43.2 and nothing older was ever tested. The constraint now matches what is tested.

**Rejected.** Keeping `^6.35` and having that job install without the patch package. Keeping both and renaming the job to say what it tests.

**Companion.** `UAMS-Web/aether-logo-list#95` and `UAMS-Web/aether-logo-list#100`.

## 2026-12-14: The add-on always registers the Logo List block, and requires page builder 0.2 (UAMS-Web/aether-logo-list#93)

**Decision.** `composer.json` requires `uams-web/aether-page-builder` `>=0.2 <1.0`, and the add-on registers `uamsweb_block_logo_list` without first reading the page builder's list of the blocks it ships. This replaces the conditional registration recorded on 2026-11-29.

**Why.** `v0.2.0` is the first page builder release that does not ship the block. With no newer release naming it, the path to the list could be wrong without any test failing, which the weekly mutation pass reported as five untested mutants.

**Rejected.** Keeping the guard and testing it against a list that names the block: it keeps support for `v0.1.x`, which the floor now excludes.

**Companion.** `UAMS-Web/aether-logo-list#93`.

## 2026-12-28: `Enable Links to Organizations?` applies to a grid (UAMS-Web/aether-logo-list#141)

**Decision.** The setting decides whether an item is linked in the grid layout as it does in the vertical list: an item is linked only when the setting is on and the item has a link. The setting defaults to off.

**Why.** In the plugin this add-on replaces (`UAMSWP-Logo-List` `v2.0.3`, read, not run) an item is linked only when the setting is on and the item has a link, in both layouts. The importer copies the setting, so applying it in a grid keeps an imported grid as it was on the old site.

**Rejected.** Hiding the setting for a grid, so a grid always links: imported grids with the setting off would gain links the old site never had. Cost accepted: a grid left on the default (off) loses its links; the change itself is `UAMS-Web/aether-logo-list#148`.

**Companion.** `UAMS-Web/aether-logo-list#141`.
