# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project follows
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.7.2] - 2026-12-27

Safer statements on a live site.

### Fixed

- `db:tune` and `db:untune` wait at most 30 seconds for a table lock. A change that cannot get it is reported as failed and can be run again. The session's `lock_wait_timeout` is restored afterwards.
- `db:untune` reads statistics again on the tables it changed when the database has a table prefix.

## [1.7.1] - 2026-12-26

### Fixed

- `db:tune` names each change the data blocks, with the reason, and points at `db:doctor`. It said
  `Nothing to apply.` or counted what it applied, so a unique index that duplicate rows kept out
  went unnoticed. The exit code is as before.

## [1.7.0] - 2026-11-19

### Changed

- `db:tune` applies the curated changes first, reads the schema again and only then works out
  which indexes are redundant. Before, a drop that counted on a new index ran even when that
  index failed to build, and the table could be left with neither. Such a drop is now printed as
  `skip`, and the command exits 1. `db:doctor` and `--dry-run` still show the drops against the
  schema as it will be after the additions.
- An index is redundant only when its columns, with the primary key InnoDB keeps after them, lead
  another index with the primary key after it. `(parent)` reads a parent's rows in id order and
  `(parent, deleted, published, menuindex)` does not, so the first is no longer dropped for the
  second. On a stock schema the derived drops go from eight to one, `user_settings_user_index`.
  `aliasidx`, `parent`, `pub` and `pub_unpub` on `site_content` stay, and so does
  `closure.ancestor_depth` on a site that took it before 1.5.0. Fulltext indexes and indexes with a
  descending or functional key part are never called redundant and never make another redundant.

### Fixed

- `db:tune` creates `tune_changes` before it changes anything and records each change before it
  runs it. A change that cannot be recorded is not applied, and one whose statement fails is
  taken off the record again. A record left by a run that stopped in between is read as stale by
  `db:untune`, which drops it and runs nothing. A run that applied nothing leaves no empty table.

## [1.6.0] - 2026-10-13

### Added

- `site_content.children_template`, in the core tier: `(parent, template, deleted, published,
  menuindex)`, which a listing of a folder's children by template walks in the manager's order. On
  half a million products the menu of a section holding 127 000 of them took 238 ms without it and
  under a millisecond with it. `qmedia-by/support` added the same index from a migration of its own,
  under the name this rule takes, so a site that has it is left as it is.

## [1.5.0] - 2026-10-13

### Changed

- The closure table gets one index in the `core` tier that covers a read by ancestor and depth
  with the descendant in it: `(ancestor, depth, descendant)`, `tune_closure_ancestor_depth_descendant`.
  It replaces `closure.ancestor_depth`, which indexed `(ancestor, depth)` in `extended` and left the
  descendant to a lookup in the table. An index of the same columns a package added under its own
  name counts as present, so nothing is added twice. A site that took the old index keeps it in the
  journal, and the next `db:tune` drops it as covered by the new one.

## [1.4.0] - 2026-10-01

### Added

- A template that names no controller no longer writes `<namespace>BaseController not exists!`
  into `event_log` where `ControllerNamespace` holds no `BaseController`. Evolution looked for one
  on every view of such a page — 270 entries in nine days on one shop, all for the two templates
  of its reviews — and drew the page the same whether it found one or not. The package wraps the
  template processor and runs it without the namespace for that page alone. A template that names
  its controller, a namespace with a `BaseController`, and a document with no template, whose
  `Blank` controller is looked up in the namespace, go through as before.

## [1.3.3] - 2026-10-01

### Fixed

- `db:tune` keeps to the tables Evolution ships. Its search for redundant indexes walked every
  table under the prefix, so on a site where other packages had installed theirs it dropped
  indexes their migrations made — thirteen across six tables on one shop — and a package's
  rollback drops what it made by name: taking that package back out stopped halfway on an index
  already gone. A site that took such drops keeps them in the journal, and
  `db:untune --only=<table>` puts them back.

## [1.3.2] - 2026-09-01

### Changed

- The code is unchanged from 1.3.1. Packagist names, for every version of this package, a commit
  the repository no longer holds: the tags were moved and the metadata kept the commits they used
  to point at. GitHub still serves such a commit by its sha, so an install goes through today and
  fails on the day GitHub collects it. A new tag is a version Packagist reads fresh, so `^1.3`
  resolves to a commit the repository has.

## [1.3.1] - 2026-08-28

### Changed

- The Packagist keyword is `evolution-cms`, the spelling the rest of the family publishes under;
  this package alone said `evolutioncms` and fell out of the neighbouring search results. The
  code is unchanged from 1.3.0.

## [1.3.0] - 2026-08-27

### Changed

- `db:tune` and `db:untune` read the statistics again on every table they changed, in one
  `ANALYZE TABLE`, instead of advising it. An index the optimizer has no statistics for is one
  it may decline to use, so a change without them is applied but not necessarily in effect.
  `--no-analyze` leaves them alone.

## [1.2.0] - 2026-08-27

### Added

- Rules for the tables the first ruleset walked past. `active_users`, whose who-is-online list
  is swept by `lasthit` and whose primary key starts at the session id. `site_plugin_events`,
  `user_role_vars`, `site_module_access` and `site_module_depobj`, each carrying nothing but a
  primary key that leads with the column nobody asks by. And the name lookups on the six
  element tables, which the site cache answers at runtime and nothing answers while it is
  being rebuilt.
- `db:doctor` reports columns that cannot point at what they point at: `site_content.parent` is
  a signed `int` against an `int unsigned` `id`, and it is not alone. It reports and stops
  there — a column type is changed by rewriting the table, which is not what this package does,
  and the mismatch is why the schema can carry no foreign keys.

### Fixed

- The record table is created with the collation the rest of the schema uses rather than the
  database default, and one created before this is converted in place. A table this package
  leaves behind should read like the schema around it.

## [1.1.0] - 2026-08-27

### Changed

- `db:untune` reads a record the schema has moved past as stale rather than failing on it.
  Every undo statement now carries the index it expects to find, or to still be missing, and a
  record whose index has since been renamed or dropped by something else is reported and
  dropped instead of failing this run and every run after it.

## [1.0.0] - 2026-08-27

### Added

- `db:doctor`, which reports what the live schema is missing and what it carries for nothing.
- `db:tune`, which applies those changes, with `--dry-run`, `--only`, `--tier` and a refusal to
  run anything that blocks writes without `--allow-rebuild`.
- `db:untune`, which puts back what `db:tune` changed — an added index is dropped, a removed one
  is recreated exactly as the schema had it, from a definition read before the drop.
- `db:prune`, which trims the audit logs Evolution never removes from.
- A curated ruleset for the Evolution CE 3 core tables, and a redundancy analysis that derives
  its own drop rules from any schema.
