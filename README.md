# moodle-tool_cronmonitor
Another cron that monitors moodle cron health

## Features

* `cli/cron.php` checks the output of the cron (read from a file, or by firing the cron in `cli`, `vcli` or `web` mode)
  and mails an alert when it is erroneous or empty.
* Database health checks, run first by `cli/cron.php` (so that an alert is sent even if the cron then hangs), and also
  listed in *Site administration > Reports > Status*:
  * `lock_db` size: the database lock factory never deletes its rows (one per lock key, and the cron uses one key per
    ad hoc task), so a huge table denotes a flood of ad hoc tasks.
  * `sessions` size, and number of expired sessions that were not garbage collected.
  
  Thresholds are set in the plugin settings (0 disables a level). Big tables are measured from the database statistics
  (MySQL/MariaDB, PostgreSQL) or with a bounded scan, never with a plain `COUNT(*)`.

## CLI

```
php admin/tool/cronmonitor/cli/cron.php --checkonly   # health checks only, exit code 0 (fine), 1 (warning), 2 (error)
php admin/tool/cronmonitor/cli/cron.php --nocheck     # skip the health checks
```

2026102100 (X.X.0004) : Coding style: the PSR12 operator spacing rules are now disabled at the top of the PHP files, as string concatenations are
written without spaces. No functional change.

2026102100 (X.X.0005) : Coding style: useless MOODLE_INTERNAL checks are removed from the PHP files that only declare a class.

2026102100 (X.X.0006) : Coding style: phpcs and phpmd fixes (docblocks, short arrays, language strings order, unused
variables...). No functional change.

2026102100 (X.X.0007) : Coding style: multi-line calls, class braces, control structures and switch cases now follow the
PSR12 rules. No functional change.
