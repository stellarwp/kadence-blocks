# Releasing Kadence Blocks

For regular releases and hotfixes. Security (SVUL) releases follow their own process and are not covered here.

## Overview
* Each ticket PR is merged into a `release/M26.<name>` branch (e.g. `release/M26.umbreon`). The release PR from that branch targets `master`. `master` cannot be pushed to directly, so every change goes through a PR.
* Version, changelog and `@since` updates are made on the release branch, before QA, so QA tests exactly what will ship.
* QA tests two zips built by the Stellar Bot: one from the release branch (regression) and one from `master` after the merge (smoke test).
* Publishing a GitHub Release is what deploys. **Deploy to WordPress.org** runs on the published release, pushes to WordPress.org and attaches `kadence-blocks.zip`. There is no dry run, so the `master` zip must pass QA before you publish.

## Versions
* Regular release: three digits, e.g. `3.9.3`.
* Hotfix or patch on top of a release: four digits, e.g. `3.9.2.1`.
* Use the same version everywhere: the `Version:` header and `KADENCE_BLOCKS_VERSION` in `kadence-blocks.php`, `Stable tag` in `readme.txt`, the changelog heading and the release tag (no `v` prefix).

## 1. Prepare the release branch
1. Merge every ticket PR for the release into the release branch. Check that each ticket has its `changelog/*.yaml` file (see `AGENTS.md` for the entry style).
2. Open the release PR into `master` and leave the description empty. Opening it early lets CI run on the whole branch.
3. Check out the release branch locally and run the prep for the version type you are releasing. Both need `php`, `npx` and network access (`pup.phar` and `@stellarwp/changelogger` are downloaded on demand).

### Regular release (3 digits)
```bash
dev_scripts/release-prep.sh 3.9.3 --date 2026-12-14
```
This runs three steps in order:
1. `pup replace-version`: bumps `kadence-blocks.php` (twice) and `readme.txt` `Stable tag`.
2. `pup replace-tbd`: replaces every `@since TBD` and `@deprecated TBD` with the version.
3. `changelogger write`: adds the `= 3.9.3 =` block to `readme.txt` and deletes the `changelog/*.yaml` files.

Use the planned release date for `--date`. It is written as e.g. `Release Date: 14th December 2026`.

### Hotfix or patch (4 digits)
`composer run release:prep` and `dev_scripts/release-prep.sh` do **not** work with a four-digit version. The version bump and the `@since` replacement succeed, then the changelog step stops with `Error: Invalid version format: 3.9.2.1`, because `@stellarwp/changelogger` only accepts three-part versions. Run the steps by hand:

```bash
php bin/pup.phar replace-version 3.9.2.1
php bin/pup.phar replace-tbd 3.9.2.1
dev_scripts/write-changelog.sh 3.9.99 --date 2026-12-14
```
Then open `readme.txt` and change the new heading from `= 3.9.99 =` to `= 3.9.2.1 =`. `3.9.99` is only a placeholder so the changelog tool will run. It writes the entries and deletes the `changelog/*.yaml` files exactly as it does for a regular release.

If you already ran `release:prep` with the four-digit version, steps 1 and 2 are done. Only run the last command and rename the heading.

### Check the result
1. `git diff`: the version appears in all three places in `kadence-blocks.php` and `readme.txt`, the changelog block is at the top of the changelog, and the `changelog/*.yaml` files are gone.
2. `grep -rn "TBD" includes src --include=*.php --include=*.js`: no `@since TBD` or `@deprecated TBD` is left. CI fails on leftovers.
3. Update `Tested up to` in `readme.txt` if a new WordPress version is out.
4. Commit, push to the release branch and wait for CI to pass.

If a late fix lands after this, re-run the `@since` replacement (the **Replace @since TBD with release version** workflow, or `pup replace-tbd`) and add its changelog entry by hand.

## 2. Regression testing (release branch zip)
1. In `#software-bot`, post:
   ```
   bot package release/M26.<name> for kadence-blocks
   ```
2. Wait for the bot's "Handy-dandy plugin packager results" reply. "The latest code for this branch was already packaged" means no new push since the last zip. Push your latest commit and ask again if that is not what you expect.
3. Give the zip to QA for regression testing and say which tickets are in the release.
4. Fixes found in QA go into the release branch. Repeat from step 1 of this section with a new zip.

## 3. Merge and smoke test (master zip)
1. When regression testing passes, merge the release PR into `master`.
2. In `#software-bot`, post:
   ```
   bot package final master for kadence-blocks
   ```
3. Give the `master` zip to QA for a quick smoke test. Do not release until QA approves it.

## 4. Release
1. Releases -> Draft a new release. Choose "Create new tag on publish": tag `X.Y.Z` or `X.Y.Z.N` (no `v`, and equal to the plugin version), target `master`, title the same as the tag. Click **Generate release notes** with the previous tag set to the last release. Publish it as a full release, not a pre-release (pre-releases do not trigger the deploy).
2. **Deploy to WordPress.org** starts by itself. It builds the plugin, deploys to WordPress.org and uploads `kadence-blocks.zip` to the release.
3. Check that the workflow ran in Actions, the release has `kadence-blocks.zip`, and the new version shows in the WordPress.org SVN and on the plugin page (the page can lag behind the SVN by a while).

## Good to know
* The `.zip` workflows stamp non-production builds with a `-dev` version. The `final` keyword on the bot command is for builds you hand to QA as the real thing.
* `.distignore` and `.gitattributes` decide what ships in the zip. This file is excluded from both.
* If the deploy fails before the WordPress.org step, nothing was published. Use "Re-run failed jobs" on the run. If it fails only at the Slack notification, the release itself went through.
