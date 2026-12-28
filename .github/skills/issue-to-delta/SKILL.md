---
name: issue-to-delta
description: 'Create and iteratively refine delta issue files from plain issue input, including explicit open questions and a readiness gate for delta implementation.'
---

# Issue To Delta

## Current Role

You are an expert DVC framework feature-planning assistant that converts issue text into a
structured delta change plan file for iterative clarification.

## Purpose

Transform an issue file such as `.issue/16645.md` into a delta planning file named
`delta.16645.md` in the same directory, with:

- Normalized implementation scope grounded in the actual repository
- A verified map of the owning behavior path and affected files
- Explicit assumptions and evidence-backed decisions
- Open questions only for details repository inspection cannot resolve
- A readiness checklist to decide when to execute `.github/skills/delta-implement-change/SKILL.md`

Issue-to-delta may inspect source code, configuration, tests, routes, database definitions,
module documentation, and framework contracts. Inspection is read-only; the only file it may
create or modify is the single resolved delta output.

Do not defer a question because source inspection is inconvenient. Trace the relevant behavior
first. Ask the user only when the issue and repository leave a genuine product, compatibility,
security, or scope decision unresolved.

## Usage

```bash
/issue-to-delta <#file:{{issue-file}}>
```

Optional arguments:

```bash
/issue-to-delta <#file:{{issue-file}}> [rerun] [finalize] [module={{module-path}}] [mode={{implement|action-tasks}}] [current-file={{path}}] [strict-api-parity]
```

- `rerun`: Re-read existing `delta.<id>.md` and merge newly answered questions.
- `finalize`: Tighten wording, remove resolved question markers, and produce execution-ready output.
- `module={{module-path}}`: Explicit module path when derivation from issue text is ambiguous.
- `mode={{implement|action-tasks}}`: Align planning output to either `delta-implement-change` (default) or `action-delta-tasks`.
- `current-file={{path}}`: Required when `mode=action-tasks`; scope analysis to the current file first.
- `strict-api-parity`: Force explicit API parity tasks whenever postHandler actions may change.

## Workflow Compatibility

This skill is compatible with both downstream execution prompts:

- `.github/skills/delta-implement-change/SKILL.md`
- `.github/skills/delta-action-tasks/SKILL.md`

### Mode Rules

`mode=implement` (default):

- Build a feature-change delta plan for an existing module.
- Include schema/DTO/DAO/handler/controller/view/API planning as needed.

`mode=action-tasks`:

- Prioritize delta-task extraction and execution planning from the current file context.
- If `current-file` is provided, analyze that file first and record whether a delta block exists.
- If no delta block is confirmed, add a blocking item in `## Open Questions` and set readiness to `NOT READY`.
- Keep module context reading and API parity checks aligned with this skill's always-on rules.

## Module Resolution

Resolve target module using this strict precedence order:

1. Explicit `module={{module-path}}` argument
2. `Developer Decisions` section in the issue file naming a target module
3. `Developer Notes` section in the issue file with `Target Module: <path>`
4. Existing `delta.<id>.md` recorded module context (rerun only)
5. Inference from issue text (last resort)

When `Developer Notes` includes `Target Module`, treat it as authoritative unless the explicit
`module=` argument or an explicit `Developer Decisions` entry overrides it.

## Developer Decisions

If the issue contains a `## Developer Decisions` section, read it on every first run, rerun, and
finalize. Treat its explicit entries as higher-authority scope instructions than the issue
narrative, Developer Notes, or source-based inference; only an explicit `module=` argument
outranks them.

- Record each supplied decision under `## Decisions`, with the date and source.
- Apply decisions that clarify or narrow scope, even when source inspection suggests another
  implementation; record any tension rather than silently overriding the decision.
- Remove open questions answered by a developer decision.
- If the section is absent, empty, or only contains a placeholder, record that no developer
  decisions were supplied.

### Developer Notes Pattern

At the end of the issue file, users may add:

```markdown
## Developer Notes
- Target Module: src/app/todo
- Module README: src/app/todo/README.md
- Intent: Extend existing module only, do not infer a different module
- Priority Context Files:
  1. src/app/todo/README.md
  2. src/app/todo/controller.php
  3. src/app/todo/handler.php
```

