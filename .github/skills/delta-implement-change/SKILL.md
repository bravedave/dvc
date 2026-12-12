---
name: delta-implement-change
description: 'Use when implementing an approved DVC module delta: verify readiness and scope, change application code, run focused validation, and close out the delta plan.'
argument-hint: '<#file:path/to/delta.md>'
disable-model-invocation: false
---

# Implement Module Change

Implement an approved delta in application source, validate the change, and close out the corresponding delta plan.

## When to Use

- Implement a delta whose readiness gate is `READY for delta-implement-change`.
- Apply explicitly requested follow-up work recorded in the final `## Delta` section of an implemented delta.
- Do not use this workflow to plan an issue or execute embedded delta task blocks; use the corresponding planning or task workflow instead.

## Agent Mode Gate

If the active agent is **Agent Delta**, return exactly the following sentence and stop:

> The skill changes code. Agent Delta may inspect the source, but it cannot write application code. Change your agent mode to continue.

This workflow requires an agent that can edit and validate application source files. Agent Delta can inspect source files for planning, but its write guard permits only Markdown changes; do not work around that restriction.

## Source-of-Truth Hierarchy

- `.github/copilot-instructions.md` owns repository and DVC framework standards, including architecture, naming, security, PHP, JavaScript, views, database, and testing conventions.
- `.github/prompts/api-contract-maintenance.standard.md` owns API-contract rules, including `postHandler()` action parity, route documentation, README synchronization, and API verification.
- This skill owns the approved-delta implementation workflow, scope control, validation sequence, and delta closeout requirements.
- `src/app/{module}/README.md` and `src/app/{module}/{module}.api.md` own module-specific behavior, endpoint details, and usage contracts.

When guidance overlaps, the more specific source owns the rule in its stated area. Do not copy framework or API standards into this skill. If a standard changes, update its owner rather than creating a skill-specific exception.

## Prerequisites

Before editing, confirm that you understand:

1. The approved issue and its current delta plan.
2. The target module and its existing architecture.
3. The feature requirements, assumptions, decisions, and open questions recorded in the delta.
4. The route mapping in `src/controller/{module}.php` when routes are involved.
5. The module README and API contract file when present.
6. The applicable requirements in `.github/copilot-instructions.md`.
7. The API requirements in `.github/prompts/api-contract-maintenance.standard.md` when a module exposes or changes POST actions.

Read the relevant existing module files before editing. Use the repository and DVC standards as the implementation authority; do not rely on examples in this skill for framework behavior.

## Delta Handoff Gate

Before reading implementation files or editing source, resolve and validate the active delta:

1. Use the delta explicitly supplied by the user or the delta associated with the active issue. Preserve its directory and filename; do not derive a replacement path or create a second delta.
2. Inspect `## Delta` before normal implementation:
   - If readiness is `IMPLEMENTED` and `## Delta` contains unchecked follow-ups, implement only those follow-ups.
   - If readiness is `IMPLEMENTED` and there are no unchecked follow-ups, make no source changes and report that the delta is already complete.
   - Otherwise, continue with the fresh-implementation checks below.
3. For a fresh implementation, confirm `## Readiness` contains exactly:
   - `Status: READY for delta-implement-change`
4. Confirm `## Open Questions` contains no unchecked questions. Treat `none` as clear.
5. Confirm every non-`none` item in `## Proposed Changes` maps to one or more entries in `## Candidate Files`.
6. Confirm the issue, delta objective, scope, and candidate files describe the same feature.
7. If any gate fails, do not edit application source. Report the exact blocker and stop.

## Scope Discipline

- Stay on the active issue and its active delta file unless the user explicitly changes scope.
- Do not create a new delta file while implementing an existing one.
- If the requirements conflict with the current delta, stop and ask for explicit confirmation before changing scope.
- If the delta is already `IMPLEMENTED` and contains unchecked `## Delta` items, implement only those adjustments in the same delta file.
- If the delta is already `IMPLEMENTED` and has no unchecked `## Delta` items, do not make source changes; report that no implementation is required.
- Do not perform unrelated refactoring or standard changes while implementing the delta.

## Implementation Workflow

### 1. Inspect the Module

Read the module files relevant to the delta, normally:

