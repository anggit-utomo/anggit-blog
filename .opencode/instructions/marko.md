# Marko project guidance

- Keep blog domain rules in `app/blog`, authenticated management in
  `app/admin`, and React/Inertia UI in `app/react-web`.
- Before adding or changing Marko integrations, inspect the module graph and
  use the `marko` MCP tools (`list_modules`, `list_routes`, `get_config_schema`,
  `check_config_key`, `search_docs`, and `validate_module`) when available.
- Keep repository bindings in the owning module's `module.php`.
- Use `vendor/bin/marko db:diff` to check schema drift. Do not run destructive
  database commands unless the user explicitly requests them.
- Validate PHP changes with `vendor/bin/pest` and frontend changes with
  `pnpm exec vite build`.
