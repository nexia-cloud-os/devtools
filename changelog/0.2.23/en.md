---
status: published
version: 0.2.23
date: 2026-12-05
title: Shared read states in generated screens
description: Generated App, page, and resource screens share loading, empty, access denied, and error views.
---

Newly generated App, page, and resource screens display common messages as data loads, when it is empty, or when a read fails. Users can retry a failed read from the affected screen. When a resource denies access, the screen explains why the action is unavailable.

New App projects use React SDK `^0.10.4` and Laravel SDK `^0.12.4`.

[Devtools source for this version](https://github.com/nexia-cloud-os/devtools/tree/v0.2.23)
