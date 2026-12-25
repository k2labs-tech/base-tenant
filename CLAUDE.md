# CLAUDE.md

Guidance for Claude Code when working in this package. The full developer
documentation lives in `docs/` (start with `docs/agents/00-index.md`).

## Language rule (MANDATORY — no exceptions)

**Everything in the codebase is written in English.** This applies to:

- class, method, variable, property and constant names;
- code comments and docblocks, in PHP, Blade, JavaScript and CSS;
- test names (`test('...')`, `it('...')`) and test descriptions;
- migration, config and route names;
- git commit messages, branch names and pull request titles/descriptions;
- documentation inside the repository.

The only Spanish allowed is **user-facing copy inside translation files**
(`lang/es/*`). Text the user sees is never hardcoded in a view or class in any
language: it goes through `__()`.

The person you are working with may talk to you in Spanish. **That does not
change the rule**: answer them in Spanish, but write every line of code,
comment, test, commit and branch in English.

Part of the existing code still has Spanish names and comments. That is legacy
being translated, **never a precedent to follow**: new or edited code is
English even when the surrounding lines are not. If you notice you wrote Spanish
into the codebase, fix it before committing.

## Branches

Never commit directly to `dev` or `main`. Work on a temporary `dev-<topic>`
branch and merge it through a pull request.
