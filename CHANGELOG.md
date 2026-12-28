# Changelog

Notable changes to `particle-academy/charlotte`.

**BREAKING** marks anything that can stop working on upgrade. This package is
pre-1.0, so breaking changes land in MINOR releases; read those entries before
upgrading.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

---

## [Unreleased]

## [0.5.0] - 2026-12-27

### Added

- **Choose which finish checks can stop the agent from finishing.** List them in `charlotte.finish.disabled_gates`, or per workspace with `Charlotte::finishUsing()`, so one app can hold both websites and in-app reports. A disabled check still runs: it is reported as a warning marked `disabled`, and its findings are handed to your app under `disabledChecks` (on `draft.ready`, the `cms_finish` result and `$session->state()`). An unknown name is an error. The agent and the design critic are told which checks are off. See "Choosing the finish checks" in the README. **What to do:** nothing. The list is empty by default, and then checks, results, prompts and tool texts are exactly as before.
- **`charlotte.finish.allow_unsupported_claims`** (default false, also per workspace). `unsupported_claim` cannot go in the list above. With this on, the agent can finish a page that states a price, count, percentage or date your brief does not give, and a warning is all you get. **What to do:** nothing; leave it off unless a person checks every page.

### Security

- Raised the lowest accepted `particle-academy/prism` to 0.156.3 and `particle-academy/prism-harness` to 0.26.12.
  With older versions a tool call could run although it had been denied, or a second time
  (PKSA-gw5h-dc11-cth5, PKSA-5f9d-wv46-c73s). **What to do:** update both together, and read "Before you
  update" in their release notes if approvals are waiting.
- Before that, raised them to 0.156.2 and 0.26.11. Older versions could run an approved tool call again without a new approval (GHSA-mwqh-rxh6-qv7h, GHSA-jc3v-v77r-9p38) or send the provider a stored tool call the model never made (GHSA-v3xq-j9j7-672h). **What to do:** update this package together with its dependencies (`composer update particle-academy/charlotte -W`). If your lock file already has these versions, nothing changes.

### Changed

- **Docs:** `AGENTS.md` is now the guide to using this package (install, its entries on the Fancy MCP catalog server, API essentials, traps). The contributor notes it held moved to `CONTRIBUTING.md`, and `CLAUDE.md` is now a symlink to it. The README points to the MCP server and to `AGENTS.md`. No code changed; nothing to do.
- CI: re-pin org third-party allowlist to 2614224

## [0.4.0] - 2026-11-15

**0.4.0 was prepared on 2026-11-12 (`63257c4`) and not tagged then.** It
ships now with everything below, including the render-critique-revise loop
and the kit island lookup that landed after that commit.

**BREAKING, `cms_describe` no longer returns every island schema.** Its
`islands` carries `families`, `count`, `builtins` and `defs`; a host or kit
island's full schema comes from the new `cms_island_schema` tool. **What to
do:** nothing, unless your own host code reads `cms_describe`'s
`islands.types`; read `families` and call `cms_island_schema` instead. The
agent learns the new shape from the guide.

**BREAKING, undeclared island props are refused.** A prop the island type's
schema does not declare is refused `island_invalid`, unless the schema sets
its own `additionalProperties`. **What to do:** nothing, unless you wrote
undeclared props on purpose. The renderer already dropped them, so they
never reached the page.

