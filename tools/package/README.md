# UniLearn sales package

Builds `UniLearn-v<release>.zip`, the package uploaded to the marketplace:

```
UniLearn-v1.0.0/
  1-Plugins/local_moon.zip        Moon Framework (templaza/moodle-local_moon)
  1-Plugins/theme_unilearn.zip    this repository
  2-Documentation/index.html      docs/documentation.md as HTML (+ .md, screenshot)
  Licensing.txt  Credits.txt  Changelog.txt
```

## Build

Commit your changes first: the theme is taken from `HEAD`.

```
tools/package/build.sh                    # local_moon from main, output in dist/
tools/package/build.sh --moon-ref=v2.0.0  # a local_moon tag or branch
tools/package/build.sh --moon-zip=FILE    # a locked zip of local_moon, shipped unchanged
```

Needs git, zip, pandoc and python3 (on Windows: run it in Git Bash).

## Before a release

- Bump `$plugin->release` in `version.php` (the package and documents use it).
- Update `docs/Changelog.txt` and, if needed, `docs/documentation.md`.
  `{{THEME_RELEASE}}`, `{{MOON_RELEASE}}` and `{{DATE}}` are filled in by the build.
- The package only ships placeholder images (`pix/demo`, `demo/images`); never add
  stock photos you have no licence to redistribute.

`tools/` is left out of `theme_unilearn.zip` and of GitHub's source archives (`.gitattributes`).