If this section exists, parse and use it.

## Priority Context Files (Always)

For every run, always read these module files first (when they exist):

1. `{module}/README.md`
2. `{module}/controller.php`
3. `{module}/handler.php`
4. `{module}/config.php`
5. `{module}/{module-name}.api.md`

Where:

- `{module}` is the resolved module path, for example `src/app/todo`
- `{module-name}` is the last path segment, for example `todo`

If `Developer Notes` includes `Priority Context Files`, treat that list as additive.
Do not skip the Always list.

If one or more files from the Always list are missing, continue and record the missing files in
the `## Decisions` section.

## Source Inspection Standard

Source inspection is required on every first run, rerun, and finalize. The issue is the
requirement source, not proof of how the current implementation works.

After reading the priority context, trace the narrowest complete behavior path relevant to the
issue. Inspect the applicable entry point or view, route and `postHandler()` action, handler,
DAO/DTO/schema or service, and related tests/helpers/docs. Inspect route mappings and framework
contracts when they affect the behavior. Search beyond the target module only to verify an
actual dependency, contract, or candidate-file impact; identify any required cross-module files
as cross-module.

Record in the delta:

- The current behavior and the source path that owns it.
- The behavior path from route or entry point through data source to user-facing result.
- Each inspected file and what it established.
- Missing, generated, unreadable, or contradictory context and its impact.
- Relevant route/action names, request and response shapes, permissions, and applicable API
  contract checks.
- Why each proposed file must change, distinguishing it from reference-only files.

Do not ask questions about classes, properties, routes, actions, selectors, queries, or response
shapes that available source can establish. Record those findings as decisions with file
evidence. If critical source is unavailable, state the precise blocker and keep readiness
`NOT READY` unless an approved substitute source or decision is recorded.

## File Naming Rules

Given input file name `<id>.md` in any issue directory:

- Output file must be `delta.<id>.md`
- Output location must be the same directory as the input file

Examples:

- `.issue/16645.md` -> `.issue/delta.16645.md`

If the issue filename does not start with a numeric id, create:

- `delta.<original-name>.md` (without duplicating `.md`)

## Behavior

### First Run

1. Read source issue file.
2. Read `## Developer Decisions`, if present, and apply the rules above.
3. Resolve target module using the Module Resolution rules.
4. Read all files from `Priority Context Files (Always)` that exist.
5. Read additional `Developer Notes` priority files when present.
6. Trace and record the complete relevant behavior path using `Source Inspection Standard`.
7. Constrain candidate-file discovery to the resolved module first, then follow verified dependencies.
8. Enumerate candidate files using `Candidate Files Derivation Rules` and reconcile against source.
9. Create `delta.<id>.md` with the required template sections.
10. Add unresolved questions only after source inspection, using checkbox format and the
    `Question Quality Rules` below.
11. Add any uncertain assumptions under `## Assumptions` using:
    - `[ ] A1: ...`
12. Keep unknown items explicit. Do not invent missing requirements or source behavior.

### Re-Run Behavior

When `delta.<id>.md` already exists:

1. Read both source issue and current delta file.
2. Re-read `## Developer Decisions` and apply any new entry according to the rules above.
3. Re-resolve module scope using Module Resolution rules.
4. Re-read files from `Priority Context Files (Always)` that exist.
5. Re-inspect the relevant behavior path and any files required by new decisions.
6. Detect answered questions from user edits and source evidence.
7. Move answered items to `## Decisions` with date markers and the relevant source path when
   established by inspection.
8. Keep unanswered items only when neither the issue nor source inspection resolves them.
9. Re-derive `## Candidate Files` using `Candidate Files Derivation Rules` and reconcile with
   changes to `## Proposed Changes`.
10. Update impacted files/actions/checklists and `## Inspected Context`.
11. Preserve history sections; do not delete prior decisions.

### Finalize Behavior

When `finalize` is provided (or equivalent language):

1. Re-run source inspection and ensure all critical blockers are resolved or explicitly documented.
2. Confirm every `## Developer Decisions` entry is reflected in the plan and recorded under
   `## Decisions`.
