import path from "node:path";
import { fileURLToPath } from "node:url";
import { defineConfig } from "vite";
const projectRoot = path.dirname(fileURLToPath(import.meta.url));
var stdin_default = defineConfig(() => {
  return {
    base: "./",
    resolve: {
      alias: {
        "@": projectRoot
      }
    },
    build: {
      rollupOptions: {
        input: {
          main: path.resolve(projectRoot, "index.html"),
          faq: path.resolve(projectRoot, "faq.html"),
          jadwal: path.resolve(projectRoot, "jadwal.html"),
          jurusan: path.resolve(projectRoot, "jurusan.html"),
          kampus: path.resolve(projectRoot, "kampus.html"),
          tentang: path.resolve(projectRoot, "tentang.html")
        }
      }
    },
    server: {
      // HMR is disabled in AI Studio via DISABLE_HMR env var.
      // Do not modify—file watching is disabled to prevent flickering during agent edits.
      hmr: process.env.DISABLE_HMR !== "true",
      // Disable file watching when DISABLE_HMR is true to save CPU during agent edits.
      watch: process.env.DISABLE_HMR === "true" ? null : {}
    }
  };
});
export {
  stdin_default as default
};
