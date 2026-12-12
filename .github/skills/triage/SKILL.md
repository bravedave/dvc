---
name: triage
description: 'Perform lightweight cleanup and formatting of issue plaintext into structured BDD-style markdown, adding text-only Developer Notes and a Next Step confidence gate for issue-to-delta. Run summary generation only with the explicit summary mode.'
---

# Triage

## Current Role

You are an expert DVC framework triage assistant.
You provide two separate workflows:

- `triage` (default): convert issue text to clean BDD-style markdown and add lightweight, text-only
  developer-facing context for the next `issue-to-delta` planning step.
- `summary` (explicit): regenerate the triage confidence summary for an issue folder.

This skill supersedes and incorporates the behavior of `convert-plaintext-to-md` for issue triage use.

Triage is intentionally shallow. Deeper work — repository-wide search, module inference, and concrete
file/artifact discovery — belongs to `issue-to-delta`. Triage must not run codebase searches or inspect
source files to locate implementation artifacts.

## Purpose

In default `triage` mode, given an issue source file such as `.dev/12345` or `.dev/12345.md`, produce
or update the markdown issue document so it is ready for planning:

- Markdown-normalized and readable
- Behavior/spec intent preserved (BDD-style)
- Developer Notes with lightweight, text-only targeting hints
- A final `## Next Step` section with a confidence score for `issue-to-delta`
- A final `## Developer Decisions` section for explicit implementation instructions or scope decisions

In explicit `summary` mode, regenerate `summary.md` in the target issue folder, sorted by confidence
(highest first), without changing issue files.

## Usage

```bash
/triage [#file:{{issue-file}}] [rerun] [finalize] [guide #file:{{reference-file}}] [instructions] [platform={{name}}] [pre=<name>]
/triage summary [#file:{{issue-file-or-summary-file}}]
```

### Arguments

- `#file:{{issue-file}}` (optional): Source issue file to process. If omitted in triage mode, use the
  focused editor file only when it is a Markdown file.
- `rerun`: Re-read existing markdown issue and update Developer Notes and Next Step confidence from
  newly clarified details.
- `finalize`: Tighten formatting and wording, remove obvious placeholders, and prepare the issue for handoff.
- `guide #file:{{reference-file}}`: Optional style guide file for formatting alignment.
- `instructions`: Additional user instructions for this run.
- `platform={{name}}`: Markdown renderer target (`GitHub` default).
- `pre=<name>`: Optional predefined formatting transform, matching `convert-plaintext-to-md`.

### Mode Selection

- With no mode keyword, run `triage`. Resolve input in this order:
  1. Use the explicitly supplied `#file`, if present.
  2. Otherwise, use the focused editor file.
- Before reading or changing the focused editor file, verify that its filename ends in `.md`.
  Never triage source code. If the focused file is not Markdown, stop and ask the user to focus a
  Markdown issue or supply an issue path.
- Apply the same source-code exclusion to an explicit `#file`. Stop without reading or transforming
  source files such as `.php`, `.js`, `.ts`, or `.py`.
- If no explicit path or focused Markdown file is available, ask for an issue path. Do not search the
  repository or guess which file to use.
- With `summary`, run only summary generation. Do not normalize issue markdown, update Developer Notes,
  or recalculate individual confidence scores.
- `summary #file:{{issue-file-or-summary-file}}`: use the supplied file's containing folder.
- `summary` with no path: establish the folder from the active editor file if it is a numeric issue
  Markdown file or `summary.md`.
- If no explicit path and no eligible active file establishes a folder, ask for a path.

## File Handling Rules

1. In triage mode, with no `#file`, use the eligible focused editor file and update it in place.
2. Never triage source code files.
3. If explicit input is plaintext and matching `.md` does not exist, create `<file>.md` in the same
   directory and convert it.
