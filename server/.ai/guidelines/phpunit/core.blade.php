{{-- ReaderOps override of Boost's phpunit guideline: points at CONTRIBUTING.md instead of an uninstalled skill. --}}
@php
/** @var \Laravel\Boost\Install\GuidelineAssist $assist */
@endphp
@scoped(['tests/**'])
# PHPUnit

- This project uses PHPUnit. Create tests with `{{ $assist->artisanCommand('make:test --phpunit {name}') }}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Follow `CONTRIBUTING.md` > How we test (server): where tests go, naming, the example tests to copy, and why tests only ever run on in-memory SQLite.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `{{ $assist->artisanCommand('test --compact') }}`.
- Rerun a test after each change to it.
- Run `{{ $assist->binCommand('phpunit') }}` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.
@endscoped