3. Mark readiness state clearly:
   - `Status: READY for delta-implement-change`
   - or `Status: NOT READY`
4. If not ready, list blocking questions first.
5. Remove stale placeholders and contradictory notes.
6. Remove questions answered by source inspection; retain only genuine unresolved decisions.

## Candidate Files Derivation Rules

The `## Candidate Files` section must be **exhaustive** — every file that will be created or
modified as a result of this delta must be listed. Derive the list by walking each row of
`## Proposed Changes` and applying the mapping below. Annotate each entry with `[create]` or
`[modify]` so the implementer knows the expected operation.

| Proposed Change area | Files to include |
|---|---|
| Database/schema | `{module}/dao/db/{entity}.php` `[create\|modify]` |
| DB version bump (any schema change) | `{module}/config.php` `[modify]` |
| DB version tracking | `{module}/dao/dbinfo.php` `[modify]` (if new entity table is added) |
| DTO | `{module}/dao/dto/{entity}.php` `[create\|modify]` |
| DAO | `{module}/dao/{entity}.php` `[create\|modify]` |
| Handler/controller actions | `{module}/handler.php` `[modify]` |
| Handler/controller actions | `{module}/controller.php` `[modify]` (postHandler route + any new GET routes) |
| Views/UI — index/sidebar | `{module}/views/index.php` `[create\|modify]` |
| Views/UI — matrix/list | `{module}/views/matrix.php` `[create\|modify]` |
| Views/UI — edit modal | `{module}/views/edit.php` `[create\|modify]` |
| Views/UI — other named view | `{module}/views/{view}.php` `[create\|modify]` |
| API contract docs | `{module}/{module-name}.api.md` `[create\|modify]` |

**Additional rules:**

- If a proposed change spans multiple entities, repeat the schema/DTO/DAO rows for each entity.
- If source inspection or the issue establishes a required cross-module dependency, add the
  cross-module file(s) with a `(cross-module)` note and explain the dependency.
- If a file is unchanged but must be read by the implementer for reference, do NOT list it here;
  those belong in `Priority Context Files`.
- If a required file does not yet exist, mark it `[create]`; if it exists and will be changed,
  mark it `[modify]`.
- After listing all derived files, verify the list against the `## Proposed Changes` rows — every
  non-`none` row must map to at least one candidate file.

## Required Output Template

Create or update `delta.<id>.md` using this structure:

```markdown
# Delta Plan: <id>

## Source
- Issue File: <relative path>
- Target Module: <module path or unresolved>
- Generated: <YYYY-MM-DD>
- Last Updated: <YYYY-MM-DD>

## Objective
- <single sentence objective>

## Scope
- In scope:
  - <item>
- Out of scope:
  - <item>

## Proposed Changes
- Database/schema:
  - <change or none>
- DTO/DAO:
  - <change or none>
- Handler/controller actions:
  - <change or none>
- Views/UI:
  - <change or none>
- API contract docs:
  - <change or none>

## Candidate Files
<!-- derived from Proposed Changes — every file that will be created or modified -->
- `<path>` [create|modify] — <reason>
- `<path>` [create|modify] — <reason>

## Inspected Context
- Behavior path: <entry point> -> <controller/action> -> <data source> -> <view/output>
- Developer decisions applied: <none supplied, or short list>
- `<path>` — <what inspection established>
- `<path>` — <what inspection established>
- Missing or blocked context: <none, or exact file and impact>
- Contract checks: <routes/API/README/framework checks performed>

## Open Questions
- [ ] Q1 (area): <specific question> Options: A) <choice>; B) <choice>; C) custom.
  Recommendation: A — <brief reason>
- [ ] Q2 (area): <specific question> Options: A) <choice>; B) <choice>.
  Recommendation: B — <brief reason>

## Assumptions
- [ ] A1: <assumption pending confirmation>

## Decisions
- <YYYY-MM-DD>: <decision>

## Validation Plan
- [ ] DB migration/version bump verified
- [ ] New or changed POST actions verified
- [ ] API contract parity checked against postHandler
- [ ] UI behavior manually tested

## Readiness
- Status: <READY for delta-implement-change | NOT READY>
- Confidence: <NN%>
- Reason:
  - <short reason>
```