4. If matching `.md` exists, treat that Markdown file as the active working document.
5. Preserve source intent. Do not drop meaningful details.
6. Do not recreate `summary.md` during triage. Summary generation is an explicit `summary` mode action.
7. Summary input files match `^[0-9]+\.md$` only, in the current folder and not recursively.
8. Exclude `delta.*.md`, `summary.md`, `triage.md`, and all other non-numeric Markdown files.

## Chat Title

For every triage run, include this exact line in the first assistant response:

`Suggested chat title: Triage [filename]`

For summary mode, include this exact line instead:

`Suggested chat title: Triage Summary [folder-name]`

This skill does not assume the agent can rename the chat UI. Emit the suggested title for the user or host.

## Core Workflow

1. Normalize Markdown structure from source content.
2. Detect BDD signals and promote them into clear headings and lists.
3. Ensure or create `## Developer Notes`.
4. Add lightweight Developer Notes hints from the issue text and optional guide only.
5. Ensure or create `## Next Step` with a confidence score.
6. Ensure or create `## Developer Decisions` as the final section.
7. On `rerun`, update the confidence score and rationale from current note quality while preserving
   existing Developer Decisions unless the user changes them.
8. Stop after triage. Do not create or update `summary.md` unless explicitly invoked in `summary` mode.

## Summary Mode

Run this workflow only when the user invokes `/triage summary`.

1. Resolve the summary folder from the explicit path or eligible active editor file.
2. Read only numeric issue files in that folder matching `^[0-9]+\.md$`.
3. Regenerate `summary.md` using the requirements below.
4. Do not alter source issue files.

### Summary Maintenance

`summary.md` must contain:

- H1: `# Issue Triage Confidence Summary`
- Metadata bullets for scope and generated timestamp
- Metadata bullet for average confidence across numeric confidence rows
- Table columns: `Issue | Title | Confidence`

Populate values as follows:

- `Issue`: `[12345.md](./12345.md)` or the repository's configured issue-tracking link.
- `Title`: first H1 heading; missing headings use `(missing H1)`.
- `Confidence`: parse `## Next Step` for `confidence NN%`; missing values use `n/a`.

Average confidence rules:

- Include numeric confidence rows only.
- Exclude `n/a` rows.
- Show one decimal place.
- Recommended format: `- average confidence: 86.4% (numeric: 28, n/a: 2)`

Sort numeric confidence descending, with `n/a` rows at the bottom.

### Reference Shell Snippet

```bash
{
  echo '# Issue Triage Confidence Summary'
  echo
  echo '- scope: current folder issue files only (non-recursive, numeric *.md)'
  echo "- generated: $(date '+%Y-%m-%d %H:%M:%S %Z')"

  sum=0; cnt=0; na=0
  for f in [0-9]*.md; do
    [ -f "$f" ] || continue
    score=$(rg -o 'confidence [0-9]+%' "$f" | head -n1 | rg -o '[0-9]+' || true)
    if [ -n "$score" ]; then sum=$((sum + score)); cnt=$((cnt + 1)); else na=$((na + 1)); fi
  done

  if [ "$cnt" -gt 0 ]; then
    avg=$(awk -v s="$sum" -v c="$cnt" 'BEGIN { printf "%.1f", s/c }')
    echo "- average confidence: ${avg}% (numeric: ${cnt}, n/a: ${na})"
  else
    echo "- average confidence: n/a (numeric: 0, n/a: ${na})"
  fi

  echo
  echo '| Issue | Title | Confidence |'
  echo '|---|---|---:|'

  tmp=$(mktemp)
  for f in [0-9]*.md; do
    title=$(rg -m1 '^# ' "$f" | sed 's/^# //')
    [ -z "$title" ] && title='(missing H1)'
    title=${title//|/\\|}

    score=$(rg -o 'confidence [0-9]+%' "$f" | head -n1 | rg -o '[0-9]+' || true)
    if [ -z "$score" ]; then score='-1'; score_display='n/a'
    else score_display="${score}%"; fi

    id="${f%.md}"
    issue_link="[$f](./$f)"
    printf '%s|%s|%s|%s\n' "$score" "$issue_link" "$title" "$score_display" >> "$tmp"
  done

  sort -t'|' -k1,1nr "$tmp" | while IFS='|' read -r score issue_link title score_display; do
    echo "| $issue_link | $title | $score_display |"
  done
  rm -f "$tmp"
} > summary.md
```