- `README.md`
- `config.php`
- `controller.php`
- `handler.php`
- relevant `dao/` and `dao/db/` files
- relevant views
- module `{module}.api.md`, if present
- `src/controller/{module}.php`, when route behavior is involved

Identify the smallest set of files that owns the requested behavior. Follow existing local patterns and the canonical repository standards.

### 2. Implement the Approved Change

Apply only the changes described by the delta. Depending on the approved scope, this may include:

- database schema, DTO, DAO, or module-version changes
- controller or handler routing and behavior
- views and client-side behavior
- module documentation and API contract updates

### Database and data layer

When schema changes are required:

- Update `src/app/{module}/config.php` with the next database version.
- Update `dao/db/{entity}.php` using declarative `$dbc->defineField()` and `$dbc->check()` patterns.
- Update `dao/dto/{entity}.php` with matching typed-default properties.
- Update `dao/{entity}.php` only when custom queries or persistence behavior are needed.
- Keep raw SQL out of controllers and handlers. Escape DAO query values with framework-supported APIs.
- Preserve the repository convention of empty strings or zero values for cleared fields where applicable.

### Controllers and handlers

- Keep controllers focused on lifecycle hooks, GET routing, view preparation, and POST dispatch.
- Call `parent::before()` and register module view paths according to existing patterns.
- Route new POST actions through `postHandler()` and retain the parent fallback.
- Keep business logic and all data access in handlers and DAOs, respectively.
- Cast IDs and validate required input. Return the framework's `json::ack()` / `json::nak()` responses consistently.
- Add authorization checks early when the delta requires restricted behavior.

### Views and JavaScript

- Follow the module's established view style and Bootstrap version.
- Use unique IDs and the `_brayworth_` IIFE pattern where applicable.
- For `_.get.modal()` content, use one root element, normally a `<form>`, keep the inline script inside it, and let the framework show the modal.
- Use `modal.trigger('success')` after a successful save so the owning view can refresh.
- Escape rendered user data and sanitize dynamic HTML according to framework conventions.

### Documentation and API contracts

When `postHandler()` actions are added, removed, renamed, or changed:

- Update `src/app/{module}/{module}.api.md` in the same change.
- Keep documented actions, request fields, response payloads, route names, and practical curl examples in parity with code.
- Update module `README.md` when the feature changes documented module behavior or usage.

### 3. Validate the Changed Slice

Run the narrowest useful validation after each substantive edit and before closeout. Scale validation to the change, including as applicable:

- PHP, JavaScript, or template error checks for modified files
- focused automated tests
- database migration or schema verification
- API action and documentation parity checks
- focused request checks for changed endpoints
- manual UI verification for changed workflows
- success, failure, permission, and relevant edge cases

Use the validation commands and testing conventions defined by `.github/copilot-instructions.md`. Do not claim manual or database validation that was not performed.

If a relevant validation cannot be run because the required environment, test data, or safe test path is unavailable, leave that checklist item unchecked and state why. Do not report an unrun check as passed or failed.

### 4. Review the Result

Before updating the delta plan, verify:

- the implementation remains within the approved scope
- no unrelated files were changed
- framework standards were followed through their canonical source
- changed API actions and module documentation are in parity
- user-facing success and failure behavior is correct
- no stale examples, debug code, or temporary instructions remain
- all modified files are listed in `## Candidate Files`
- no candidate file was changed without a corresponding approved proposed change

If an additional file is required, stop and update the delta with the newly justified file before continuing, or report a scope conflict for explicit approval. Do not silently expand the implementation beyond the approved candidate-file list.

## Delta Closeout

After implementation and validation, update the exact delta file resolved during the Delta Handoff Gate. Preserve its location and existing plan structure.

### Readiness

`IMPLEMENTED` means the approved code and documentation changes are complete; it does not mean every possible validation was executed. Set the readiness status to `IMPLEMENTED` when the implementation is complete, all checks that could be run safely have passed, and no known blocking defect remains. Preserve the existing confidence information unless the implementation materially changes it.

- Leave validation-plan items unchecked when they could not be run. Include the reason in the item or readiness reason, and summarize the remaining validation risk.
- Unrun checks do not by themselves prevent `IMPLEMENTED` when implementation is otherwise complete and no check has failed.
- A failed required validation, known blocking defect, or incomplete implementation does prevent `IMPLEMENTED`.

