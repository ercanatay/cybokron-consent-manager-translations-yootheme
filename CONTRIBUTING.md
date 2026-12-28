# Contributing to Cybokron Consent Manager Translations for YOOtheme Pro

Thank you for your interest in contributing! Here's how you can help.

## How to Contribute

### Reporting Security Issues

Do not open a public issue. Follow [SECURITY.md](SECURITY.md).

### Reporting Bugs

1. Check if the bug has already been reported in [Issues](https://github.com/ercanatay/cybokron-consent-manager-translations-yootheme/issues)
2. If not, create a new issue with:
   - Clear description of the problem
   - Steps to reproduce
   - Expected vs actual behavior
   - WordPress and PHP versions

### Adding New Languages

1. Fork the repository
2. Edit `includes/class-strings.php`:
   - Add your language to the `$languages` array
   - Add your locale mapping to the `$locale_map` array
3. Create a new JSON file in `languages/` (e.g., `fr.json` for French):
   - Copy `languages/en.json` as a template
   - Translate all values
4. Run `php tests/run.php`; it also validates the language files
5. Submit a Pull Request

### Code Standards

- Follow [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/)
- Use meaningful commit messages
- Test your changes before submitting

### Running the Tests

The PHP tests need only PHP 7.4 or higher:

```bash
php tests/run.php
```

The admin screen tests need Node.js 22, PHP and two packages that are not part of the repository:

```bash
npm install --no-save --no-package-lock jsdom jquery@3.7.1
node --test tests/js/*.test.js
```

Without these packages the admin screen tests are skipped.

### Preparing a Release

1. Update the version in the plugin header, `CYBOCOMA_VERSION`, `composer.json`, `readme.txt` and `README.md`, then run `php scripts/check-versions.php`
2. Update the supported version in `SECURITY.md`
3. Run `bash scripts/build-package.sh <new-directory>` to check the WordPress.org package
4. Tag the release commit on `main`; the deploy workflow stops if the tag and the version differ

## Pull Request Process

1. Fork and create a feature branch
2. Make your changes
3. Test thoroughly
4. Submit PR with clear description

## Questions?

Open an issue or contact [@ercanatay](https://github.com/ercanatay)