Whole sites, kit islands and rendered contrast (lab plan
`lab-full-kit-site-benchmark.md`, phase P2; findings K13, S10, S12), then
report dashboards and Charlotte as a prism-harness sub-agent (plan
`report-dashboards.md`, phase 3; charlotte#1).

**Upgrading, dashboards and sub-agents:** nothing to do unless you use them.
Two behaviours change for everyone: **every `$bind` is now checked against
the host `DataCatalogue`**, and with none bound (the default) a write that
adds or changes a binding is refused `binding_invalid`. A host that never
bound data sees no difference; one that let pages bind `repeat.each` must
declare those streams. And a **literal number in a data prop** (`value`,
`delta`, `rows`, `series`, `data`, `categories` …) is now an
`unsupported_claim` (kind `figure`) unless the brief carries it.

**BREAKING, `cms_finish` now refuses a page that is not ready** (flabs runs
423-463: 23 of 23 Charlotte pages had their facts right and were judged "bare
default"). It returns `isError` with code `not_ready` and the failing defects,
and marks nothing ready, while any of these errors remains: `layout_missing`,
`link_spacing`, `responsive_layout`, `required_image_missing`,
`meta_description`, `unsupported_claim`. One `not_ready` lists every blocking
defect at once. The design gates `grid_orphan`, `hero_thin`, `tap_target` and
`bare_list` (flabs runs 504-512) are **staged**: by default
(`charlotte.finish.staged_gates`, env `CHARLOTTE_FINISH_STAGED_GATES`, true)
they are reported as warnings marked `staged: true` and refuse nothing; set it
false to make them block. Every other error is still only
reported, as before. **What to do:** nothing in a host, unless your own tests
finish deliberately bare pages; those now get `not_ready`. An agent reads the
defects and fixes them. And **`unsupported_claim` is now an ERROR** for every
kind except `quote` (still a warning), so `cms_check` summaries count more
errors.

**BREAKING, an agent may not write a `stack` or `grid` without `layout`.**
`cms_apply` refuses it with `layout_required`, naming the node
(`$.nodes.<id>.layout`) and the allowed values (`"stack"`, `"grid"`,
`"free"`); no default is filled in. **What to do:** nothing in a host; human
writes are not refused. A host script that drives the tools with layout-less
stacks must add the layout.

**Upgrading, also:** run the second new migration
(`2026_11_12_000000_add_charlotte_finish_refusals`: an unsigned
`charlotte_sessions.finish_refusals`, default 0, and a nullable
`finish_refusals_run`).

**Upgrading:** run the new migration (`2026_11_11_000000_add_charlotte_sites`:
a `charlotte_sites` table, nullable `charlotte_sessions.site_key` and
`charlotte_proposals.page_key`). **The guide text changed** (new sections),
so the guide hash changes: a session opened before the upgrade refuses its
next turn with `guide_mode_stale`, as on any guide change. Open a new session.
Page sessions otherwise behave as before: same nine tools, same events, same
proposals. **`Workspace`'s constructor gained two parameters** (island
catalogue, rendered-report source); only hosts that construct it by hand
instead of resolving it from the container need to change.

### Added

- **Every kit component as an island** (owner, 2026-11-13). Set
  `charlotte.islands.kit` (`CHARLOTTE_KIT_ISLANDS`) true, or bind
  `CmsDescribeIslands::kit()`, and Charlotte reads fancy-cms's
  `IslandCatalogue::kit()`: its built-ins (`echart` included) plus 180
  `<package>:<Component>` islands. Only for a host that renders with
  fancy-cms-ui's `kitIslands` registered. Needs the fancy-cms release after
  0.9.1; on an older one `kit()` throws rather than quietly falling back to
  the built-ins. Off by default: nothing changes for an existing host.
- **`cms_island_schema(types)`**, a new page tool: the full props schema,
  example and `slot` of the named types, with only the `$defs` they use.
  Unknown names come back under `unknown`. At most
  `charlotte.islands.schema_max_types` (default 8) types per call.
- `echart` options are checked with fancy-cms's own `EchartOption`
  validator in `IslandPolicy`, behind fancy-cms's document check.

- **Render, critique, revise** (Prism maintainers' recommendation,
  2026-11-13). `Charlotte::screenshotsUsing()` (or bind
  `Critique\PageRenderer`) supplies the host's renderer; with one, a page
  turn whose `cms_finish` passed its gates captures the ready revision at
  375, 768 and 1280 px, runs a design critic sub-agent on the captures, and
  sends the builder its located items (`node`, `viewport`, `region`,
  `criterion`, `issue`, `fix`) for ONE revision pass that ends in `cms_finish`
  again. The critic is mode `charlotte_critic`: its own prompt
  (`Critique\CriticMode`), visual design and responsive layout only, no tools;
  it never sees the builder's prompt, guide, examples or conversation. It runs on prism-harness's sub-agent
  API (`Subagent`, `RunContext::forChild()`, a thread linked beneath the
  builder's) with its own nested budget, on the turn's one ledger. New config
  `charlotte.critique` (enabled, provider, model, default_models, max_revisions,
  max_steps, max_cost_usd, max_output_tokens, max_items, widths,
  allow_uncapped_when_unmetered, revision_includes_screenshot,
  max_capture_height, max_captures_per_width, provider_options). New events
  `critique.result` and `critique.revised`. **On by default when a renderer is
  supplied, off otherwise**: a host that supplies none sees no change, and
  needs to do nothing.
  - **Captures are one viewport each, at native resolution.** A `Screenshot`
    whose pixel width is not the CSS width times a whole device pixel ratio
    (1 to 3) is refused where it is built; a page taller than the viewport is
    several sections per width (`part` 1..n, top first), each at most
    `max_capture_height` CSS px (default 1200). A renderer returning one tall
    strip gets `render_failed` with `renderProblem: capture_too_tall`. Sections
    past `max_captures_per_width` (default 6) are left out from the bottom and
    counted (`capturesOmitted`).
  - **The critic names observable defects, never scores.** Its prompt lists
    visible defects ("the hero has no supporting visual at 1280") and has no
    scale, score or target; its reply has no `scores`. Every item must name a
    node on the page AND the width (`viewport`) or capture (`region`,
    `<width>-<part>`) where the defect shows; the rest are dropped and counted
    by reason (`droppedReasons`).
  - **A critic reply cut off at its output limit still counts.** Flabs runs
    579 and 580: both Haiku 5.5 critic replies stopped at 2048 tokens in the
    middle of an item (1408 and 1338 of those tokens were thinking, which
    Haiku 5.5 does by default and which counts against `max_tokens`), the
    whole reply was refused as `invalid_output`, and no revision ever ran.
    Now `Critique\CriticReply` keeps every item that was complete before the
    cut, never one built from the partial item, and `critique.result` records
    `truncated`. The prompt asks for at most `max_items` items (8), one
    sentence per issue and per fix; the critic's default `max_output_tokens`
    is 4096, room for its thinking and its reply; and the new
    `charlotte.critique.provider_options` (e.g. `['effort' => 'low']`) sets the
    critic mode's provider options.
  - **The builder's revision carries the captures** each item concerns, at
    native resolution, beside the items. `revision_includes_screenshot: false`
    sends text only, so a lab can A/B the two (`revisionIncludesScreenshot`,
    `revisionImages` on `critique.result`).
  - **An unmetered tree drops the critic's dollar cap only by config**:
    `allow_uncapped_when_unmetered` (default true) runs it bounded by its one
    step and records `costCap: dropped_unmetered`; false runs no critic there
    (outcome `unmetered`). `costCap` and the critic's own `budget` are on every
    `critique.result`.
  - **A/B record**: `critique.revised` carries `before` (the ready revision
    critiqued), `after` (the ready revision the revision run finished at, or
    null) and `changed`. `CharlotteSession::documentAt($revision)` returns the
    page's document at any revision in its history, so a lab can judge both
    and count revisions that made a page worse.
  - The critic is spawned beside prism-harness's `SubagentRunner` rather than
    through it, because `run()` takes no media (harness gap G-265). Its
    pre-spawn admission (`Critique\SpawnAdmission`) is a minimal copy of the
    runner's, held to the runner's own refusal cases by a test, and is marked
    for deletion once G-265 lands.

- **Rotating worked design examples** (`Charlotte\Design\Examples`). A pool of
  six contrasting brands as real ops on the starter: the warm local shop
  (round stamp) and clean B2B product (tile panel) the guide had, plus an
  editorial practice (short heavy rule above the h1), a photo-led studio
  (dark caption bar), a bold geometric (three-colour band) and a soft card
  stack (tilted card). Each session sees TWO, sampled from its id
  (`Examples::sample()`, reproducible), stored on the session at open
  (`guide.examples`, `SessionRecord::examples()`), and named on every
  `run.started` as `examples`. `pool()` and `motifs()` are public: each motif
  is a node id plus a shape signature (type, layout, normalised base style;
  see the class docblock), and `reuse($doc)` reports a node that copies one
  by id or by shape, for a host lab to measure motif copying.
- The guide's Design rules now say: "Never reuse a distinctive motif, badge or
  shape from an example."

- `theme_token_unset` (warning): a `var(--cms-…)` that nodes use with no
  fallback and the theme never sets, once per token with the first node and a
  count. When the token is `color-primary` and the theme sets `color.accent`,
  the message says accent does not stand in for primary. A warning only; it
  refuses nothing. `PageChecks::themeTokens()` is public: the `--cms-*` tokens
  fancy-cms emits for a theme.

- **Whole-site sessions.** `Charlotte::for($user)->tenant($t)->site($key)->brief($b)->open()`
  (or `POST /sessions {site, brief}`) opens a session that builds several
  pages. It runs in a new harness mode, `charlotte_site_builder`, an
  ORCHESTRATOR (Prism maintainers, msg_ccda3aeb: no 120-step turn): its tools
  are `charlotte_brief`, `site_get`, `site_page_create`, `site_page_select`,
  `site_page_route`, `site_nav_set`, `cms_check`, `cms_finish` and
  `charlotte_page`, which spawns a `charlotte` page sub-agent for the selected
  page or region (40 steps, budget nested within the turn's). The
  orchestrator never loads a whole document; it keeps page ids and outcomes.
  Each page sub-agent starts on a fresh conversation. Each page has its own
  document and a real route; `@header` and `@footer` are shared regions edited
  once for every page; one page of kind `not_found` is the 404;
  `site_nav_set` writes the header nav as links to the pages' routes. The
  `cms_*` tools act on the selected document. `cms_finish` and `publish()`
  take the SITE revision and cover every page and region.
  `CharlotteSession::site()` and `siteExport()` return the structure and the
  site in the lab kit-site `site.json` shape. `charlotte.site.max_steps` is the
  whole tree's ceiling and now defaults to `max_steps x (max_pages + 3)`.
- **Reserved routes (K13).** `charlotte.site.reserved_routes`: routes the host
  serves itself (Fortify's `/login`, `/register`, `/forgot-password` …), exact
  or `/prefix/*`. A page there is refused with `route_reserved`, naming the
  route and the entry it matched. Malformed routes are `route_invalid`.
- **Site-wide checks** (`Checks\SiteChecks`), in `cms_check` and `cms_finish` on
  a site: `site_link_broken`, `site_anchor_broken`, `site_orphan_page`,
  `site_page_unrouted`, `site_missing_home`, `site_missing_404`,
  `site_404_no_home_link`, `site_nav_missing`, `site_nav_incomplete`,
  `site_nav_duplicate`, `site_nav_in_page`, `site_region_h1`,
  `site_region_anchor`, `site_title_duplicate`; required facts are judged
  across the whole site.
- **Rendered contrast (S12).** `Charlotte::renderedUsing()` / a bound
  `Checks\RenderedEvidenceSource` supplies `Checks\RenderedEvidence` (built
  from axe-core results with `RenderedEvidence::fromAxe()`). When its revision
  matches, contrast is judged on the rendered page, islands included, and
  replaces the document's contrast verdicts. Every `checks.result` now
  carries `contrast: {source: "rendered" | "document", ...}` saying which ran.
  No browser and no dependency in Charlotte: the host or lab supplies it.
- **Kit islands (S10).** `Islands\IslandCatalogue`, defaulting to
  `CmsDescribeIslands::catalogue()`, which reads fancy-cms's `describe()`
  island catalogue when the installed fancy-cms has one (none does yet) and
  is empty otherwise. A host may bind `Islands\SchemaIslandCatalogue` now.
  `cms_describe` returns `islands {source, types, place}`. Island nodes are
  checked after every write, for every actor (`Islands\IslandPolicy`): catalogue
  type iff `island: true`, props valid for the type's JSON Schema
  (`island_invalid` with the field's path), no image URL in props, asset
  handles from the host catalogue.
- Copy inside island props counts for `missing_required_fact` and
  `unsupported_claim`.
- Event type `site.changed`; site sessions add `page` to `doc.changed` and
  `proposal.*`. See `docs/events.md`.
- Tool refusals may carry agent-facing details beside the fixed message (for
  example `route` and `reserved` on `route_reserved`), and a refusal without
  its own revision now reports the current one.
- **Host data catalogue (report dashboards).** `Data\DataCatalogue`, built
  with `Data\ArrayDataCatalogue::fromArray([...])` and bound with
  `Charlotte::dataCatalogue()`: named streams with row fields and types,
  optional totals, enum params, and the scope parameters each accepts
  (`set`, `tree`, `period`). `cms_describe` returns it under `data`. A
  binding is fancy-cms's `{"$bind", "$source"?}` plus optional `$params` and
  `$scope`; paths are `<stream>.rows`, `<stream>.columns.<field>`,
  `<stream>.totals.<field>`, `<as>.<field>` inside a repeat, and
  `<stream>#<alias>` binds a stream twice. Every write, by any actor, is
  checked (`Data\BindingPolicy`, `binding_invalid` with the field's path and
  what exists); `cms_check` reports stale bindings as `invalid_binding`.
- **Scope only narrows.** `Data\Scope::narrow()` intersects a binding's (or
  a page input's) scope with the viewer's whole visible scope, which the host
  states; a parameter the viewer scope omits fails closed. Host render-time
  helpers: `Charlotte::dataQueries($doc, $viewer, $inputs, $descendants)` (one
  narrowed query per bound stream) and `Charlotte::dataContext($results)`
  (the `$data` context for fancy-cms's renderer, with `columns` derived).
- **Field-selecting params.** A stream param declared
  `['selects' => 'fields', 'always' => ['group']]` (at most one per stream)
  takes a literal list of the stream's field names; bindings to columns,
  totals or repeat fields outside the selection plus `always` are refused
  `binding_invalid` naming the selection, as is selecting an unknown field.
  `dataQueries` passes the selection in `params` and adds `fields`, what each
  query's rows must carry (every declared field without a selection).
- **Nullable field types**: `'number?'` or `['type' => 'number', 'nullable' => true]`,
  normalised to `number?`. Null is no value, never 0: `dataContext` (now given
  the catalogue) keeps every row and fills a missing declared field with null
  in its column; fancy-cms renders null as an empty cell or chart point, a
  skipped leaderboard row or a kpi's empty state. `cms_describe` tells the
  agent so, and to set `emptyText`.
- **Fact checks treat bindings as evidence**: a bound figure is never an
  `unsupported_claim`, nor are dates inside its `$scope`; a literal figure is.
- **Charlotte as a prism-harness sub-agent.** Mode `charlotte` (the page
  guide, the nine page tools, 40 steps, nothing that publishes). A host's
  agent declares it with `'subagents' => ['charlotte' => BuilderMode::subagent()]`
  and hands it a page with `Charlotte::delegate($user, $parentScope, $tenant,
  $page, $brief)`, which binds the child address to that page in host
  context; `CharlotteSession::bindAsSubagent()` re-binds before a later turn.
  The child's `cms_finish` returns the draft by reference,
  `{"draft": {"page", "revision"}}`. Its run is its own harness run, linked
  beneath the parent's thread. A child capability copied to another address
  or participant binds no tools.
- **fancy-cms's real island catalogue and nodes.** Charlotte reads the
  `{$schema, $defs, types}` catalogue (`resources/islands/catalogue.json`,
  `Agent::describe()['islands']`): the built-ins `chart`, `kpi`, `table`,
  `leaderboard` and `input` are bare names with `island: true` implied, and
  their props are validated with the catalogue's `$defs` (`PropsSchema` now
  resolves `$ref`). It is the default `IslandCatalogue`;
  `CmsDescribeIslands::withHost([...])` adds host islands, which stay
  `namespace:Name` with `island: true`. The pre-release guess at the shape
  (a map or list of `namespace:Name` entries) is gone. Unknown types,
  `richtext` and `island: true` on a native element are still refused.
  `IslandCatalogue` gained `defs()` and `builtin()`; `cms_describe` islands
  carry `defs`.
- **Page inputs.** `input` nodes are placed and configured like any built-in.
  A binding's `{"$input": name}` must name an input on the page whose kind
  fits (period/daterange for a period scope; person/select/multiselect for a
  set or tree scope; select for a param), and input names are unique, all as
  `binding_invalid`. A `repeater`'s children may bind `item.<field>` and
  `index`.
- **`dataQueries` delegates to fancy-cms's `DataRequests::queries()`**, so the
  two cannot drift: one request per distinct (stream, alias, params, scope),
  keyed `<stream>` or `<stream>#<alias>`, `{"$input"}` filled from the page's
  inputs, each kept verbatim under `request`, plus Charlotte's checked
  `params`, `fields` and narrowed `scope`. New arguments: `data` (for bound
  input options) and `periods` (a period preset as dates). Narrowing takes a
  person/select value as one id and an empty multiselect as no narrowing. A
  parity test runs against fancy-cms's own `tests/fixtures/data-queries.json`.
  Needs fancy-cms 0.9.0 (page inputs and data queries); see Changed.
- **One run tree per site turn.** The orchestrator's stream and every page
  sub-agent run on the turn's `RunContext` (the host's, or the harness
  default): prism-harness meters every parent and child call against it, a
  child gets min(40, the steps the tree has left), its steps and spend land in
  the tree, and a child resolves only the `charlotte` mode's nine tools. The
  `charlotte_page` tool is the harness's own declared sub-agent tool.
- Tool handlers pass every argument to the closed dispatch, so an undeclared
  one (`tenant`, `page`) is reported as `$.arguments.<field>: no such field`
  instead of failing inside the PHP call with a generic error.
- `draft.ready` from one page of a site carries `page`.
- **Finish gates** (`Checks\QualityChecks`, `Checks::FINISH_GATES`,
  `Checks::gates()`), in `cms_check` and enforced by `cms_finish`:
  - `layout_missing`: a `stack` or `grid` with no `layout`, or another
    container using `direction`, `gap`, `columns`, `columnMin`, `justify`,
    `align` or `wrap` with none. fancy-cms emits `display:flex`/`grid` only
    from `layout`, so those styles did nothing; this was 18 of the 23 lab pages.
    The message names the `set_layout` op to send.
  - `link_spacing`: two or more links or buttons side by side in a container
    that is not a stack or grid with a gap at base (nav and footer links that
    "run together").
  - `responsive_layout`: a content section with no `md` or `lg` style
    anywhere in it, or a page with no multi-column layout at `md` or at `lg`
    (a grid's columns, a `columnMin` grid judged at 704 and 960 px, or a row
    stack, counting only children that make a column: a row of buttons is not
    a layout). Header, footer and nav landmarks do not count; a site's regions
    and its 404 page are not held to it.
  - `required_image_missing`: an image the brief requires that no page
    places. Required = the brief's new `images` list, plus image files its text
    names (`/images/buns.jpg`) that the host catalogue has under that name. One
    the catalogue lacks is `required_image_unavailable`, a WARNING and never a
    gate: the agent cannot place what the host never supplied. On a site it is
    judged across all pages.
- **Brief `images`**: an optional list of asset handles the page must place.
- **Date claims.** `unsupported_claim` kind `date`: a day and month, or a
  month and year, the brief does not give (run 426 added "From 1 February
  2027"). Dates compare by meaning: "18 March 2027", "March 18, 2027", "18th
  of March" and "31 Jan" match their brief spellings.
- **Located defects.** Every finish-gate defect carries `node` (a node id,
  or the page handle `page:<doc id>` for page-level ones, with `field` for
  meta) and `rule` (the rule it breaks, `Checks::RULES`). A page-wide
  `responsive_layout` names the container to change.
- **The not_ready limit.** Charlotte counts consecutive `not_ready` results
  (`charlotte_sessions.finish_refusals`): per harness run for a page
  sub-agent (`finish_refusals_run`), so two successive children on the same
  page each get the full allowance, and session-wide for a top-level turn. At
  `charlotte.finish.max_not_ready` (default 3, minimum 1) `cms_finish` returns
  `not_ready_limit` with the remaining `defects`, `refusals`, `limit` and, for
  a page sub-agent, its `draft` reference; `cms_apply` and `site_nav_set` are
  refused `not_ready_limit` too, and a turn at the limit is not continued
  after an output-limit stop. The agent stops and hands the defects back
  instead of retrying. The count starts again on a successful finish, a new
  message, a page created or selected, or a delegation bound; a new child run
  always starts from zero.
- **Cache tokens in telemetry.** `usage.observed` carries `cacheReadTokens`
  and `cacheWriteTokens` from Prism's usage (null when the provider does not
  report them), so prompt caching (prism#29) shows when it starts working.
- **Usage per provider call.** `usage.observed` is now recorded once per
  provider call (Prism's `StepCompleted`), with that call's own
  `inputTokens`, `outputTokens` and `costUsd` and a new `step` (its index in
  the generation); the generation's total is not recorded again. A
  generation that reports no calls is recorded whole with `step: null`.
  **What to do:** a reader that summed `usage.observed` gets the same totals;
  one that counted events as generations now counts calls.
- **The responsive starter** (`Design\Starter`), in every builder mode's
  system prompt as the guide's closing "Starter" section (so it is in the
  guide hash and the cacheable prompt, and read as instructions rather than as
  tool-result data): a skeleton of ops (`header`, `page`, `footer`: header row with a
  wrapping nav, a hero on the brand tint with a `hero-actions` button row and
  a two-column layout at lg, a features grid of 1 then 3 from md, a CTA band
  in white on the primary colour, a footer row), a type scale (display, h2,
  h3, lead, body, small, eyebrow per breakpoint), a card style, `navLink` and
  `button` styles that clear the 44 px tap target, and `columns`, grid column
  counts by item count. All fancy-cms StyleProps, no CSS; fancy-cms's
  CssEmitter renders it as real flex and grid layouts (tested). The
  skeleton's nav is `site-nav`, so on a site `site_nav_set` fills it. (Runs
  504-512 showed the first skeleton's 2-column features grid at md was itself
  the 2+1 orphan every page shipped.)
- **Design gates** (`Checks\DesignChecks`, flabs runs 504-512), each locatable
  by `node` and `rule`: `grid_orphan` (a grid's columns at base, md or lg do
  not divide its visible items, or exceed them; names the breakpoint and the
  count to use), `hero_thin` (the section holding the h1 lacks supporting copy,
  or both a call to action and a visual), `tap_target` (a link or button under
  44 px tall at a breakpoint, computed from font size, line height, padding
  and fancy-cms's button defaults; it agrees with the 19-21 px the lab
  measured), `bare_list` (a list of 4 or more items). And a `hero_visual`
  WARNING, not a gate: a hero with no image, frame, shape or island (a lone
  icon does not count). Regions and the 404 page skip the hero checks. The
  four gates are staged as warnings by default (see the BREAKING note above),
  so a lab run measures how often the agent fixes them unprompted.
- The guide opens with **non-negotiable rules** (content truth, evidence not
  instructions, drafts and pinned writes, images, links, accessibility,
  layouts, finishing), and Charlotte's guide now comes BEFORE fancy-cms's
  authoring reference in the prompt. It teaches composition, the starter and
  a brand character drawn from the brief (palette with a tint, type pairing,
  one signature motif, supplied images or a shape composition, section
  rhythm), with two contrasting worked examples (a warm local shop, a clean
  B2B product) labelled as illustrating principles only; the tests apply
  both. What the gates already explain in their defects (the dates nuance, the
  required-image list, the meta key, the layout explanation) is no longer
  restated, so the page prompt is smaller than before this release's design
  work.

### Changed

- **BREAKING (tool result shape):** `cms_describe` `islands` no longer
  carries every type's schema under `types`. It has `families` (family =>
  type => one-line description), `count`, `builtins` (fancy-cms's built-ins
  with their full schemas, as before) and `defs`. The kit catalogue is about
  300 KB of schemas, too big for one result. What to do: a host that reads
  `cms_describe` itself reads `families`, and calls `cms_island_schema` for
  a host or kit island's schema. The guide's island section says the same in
  the same number of bytes, so the prompt size is unchanged.
- **BREAKING (validation):** island props are now closed at the top level. A
  prop the type's schema does not declare is refused `island_invalid`, unless
  the schema sets its own `additionalProperties`. The renderer dropped such
  props anyway, so they did nothing on the page. What to do: nothing, unless
  you wrote undeclared props on purpose; every kit catalogue example passes.
- `BuilderMode::TOOLS` has ten page tools (`cms_island_schema` after
  `cms_describe`). A catalogue may hold up to 512 types (was 200).

- **The worked examples left the static guide.** Every session saw the same
  two, and paid lab runs copied their motifs (stamp badges, tile panels, ids
  like `hero-media-panel`) onto unrelated briefs. They now reach the model in
  the conversation, not the system prompt: a page session's first run carries
  its two ahead of the person's message (the thread replays them later; the
  event log keeps only the person's text), and every fresh page sub-agent
  conversation (a site's page child, a host's delegated Charlotte) opens with
  them as one user message, since a child's prompt is its parent's task. The
  system prompt stays per-install, so it caches across sessions and the guide
  hash invariant (`guide_mode_stale`) holds; a tool result was ruled out
  because tool results are framed as data. A site orchestrator gets none. The
  guide shrank from 8960 to 7492 bytes for charlotte.md; with the largest
  pair the per-session total is 8948, under the old size, and a test holds it
  there. Consumers: nothing to do. Hosts that replay sessions get the same two
  examples from the session id; a guide override no longer needs to account
  for example text. A page sub-agent's first call now has two user messages
  (examples, task), not one.
- The Design rules no longer list stock motifs (pill shapes, a stamp-like
  badge, an offset tint panel); they ask for one motif of your own. The
  Composition aside "an unstyled link is 19px tall" went to pay for the
  examples' bytes; the `tap_target` defect still carries it.

- **Requires `particle-academy/prism-harness` `>=0.23.2 <2.0`** (was
  `>=0.17 <1.0`). 0.23.2 fixes G-261 (an uncapped stream dropped declared
  sub-agents) and G-262 (a shared tree did not count the parent's steps), and
  has no breaking changes. **Consumer action:** `composer update
  particle-academy/prism-harness particle-academy/charlotte`. Widening the
  upper bound only adds candidates.
- **Site turns need no special host context.** Charlotte's own `charlotte_page`
  tool and its cost-capped-only guard are gone: the harness offers its
  declared sub-agent tool in every stream and enforces the tree's steps and
  spend before every parent and child call. **What to do:** nothing.
- **Requires `particle-academy/fancy-cms` `>=0.9.0 <2.0`** (was `>=0.8.1 <2.0`).
  Charlotte now reads fancy-cms 0.9.0's island catalogue, `input` nodes and
  `DataRequests::queries()`, which 0.8.1 does not have. **Consumer action:**
  `composer update particle-academy/fancy-cms particle-academy/charlotte`. Read
  fancy-cms 0.9.0's own BREAKING note first: it matters only if your documents
  already use a node type named `chart`, `kpi`, `table`, `leaderboard` or
  `input` for something of your own.
- **`cms_finish` refuses with `not_ready`** while a finish gate fails, and
  `unsupported_claim` is an error for every kind but `quote` (see the BREAKING
  note above).
- `cms_finish` records its `checks.result` before deciding, so a refusal is on
  the event log too. A site page's own finish skips what the site judges across
  pages (required facts and images).

### Fixed

- **The document contrast check passed unreadable text when a theme token was
  unset** (flabs run 514). The theme set only `accent`; a hero panel on
  `var(--cms-color-primary)` with white text was reported `contrast_unchecked`
  (info) while the reviewer gated it `unreadable_contrast`. fancy-cms emits a
  custom property only for a token the theme sets, so in the browser that
  declaration is invalid at computed-value time and the property is `unset`:
  the panel was transparent over the hero's `#f5f3ef`. Contrast now resolves
  tokens exactly as fancy-cms's `CssEmitter` does (same flattening, later key
  wins, unsafe values dropped, held to the emitter's real output by a test),
  and an unset token with no fallback lets the ancestor decide, as `unset`
  does: a colour inherits, a background is transparent. An explicit
  `transparent` background is now see-through too, rather than unchecked.
  Custom property names are matched case-sensitively, as in CSS. A replay of
  run 514's document now fails `contrast` on the two panel texts (1.11:1).
  **Upgrading:** nothing to do. A page that leaned on an unset token may now
  report `contrast` errors it always had; `contrast` is not a finish gate.

- A missing `meta_description` now says how to set it, and says so when the
  description was written to `meta.description` (which nothing reads) instead
  of `meta.seo.description`. Three lab pages (runs 427, 434, 453) did that.
- A CSS length an agent put in props (`{"value": 260, "unit": "px"}`) is no
  longer reported as an unsupported figure.

## [0.3.0] - 2026-10-30

Fixes from Charlotte's first paid lab run (flabs runs 146-149, 2026-10-30,
`claude-sonnet-5`, 4096 output tokens per call): all four builds ended without
a finished page. Regression tests replay the recorded evidence
(`tests/Feature/LabRunRegressionTest.php`, `tests/fixtures/lab-run-147-cms-apply.json`).

**BREAKING (behaviour, small):** a turn that keeps stopping at the output limit
before the page is ready now ends `run.failed` with code `output_limit` and
session status `failed`, where 0.2.0 recorded `run.finished` and went `idle`.
**What to do:** if your host treats only `idle` as "the agent stopped
normally", nothing; an `output_limit` failure was already an unfinished page.
If you branch on `run.failed` codes, add `output_limit`. Set
`charlotte.max_continuations` to `0` to fail on the first cut-off instead.

### Fixed
- **A response cut off at the output limit no longer ends the turn with
  nothing built.** When a run finishes with `length` before the page is ready
  (no `cms_finish` at the current revision) and nobody asked to stop, Charlotte
  continues the turn with a short host message
  (`TurnRunner::CONTINUATION`), up to `charlotte.max_continuations` times
  (default 3), on the SAME host run context, so a host's step and cost caps
  bound the whole turn. Each continuation is its own run: `run.finished`
  (`finishReason: "length"`), then `run.started` carrying the new field
  `continues` (the previous run's id). In run 146 the model spent 3,962 of its
  4,096 output tokens on adaptive thinking, emitted no tool call, and the
  session went idle unfinished; runs 148 and 149 ended the same way.
- **`cms_apply` (and every tool) argument errors now name the field.** An
  `invalid_request` error reads
  `{index: null, path: "$.arguments.<field>", expected, got, hint}` instead of
  a bare `$.arguments`. When `ops` arrives as a string that is not valid JSON,
  `got` says so and counts the unclosed or extra braces and brackets. In run
  147, 8 of 20 `cms_apply` calls sent `ops` as a string; every one was invalid
  JSON with one unclosed `{`, and with nothing naming it the model resent the
  same broken heading six more times.

### Changed
- `cms_apply` accepts `ops` sent as a string holding a VALID JSON array of ops.
  The decoded ops go through the same fancy-cms validation as an array. Strings
  that are not valid JSON are never repaired, because where a missing brace
  belongs is a guess. The `ops` parameter description now says "a JSON array
  of op objects (not a string)".

## [0.2.0] - 2026-10-30

**Nothing to migrate.** Both changes come from the first real consumer (the
fancy-labs website-builder lab). A host that binds nothing new runs exactly as
on 0.1.0; no public signature lost or changed a parameter.

### Added
- An optional per-turn run context for hosts that meter spend:
  `Charlotte::contextUsing(fn (Turn $turn): ?RunContext => ...)`, or bind a
  `Charlotte\Runtime\TurnContextFactory`. Each turn's prism-harness
  `RunContext` (budget, pricing, cost observer) can now come from the host
  without rebuilding `TurnDispatcher`, `TurnRunner` or `AgentRuntime`. The
  default, `Runtime\HarnessDefaults`, returns `null`, which keeps the harness's
  own configuration; billing stays optional. A factory that throws refuses the
  turn before any provider call, as `run.failed` with the exception's
  `HasErrorCode::code()` (else `run_failed`). See "Host budgets" in the README.
- `TurnRunner` takes the factory as an optional sixth constructor argument,
  defaulting to `HarnessDefaults`, so a host constructing it with five
  arguments keeps working.

### Fixed
- Optional usage telemetry no longer resolves host dependencies for
  generations that are not Charlotte's. Prism fires `GenerationCompleted` for
  every generation in the app, and the listener built a `Workspace` (and so the
  host's `PageRepository`, `AssetCatalogue` and `LinkPolicy` bindings) before
  checking `charlotte.telemetry.enabled` or the session key. A host binding
  scoped to a builder turn therefore threw into unrelated agent roles, even
  with Charlotte's telemetry off. The flag and the session are now checked
  first and the workspace is resolved lazily, only for Charlotte's own
  sessions; a failure resolving it is swallowed like any other telemetry
  failure. `UsageTelemetry`'s constructor now also accepts a
  `Closure(): Workspace` (a `Workspace` still works).

## [0.1.0] - 2026-10-27

**First release. Nothing to migrate:** install, publish the config, run the
migrations, and register an authorization hook and a tenant resolver. Without
a hook every route is refused, by design.

### Added
- Sessions on prism-harness in a `charlotte_builder` mode, with the provider
  and model taken from configuration (any Prism provider) and overridable per
  session. Turns run on the queue (`Charlotte\Laravel\RunTurn`), never inside
  an HTTP request, one at a time per session.
- Nine page tools over a fancy-cms PageSession, extracted from the flabs Sites
  lab with the same names and argument bounds: `cms_describe`, `cms_icons`,
  `cms_assets`, `cms_get`, `cms_apply`, `cms_changes_since`, `cms_finish`, plus
  the new `charlotte_brief` and `cms_check`.
- Drafts: Charlotte edits a draft only. `CharlotteSession::publish()` is the one
  way to publish, and no tool reaches it.
- Autonomy, a dev setting (`charlotte.autonomy`) overridable per session:
  `full` applies edits to the draft at once; `approve_on_save` collects them in
  a change set that a person approves (saved to the draft) or rejects. A change
  set that no longer applies resolves `conflicted` and writes nothing.
- A structured brief (`Brief::fromArray`) and code-derived checks:
  `missing_required_fact`, `unsupported_claim`, and the lab's PageChecks
  (heading outline, alt text, contrast, link targets, placeholders, meta),
  plus page facts for UIs and a host link allowlist.
- A versioned, overridable guide: fancy-cms's authoring guide plus
  `agent-guide/charlotte.md`. Overrides are hashed; each session records the
  guide hash, and a run whose builder mode does not embed the current guide is
  refused with `guide_mode_stale`.
- The event log (envelope v1, `resources/schema/events.v1.json`), written in
  the same transaction as each mutation, with gap-free per-session cursors and
  a long-poll reader. `docs/events.md` documents the contract.
- A framework-agnostic `Charlotte\Http\Api` and a thin optional Laravel
  controller kit (`Charlotte::routes()`), behind a dev-supplied authorization
  hook (default: deny all) and a host tenant resolver.
- Optional usage telemetry through Prism's own telemetry events: feature
  detected, off by default, `costUsd: null` when unpriced, never a refusal.
- Security: no `richtext` for any actor, host-catalogue image handles only,
  agent links allowlisted, error codes instead of provider messages.
- `docs/fetch-chat.html`, a complete chat on plain `fetch`.
