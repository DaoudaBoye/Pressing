import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  async redirects() {
    return [
      { source: "/", destination: "/dashboard", permanent: false },
      { source: "/platform", destination: "/platform/tenants", permanent: false },
      { source: "/catalog", destination: "/catalog/prices", permanent: false },
    ];
  },
  cacheComponents: true,
  experimental: {
    // Les espaces connectés sont rendus dans le navigateur : la session (cookie Sanctum vers l'API)
    // n'existe pas au prérendu, le shell statique est donc un squelette. Seules les pages qui
    // déclarent `export const instant = true` sont validées.
    instantInsights: { validationLevel: "manual-warning" },
  },
  partialPrefetching: true,
  turbopack: {
    rules: {
      "*.css": {
        loaders: ["@tailwindcss/turbopack"],
        as: "*.css",
      },
    },
  },
};

export default nextConfig;
