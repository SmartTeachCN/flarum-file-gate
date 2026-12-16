# File Gate

Protects original and thumbnail requests using post visibility and tag permissions. Requires a separately licensed copy of `smartteachcn/flarum-upload-access`. Configure the web server to route every upload path through Flarum before relying on this gate. Test guests, authorized readers and revoked access using the same file.

`smartteachcn/flarum-file-gate` · `0.1.0` · extension ID `smartteachcn-file-gate`

Requires Flarum `^2.0.2` and PHP `^8.3` through Core. Development baseline is Core 2.0.2 and PHP 8.5. Additional Composer requirements include `smartteachcn/flarum-upload-access ^0.1.0`, `fof/upload ^2.1.1`.

## Install from source

Use a disposable Flarum installation first. Back up the database and assets before enabling. From the forum root, place the checkout in a sibling directory and select a reviewed commit. Keep the checkout available to Composer.

```sh
git clone --branch main https://github.com/SmartTeachCN/flarum-file-gate.git ../flarum-file-gate
read -r -p "Reviewed commit SHA " revision
git -C ../flarum-file-gate checkout --detach "${revision:?}"
composer config repositories.flarum-file-gate path ../flarum-file-gate
composer require "smartteachcn/flarum-file-gate:0.1.0"
php flarum extension:enable smartteachcn-file-gate
php flarum migrate -n
php flarum cache:clear
```

## Development and checks

Run `composer validate --no-check-publish` and `git ls-files -z '*.php' | xargs -0 -n 1 php -l` in the checkout. The extension uses its source files directly. No Node build is required.

Before publishing, repeat the functional checks above in a fresh forum and record the exact commit and dependency lock. This development checkout carries no stable release designation.

## License

[MIT](LICENSE.md). Retain all applicable third-party notices.