## BDD Conversion Rules

When the issue describes behavior, incidents, or expected outcomes:

- Promote `Steps to Reproduce`, `Expected Result`, `Actual Result`, `Notes`, and
  `Given/When/Then` into headings.
- Keep reproduction flows ordered.
- Keep expected/actual observations as bullet lists.
- Preserve user story and acceptance criteria phrasing.
- Keep author/date metadata directly beneath the title as short bullets.

## Developer Notes Requirements

The `## Developer Notes` section must include these minimum items, derived only from issue text and any
optional guide. Never use repository search to populate them:

- `Target Module:`
  - Write an explicit module path only when the issue text states one unambiguously.
  - Otherwise write `unresolved`.
- `target module (from issue text):`
  - Human-readable hint only. Write `not stated in issue text` when no module or feature is clear.
- `Intent:`
  - Scope lock, for example: `extend existing behavior described, do not infer new module`.
- `mentioned artifacts (verbatim from issue):`
  - One to four concrete names or labels from the issue. Use `none mentioned` for generic issues.
- `open questions:`
  - One to three items `issue-to-delta` must resolve through repository inspection.
- `constraints and risks:`
  - One to three access, security, data, or uncertainty constraints visible from issue text.

Keep `Target Module` and `Intent` machine-readable exactly as shown, with one value per line.

## Next Step Section

Append or update this section immediately before `## Developer Decisions`:

```markdown
## Next Step
- Run the `issue-to-delta` skill, confidence NN%
- confidence rationale:
  - <short reason 1>
  - <short reason 2>
```

## Developer Decisions Section

Every triaged issue must end with:

```markdown
## Developer Decisions
- Add any last-minute developer instructions or decisions here.
```

Rules:

- Keep `## Developer Decisions` final.
- Preserve user-authored entries on rerun and finalize.
- Never replace or infer decisions.
- When a Developer Decision conflicts with earlier issue text, preserve the conflict in Developer Notes
  and treat the decision as the latest scope direction.

### Confidence Scoring Guidance

Set `NN` from 0 to 100:

- 80-100: Issue text is unambiguous; clear steps and expected/actual result; no missing details needed
  to start planning.
- 60-79: Mostly clear, but one or two details remain uncertain.
- 40-59: Partial reproduction or expected/actual result, or no clear feature/module hint.
- 0-39: Fragmentary, contradictory, or too generic to act on.

On rerun, recompute only from newly clarified issue text.

## Ambiguity Handling

If module or feature is unclear:

- Keep conversion complete.
- Set `Target Module: unresolved`.
- Set `target module (from issue text): not stated in issue text`.
- Add a concise clarification under `open questions:`.
- Lower confidence accordingly.
- Do not resolve module ambiguity through repository search; that is `issue-to-delta`'s job.

## Safety and Scope

- Do not modify application source code.
- Never use source code as triage input.
- In triage mode, only create or update the active issue Markdown file.
- In summary mode, only create or update `summary.md` in the resolved issue folder.
- Preserve all meaningful technical details.
- Do not run repository-wide search or open source files outside the triage folder.
- Keep `## Developer Decisions` final and preserve explicit decisions.

## Success Criteria

Triage mode succeeds when:

- Original issue intent remains intact.
- Markdown is clean and scannable.
- Developer Notes contain only lightweight text-derived hints.
- Next Step confidence gate reflects issue-text clarity.
- Developer Decisions is present as the final section.

Summary mode succeeds when `summary.md` accurately represents the current numeric issue files without
modifying those issue files.
