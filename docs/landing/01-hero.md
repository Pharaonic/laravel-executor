---
view: components.packages.package-hero
badges:
  - label: Laravel Package
    color: blue
  - label: "{package.latestVersionLabel}"
    color: green
  - label: "{package.license} License"
    color: purple
  - label: "{package.downloadsShort}+ downloads"
    color: blue
  - label: AI Ready · Laravel Boost
    color: violet
eyebrow: "{package.name}"
title: Ship the code,
highlight: then run the tasks
buttons:
  - label: View Full Documentation
    href: "{card.docsUrl}"
    style: primary
    icon: arrow-right
  - label: View on GitHub
    href: "{package.githubUrl}"
    style: ghost
    external: true
install: "{card.install}"
labels:
  copy: Copy
  copied: Copied!
---

Laravel Executor turns the steps you run after every deploy into versioned files. Write an executor once, run `php artisan execute` in your deploy script, and every server runs exactly the tasks it still needs, recorded in batches you can roll back. It's AI ready: run `php artisan boost:install` and Laravel Boost teaches your coding agent to write executors.
