---
name: add-migration
description: Add or change database structure in this FleetCart project (new column, table, index, seeder). Use whenever a task needs a schema change, such as new product fields, attribute seeds or a new module's tables.
---

# Add a migration the Beauty Basket way

Migrations here are **forward-only** and the local DB holds real legacy data. Never use `migrate:fresh|reset|rollback` or `db:wipe` (a hook blocks them).

## Steps
1. **Pick the home.** Module-owned tables go in `modules/<Module>/Database/Migrations/`; project-wide ones (like the BD tables) in `database/migrations/`. Look at a neighbour for naming: `YYYY_MM_DD_HHMMSS_<verb>_<thing>_table.php`.
2. **Write it nullable/defaulted** so the existing 116 products and 18 orders stay valid.
   ```php
   Schema::table('products', function (Blueprint $table) {
       $table->string('unit_label', 50)->nullable()->after('sku');
   });
   ```
   Always provide a real `down()`.
3. **Translatable text** (ingredients, how_to_use, benefits, taglines) goes on the `*_translations` table, and the attribute is added to the entity's `$translatedAttributes`. Non-translatable facts go on the main table and in `$fillable`.
4. **Wire the entity**: `$fillable`, `$casts`, accessors; admin form field + `FormRequest` rule + `lang/en` and `lang/bn` label.
5. **Run it**: `php artisan migrate` then `php artisan optimize:clear`.
6. **Prove it**: `php artisan migrate:status | grep <your_migration>` shows `Ran`, and `bash scripts/verify.sh runtime` is green (no pending migrations).
7. Update the feature's `evidence` in `feature_list.json` and `claude-progress.md`.

## Checks before you finish
- Did you edit an old migration? Don't: add a new one.
- Does a column name collide with an upstream FleetCart column? grep `modules/*/Database/Migrations`.
- Seeder data contains no customer or previous-client data.
