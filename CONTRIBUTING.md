# Contributing

Open an issue before a large change. In a pull request, say what changed and how you tested it.

```sh
composer install
composer test
composer analyse
composer lint
```

To send a signed article to a real app, use `tools/deliver.mjs` of
[birchseek/integrations](https://github.com/birchseek/integrations). Its `CONTRACT.md` has the rules that each
receiver follows.

The package is under the [MIT license](LICENSE). Before we can merge your pull request, you must agree to the
[Contributor License Agreement](CONTRIBUTOR_LICENSE_AGREEMENT.md): tick its box in the pull request description.
