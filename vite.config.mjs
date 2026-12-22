import tailwindcss from "@tailwindcss/vite";
import react from "@vitejs/plugin-react";
import { defineConfig } from "vite";
import path from "node:path";

export default defineConfig(({ command }) => ({
    plugins: [react(), tailwindcss()],
    base: command === "build" ? "/build/" : "/",
    publicDir: false,
    server: { port: 5173, strictPort: true },
    resolve: {
        alias: {
            "@": path.resolve(
                import.meta.dirname,
                "app/react-web/resources/js",
            ),
        },
    },
    build: {
        manifest: true,
        outDir: "public/build",
        rollupOptions: { input: "app/react-web/resources/js/app.jsx" },
    },
}));
