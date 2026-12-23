# Contributing

## Workflow

Every change of its own (a feature, a fix, a documentation update) goes through a pull request:

1. Branch off an up-to-date `main`, one branch per change, named after it: `feature/…`, `fix/…`, `docs/…`,
   `ci/…`.
2. Open a pull request into `main` that says what changes and why, and how it was tested.
3. Squash-merge when the CI checks pass (lint, unit tests, coverage, the Joomla 5.4 and 6.2 installation and browser tests).

Dependabot opens the updates of the actions and the development tools as pull requests; they go through the same
checks.

Releases are tagged on `main` (`vX.Y.Z`); the tag must match the version in `src/qrzlitegallery.xml`. See
*Releases* in [Development](docs/development.md), which also explains the architecture and all the tests.

## Before opening the pull request

```sh
composer lint        # PHP syntax, code style, static analysis
npm run lint:css     # CSS (needs npm install)
composer test        # unit tests
```

A change of behaviour comes with tests and a line in `CHANGELOG.md`, a new or changed setting with its row in both
user guides. A change to where the plugin writes or which folders it reads comes with tests of the paths it must refuse.