If any required validation fails:

- Do not set readiness to `IMPLEMENTED`.
- Preserve the existing readiness state or set it to `NOT READY`.
- Record the failed check and implementation status under `## Decisions` or `## Log`.
- Leave unresolved follow-up work explicitly recorded under `## Delta`.

### Decisions or Log

Add a dated implementation entry under `## Decisions`, or under `## Log` when that section exists:

```md
- YYYY-MM-DD: Implemented via delta-implement-change. Updated [key files or areas]. Validation: [short result].
```

### Release Notes

When changing the status to `IMPLEMENTED`, add `## Release Notes` immediately after `## Readiness` and before `## Modified Files`. Write an end-user summary of fewer than 50 words:

```md
## Release Notes
- [Short end-user summary of what changed.]
```

### Modified Files

When changing the status to `IMPLEMENTED`, add `## Modified Files` immediately after `## Release Notes`. List each modified, created, or deleted file as a markdown link with a concise summary of what changed:

```md
## Modified Files
- Modified: [path/to/file.ext](path/to/file.ext) - [short description of change].
- Created: [path/to/file.ext](path/to/file.ext) - [short description of purpose].
- Deleted: [path/to/file.ext](path/to/file.ext) - [short description of why removed].
```

### Delta Follow-Up Section

When changing the status to `IMPLEMENTED`, ensure `## Delta` is the final section in the delta plan. No heading, decision, release note, modified-file entry, checklist item, or other content may appear after it:

```md
## Delta
- Note: If any follow-up changes are required after implementation, record them in this section.
```

If `## Delta` already exists, preserve its history and append implementation follow-up requests with checkboxes:

```md
- [ ] YYYY-MM-DD: Adjustment request - [short description]
- [x] YYYY-MM-DD: Adjustment implemented - [short description]
```

All future implementation adjustment requests, clarification requests that change scope, and post-implementation code change requests must be appended under this final `## Delta` section. Do not put deferred or unrun validation tasks there; keep those in `## Validation Plan` as unchecked items with a reason. Do not place implementation requests in `## Decisions`, `## Log`, `## Open Questions`, or an earlier section.

## Rerun Behavior

When an implemented delta contains unchecked `## Delta` items:

1. Implement each requested adjustment in the same issue and delta file.
2. Validate the changed slice using the applicable repository standards.
3. Add a dated implementation entry under `## Decisions` or `## Log`; do not record a new request there.
4. Mark each completed follow-up item as `- [x]`.
5. Preserve prior decisions, release notes, and follow-up history.

The final `## Delta` section must remain the last section after every rerun. Append new follow-up requests there; never insert them into the middle of the plan.

When an implemented delta has no unchecked follow-up items, no code changes are required.

## Completion Checklist

- [ ] Approved delta scope was confirmed before editing.
- [ ] Delta handoff gate passed: readiness, open questions, scope, candidate files, and follow-ups were checked.
- [ ] Relevant module architecture and canonical standards were reviewed.
- [ ] Implementation is limited to the approved change.
- [ ] Actual modified files were reconciled against `## Candidate Files`.
- [ ] Database, code, view, or documentation changes were validated as applicable.
- [ ] API-contract parity was checked when endpoint behavior changed.
- [ ] Relevant success, failure, permission, and edge cases were checked where safe and feasible; unavailable checks remain unchecked with reasons in `## Validation Plan`.
- [ ] Delta readiness is `IMPLEMENTED` or an incomplete/failed state is clearly documented.
- [ ] Dated implementation entry was added to `## Decisions` or `## Log`.
- [ ] End-user `## Release Notes` were added when required.
- [ ] `## Modified Files` list was added summarizing all file changes.
- [ ] `## Delta` exists and completed follow-up items are checked.

## Common Mistakes to Avoid

- Do not write raw SQL in controllers or handlers.
- Do not forget database version increments for schema changes.
- Do not add a POST action without updating its API contract.
- Do not bypass `parent::postHandler()` for unknown actions.
- Do not use deprecated global aliases when a framework namespace is available.
- Do not call `modal.modal('show')` inside HTML fetched through `_.get.modal()`.
- Do not leave an implemented delta marked ready or discard its follow-up history.