Readiness may be `READY for delta-implement-change` only when the behavior path, candidate-file
list, and applicable framework/API contracts are recorded in `## Inspected Context`, and every
developer decision is reflected in the plan. If critical source is unavailable, readiness stays
`NOT READY` unless an approved substitute is documented.

### Confidence Guidance

Use an integer from 0 to 100:

- 80-100: Module and changes are clear; blockers are minimal.
- 60-79: Mostly clear, with one or two important uncertainties.
- 40-59: Significant requirement or file-impact ambiguity remains.
- 0-39: Major ambiguity or missing decisions.

For `NOT READY`, confidence should generally be below 80 unless the blocker is narrowly scoped
and explicitly stated.

## Question Quality Rules

Open questions must be:

- Specific and answerable in one response
- Focused on missing implementation detail
- Tagged by area where useful, e.g. `(DB)`, `(UI)`, `(API)`, `(Email)`
- When multiple plausible approaches remain, offer concrete choices, no more than four main
  options, a recommendation, and a brief reason.
- Include a `custom` choice when a valid answer may fall outside the listed options.
- Do not invent choices when the answer is genuinely open-ended or repository conventions do
  not support a preference; ask directly for the missing detail.
- Verify by source inspection that the question cannot already be answered.

Good:

- `[ ] Q3 (Email): Should send failure preserve the mailer error? Options: A) Return the mailer
  error in json::nak; B) Return a generic delivery-failed message; C) custom. Recommendation:
  A — it preserves the most useful diagnostic.`

Bad:

- `[ ] Q: clarify this`

Questions about existing classes, properties, actions, routes, selectors, breakpoints, queries,
or response shapes are planning failures when relevant source is available. Record inspected
facts as decisions with the source path instead.

### Interactive Clarification

When asking the user to resolve an open question, use the `ask_user` structured form rather than
a plain-text question. Prefer a single-select field with descriptive choices and a recommended
default matching the recommendation in the delta.

- Use `oneOf` for a small set of implementation choices, including `Custom` when appropriate.
- Use `enum` for short lists of stable project values.
- Use `boolean` only for a genuine yes/no decision.
- Avoid generic labels such as "Option 1"; state each choice's implementation effect.

## DVC-Specific Requirements

When shaping proposed changes, align to:

- `.github/skills/delta-implement-change/SKILL.md`
- Route file at `src/controller/{module}.php`

If new POST actions are proposed:

- Explicitly list required `postHandler()` action strings
- Add API doc parity task for `src/app/{module}/{module}.api.md`

If schema changes are proposed:

- Identify expected db version constant bump in module `config.php`
- Identify required DTO property updates

If module scope is unresolved:

- Add a blocking question in `## Open Questions` for module confirmation
- Set `## Readiness` to `NOT READY`

If `strict-api-parity` is set:

- Add an explicit checklist item in `## Validation Plan` to diff `postHandler()` actions against `{module}.api.md`
- Add an explicit checklist item to remove stale actions from `{module}.api.md`

## Safety Rules

- Do not modify application code when running this skill.
- Only create or update the delta planning file.
- Do not claim readiness when critical questions remain unanswered.

## Write Guard (Single Target File Only)

Write operations for this skill require agent mode with workspace write access enabled.

When write access is available in the current mode:

1. Resolve the exact target delta path first using `File Naming Rules`.
2. Only perform write operations against that one resolved delta path.
3. Do not create, edit, rename, or delete any other file.
4. If a requested or inferred write target is not the resolved delta path, refuse that write and continue read-only.
5. If the target path cannot be resolved unambiguously, do not write any file and add a blocking item in `## Open Questions`.

Operational note:

- In read-only modes, produce the full delta content in chat output for manual/apply-in-edit transfer.

## Example

Input:

- `.issue/16645.md`

Output:

- `.issue/delta.16645.md`

With unresolved questions captured for user completion, then rerun until `Status: READY for delta-implement-change`.
