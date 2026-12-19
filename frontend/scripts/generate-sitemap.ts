/**
 * Generates public/sitemap.xml from the live API.
 *   VITE_API_BASE_URL=https://api.example.org/api npm run sitemap
 * (falls back to the value in .env if you export it first)
 */
import { writeFileSync } from "node:fs";
import { fileURLToPath } from "node:url";
import { menuData } from "../src/data/menuData";

const SITE_URL = "https://maxlifecenter.org";
const API = (process.env.VITE_API_BASE_URL ?? "").replace(/\/+$/, "");

if (!API) {
  console.error("Set VITE_API_BASE_URL to the API base URL (including /api).");
  process.exit(1);
}

async function getSlugs(path: string): Promise<string[]> {
  const res = await fetch(`${API}${path}`, { headers: { Accept: "application/json" } });
  if (!res.ok) throw new Error(`${path} -> HTTP ${res.status}`);
  return (await res.json()) as string[];
}

const today = new Date().toISOString().slice(0, 10);

function entry(path: string, priority: number) {
  return `  <url>
    <loc>${SITE_URL}${path}</loc>
    <lastmod>${today}</lastmod>
    <changefreq>weekly</changefreq>
    <priority>${priority.toFixed(1)}</priority>
  </url>`;
}

async function main() {
  const [postSlugs, categorySlugs] = await Promise.all([
    getSlugs("/blogs/slugs"),
    getSlugs("/categories/slugs"),
  ]);

  // Static pages from the menu (skip "#" placeholders)
  const staticPaths = new Set<string>(["/", "/blogs"]);
  for (const item of menuData) {
    if (item.link?.startsWith("/")) staticPaths.add(item.link);
    item.submenu?.forEach((s) => s.link.startsWith("/") && staticPaths.add(s.link));
  }

  const urls = [
    ...[...staticPaths].map((p) => entry(p, p === "/" ? 1.0 : 0.8)),
    ...categorySlugs.map((s) => entry(`/blogs/${s}`, 0.7)),
    ...postSlugs.map((s) => entry(`/blogs/${s}`, 0.6)),
  ];

  const xml = `<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
${urls.join("\n")}
</urlset>
`;

  const out = fileURLToPath(new URL("../public/sitemap.xml", import.meta.url));
  writeFileSync(out, xml);
  console.log(`Wrote ${urls.length} URLs to ${out}`);
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});
