# ReaderOps project rules

- The repository root `AGENTS.md` is the source of truth for this project: tickets and scope, branches and pull requests, comments, security, and the server rules. Read it before changing anything. Where a guideline here disagrees with it, the root `AGENTS.md` wins.
- The phone observes, the server decides: every outcome that counts (BUY / REFER / BLOCKED / NO_CORRECTION_NEEDED, commission, flags) is computed in `server/`, never trusted from the client.
- Every endpoint is documented in Swagger at `/docs/api` (Scramble, generated from code) and every API error uses the shape in `docs/api.md` > Errors.
- Logs never contain phone numbers, PINs, tokens, passwords or screening results (`docs/architecture.md` > Logging).
- Tests run only on in-memory SQLite, never Supabase.
