{{-- ReaderOps override of Boost's test guideline: adds the root AGENTS.md test rules. --}}
# Test Enforcement

- Every endpoint gets a feature test and every scoring rule gets a unit test (root `AGENTS.md`).
- Add or update tests for other behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Follow `CONTRIBUTING.md` > How we test (server) before writing tests.
